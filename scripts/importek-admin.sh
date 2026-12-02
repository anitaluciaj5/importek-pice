#!/usr/bin/env bash
# =====================================================================
#  importek-admin.sh - Administracion del servidor srv-importek
#  IMPORTEK Store | Proyecto PICE | Uso: importek-admin.sh {estado|exportar|respaldo|carga [seg]|ayuda}
# =====================================================================
set -o pipefail

CRED=/etc/importek/ops.cnf                 # credenciales MariaDB (permisos 600, fuera de Git)
CATALOGO=/srv/importek/catalogo            # carpeta montada en el contenedor Docker
RESPALDOS=/srv/importek/respaldos
PORTAL=/var/www/html/portal
LOG=/var/log/importek-admin.log
DIAS_RETENCION=7

verde=$'\e[32m'; rojo=$'\e[31m'; ambar=$'\e[33m'; azul=$'\e[36m'; neg=$'\e[1m'; fin=$'\e[0m'

registrar() { echo "$(date '+%F %T') [$1] $2" >> "$LOG"; }
titulo()    { echo; echo "${neg}${azul}== $1 ==${fin}"; }
requiere_root() { [[ $EUID -eq 0 ]] || { echo "${rojo}Ejecute como root (sudo).${fin}"; exit 1; }; }

estado() {
    titulo "IMPORTEK Store - Estado de srv-importek ($(date '+%d/%m/%Y %H:%M'))"
    printf "  %-22s %s\n" "Hostname:" "$(hostname)" "IP:" "$(hostname -I | awk '{print $1}')" "Uptime:" "$(uptime -p)"
    titulo "Servicios"
    for s in httpd mariadb sshd chronyd docker firewalld; do
        if systemctl is-active --quiet "$s"; then printf "  %-22s ${verde}%s${fin}\n" "$s" "activo"
        else printf "  %-22s ${rojo}%s${fin}\n" "$s" "DETENIDO"; fi
    done
    titulo "Contenedores Docker"
    docker ps --format '  {{.Names}}  ->  {{.Status}}  ({{.Ports}})' 2>/dev/null || echo "  Docker no disponible"
    titulo "Recursos"
    local cpu ram disco
    cpu=$(LC_ALL=C vmstat 1 2 | tail -1 | awk '{printf "%.1f", 100-$15}')
    ram=$(free | awk '/Mem:/ {printf "%.1f", ($2-$7)/$2*100}')
    disco=$(df / --output=pcent | tail -1 | tr -dc '0-9')
    printf "  %-22s %s %%\n" "CPU:" "$cpu" "RAM usada:" "$ram"
    if (( disco >= 85 )); then printf "  %-22s ${rojo}%s %% (ALERTA)${fin}\n" "Disco /:" "$disco"
    else printf "  %-22s %s %%\n" "Disco /:" "$disco"; fi
    titulo "Inventario (MariaDB)"
    mysql --defaults-extra-file="$CRED" -B -N -e "SELECT CONCAT('  Productos: ',COUNT(*),'  |  Unidades: ',SUM(stock),'  |  Bajo minimo: ',SUM(stock<=stock_minimo)) FROM importek_db.productos WHERE activo=1" 2>/dev/null \
        || echo "  ${rojo}Sin conexion a MariaDB${fin}"
    registrar estado "Consulta de estado ejecutada por ${SUDO_USER:-$USER}"
}

exportar() {
    requiere_root
    mkdir -p "$CATALOGO"
    local tmp="$CATALOGO/.productos.tmp"
    mysql --defaults-extra-file="$CRED" -N -r -e "SET SESSION group_concat_max_len = 1000000;
      SELECT CONCAT('{\"generado\":\"', DATE_FORMAT(NOW(),'%Y-%m-%d %H:%i:%s'), '\",\"productos\":[',
        IFNULL(GROUP_CONCAT(JSON_OBJECT('sku',p.sku,'nombre',p.nombre,'categoria',c.nombre,'marca',m.nombre,'modelo',p.modelo,
          'descripcion',IFNULL(p.descripcion,''),'precio',p.precio_venta,'stock',p.stock,'minimo',p.stock_minimo,
          'origen',p.pais_importacion,'garantia',p.garantia_meses) ORDER BY c.nombre, p.nombre SEPARATOR ','),''), ']}')
      FROM importek_db.productos p JOIN importek_db.categorias c ON c.id=p.categoria_id JOIN importek_db.marcas m ON m.id=p.marca_id
      WHERE p.activo=1" > "$tmp" || { echo "${rojo}Error al exportar desde MariaDB${fin}"; registrar exportar "ERROR"; return 1; }
    mv "$tmp" "$CATALOGO/productos.json" && chmod 644 "$CATALOGO/productos.json"
    local n; n=$(grep -o '"sku"' "$CATALOGO/productos.json" | wc -l)
    echo "${verde}Catalogo exportado:${fin} $n productos -> $CATALOGO/productos.json"
    registrar exportar "$n productos exportados"
}

respaldo() {
    requiere_root
    local fecha destino; fecha=$(date +%Y%m%d_%H%M%S); destino="$RESPALDOS/$fecha"
    mkdir -p "$destino"
    titulo "Respaldo $fecha"
    for bd in importek_db novatech_db; do
        if mysqldump --defaults-extra-file="$CRED" --single-transaction "$bd" | gzip > "$destino/$bd.sql.gz"; then
            echo "  ${verde}OK${fin}  $bd  ($(du -h "$destino/$bd.sql.gz" | cut -f1))"
        else echo "  ${rojo}ERROR${fin} $bd"; registrar respaldo "ERROR en $bd"; fi
    done
    tar -czf "$destino/portal.tar.gz" --exclude='.git' --exclude='config/db.php' -C "$(dirname "$PORTAL")" "$(basename "$PORTAL")" \
        && echo "  ${verde}OK${fin}  portal  ($(du -h "$destino/portal.tar.gz" | cut -f1))"
    find "$RESPALDOS" -mindepth 1 -maxdepth 1 -type d -mtime +"$DIAS_RETENCION" -exec rm -rf {} + 
    echo "  Respaldos guardados: $(ls -1 "$RESPALDOS" | wc -l)  (se conservan $DIAS_RETENCION dias)  |  Total: $(du -sh "$RESPALDOS" | cut -f1)"
    registrar respaldo "Respaldo $fecha completado"
}

carga() {
    local seg=${1:-60} nucleos; nucleos=$(nproc)
    [[ $seg =~ ^[0-9]+$ ]] && (( seg >= 5 && seg <= 300 )) || { echo "Duracion entre 5 y 300 segundos."; exit 1; }
    titulo "Prueba de carga controlada: $nucleos nucleo(s) durante $seg s"
    echo "  Observe el dashboard en http://$(hostname -I | awk '{print $1}')/portal/"
    registrar carga "Inicio carga $seg s en $nucleos nucleos por ${SUDO_USER:-$USER}"
    local pids=()
    for ((i=0; i<nucleos; i++)); do timeout "$seg" sha256sum /dev/zero & pids+=($!); done
    trap 'kill "${pids[@]}" 2>/dev/null; echo; echo "  Carga detenida."; exit 0' INT
    for ((t=seg; t>0; t--)); do printf "\r  Tiempo restante: %3d s   CPU: %5s %%" "$t" "$(LC_ALL=C vmstat 1 2 | tail -1 | awk '{printf "%.1f", 100-$15}')"; done
    wait 2>/dev/null; echo; echo "  ${verde}Carga finalizada; el CPU vuelve a su nivel normal.${fin}"
    registrar carga "Fin de carga"
}

ayuda() {
    cat << AYUDA
${neg}importek-admin.sh${fin} - Administracion de srv-importek (IMPORTEK Store)
  estado          Servicios, contenedores, recursos e inventario
  exportar        Exporta el catalogo de MariaDB a JSON para el contenedor Docker
  respaldo        Respalda importek_db, WordPress (novatech_db) y el portal
  carga [seg]     Genera carga controlada de CPU (5-300 s, por defecto 60)
AYUDA
}

case "${1:-ayuda}" in
    estado) estado ;; exportar) exportar ;; respaldo) respaldo ;; carga) carga "${2:-60}" ;; *) ayuda ;;
esac
