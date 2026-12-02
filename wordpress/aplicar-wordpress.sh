#!/usr/bin/env bash
# wordpress/aplicar-wordpress.sh - Aplica la identidad y el contenido de IMPORTEK Store al sitio WordPress con WP-CLI
set -euo pipefail
DIR=$(cd "$(dirname "$0")" && pwd)
WP="wp --allow-root --path=/var/www/html --skip-plugins --skip-themes"
ADMIN=$($WP user list --role=administrator --field=ID | head -1)
WPU="$WP --user=$ADMIN"
IP=$(hostname -I | awk '{print $1}')
echo "== Usuario administrador WordPress: ID $ADMIN"

# 1. Identidad
$WP option update blogname "IMPORTEK Store"
$WP option update blogdescription "Tecnología del mundo, en tus manos"
$WP option update timezone_string "America/Guayaquil"
medio() { local id; id=$($WP post list --post_type=attachment --title="$2" --field=ID | head -1);
          [[ -n "$id" ]] && echo "$id" || $WPU media import "$DIR/img/$1" --title="$2" --porcelain; }
LOGO=$(medio importek-logo.png "Logo IMPORTEK"); ICONO=$(medio importek-icono.png "Icono IMPORTEK"); BLANCO=$(medio importek-logo-blanco.png "Logo IMPORTEK blanco")
$WP option update site_logo "$LOGO"; $WP option update site_icon "$ICONO"
URL_BLANCO=$($WP post list --post_type=attachment --post__in="$BLANCO" --field=guid)

# 2. Enlaces permanentes legibles (/nosotros/) y permiso de .htaccess para WordPress
cat > /etc/httpd/conf.d/wordpress.conf << 'CONF'
# WordPress IMPORTEK: permite las reglas de enlaces permanentes de .htaccess en la raiz del sitio
<Directory "/var/www/html">
    AllowOverride FileInfo Options
</Directory>
CONF
$WP rewrite structure '/%postname%/' --hard
httpd -t && systemctl reload httpd

# 3. Paginas: crea o reutiliza por slug
pagina() { local id; id=$($WP post list --post_type=page --name="$1" --post_status=publish,draft --field=ID | head -1)
           [[ -n "$id" ]] || id=$($WPU post create --post_type=page --post_status=publish --post_title="$2" --post_name="$1" --porcelain); echo "$id"; }
SOL_VIEJA=$($WP post list --post_type=page --name=soluciones-iot --field=ID | head -1)
[[ -n "$SOL_VIEJA" ]] && $WP post update "$SOL_VIEJA" --post_name=soluciones --post_title="Soluciones"
declare -A ID=( [inicio]=$(pagina inicio "Inicio") [nosotros]=$(pagina nosotros "Nosotros") [servicios]=$(pagina servicios "Servicios")
                [soluciones]=$(pagina soluciones "Soluciones") [contacto]=$(pagina contacto "Contacto") )
URL_CONTACTO=$($WP post url "${ID[contacto]}"); RUTA_CONTACTO=$(echo "$URL_CONTACTO" | sed -E 's#^https?://[^/]+##')

for p in inicio nosotros servicios soluciones contacto; do
    tmp=$(mktemp)
    { echo '<!-- wp:group {"align":"full","layout":{"type":"default"}} -->'; echo '<div class="wp-block-group alignfull"><!-- wp:html -->'
      cat "$DIR/paginas/_estilo.html" "$DIR/paginas/$p.html"
      echo '<!-- /wp:html --></div>'; echo '<!-- /wp:group -->'; } \
    | sed -e "s#{{LOGO_BLANCO}}#$URL_BLANCO#g" -e "s#{{CATALOGO}}#http://$IP:8080/#g" \
          -e "s#{{URL_CONTACTO}}#$URL_CONTACTO#g" -e "s#{{RUTA_CONTACTO}}#$RUTA_CONTACTO#g" > "$tmp"
    $WPU post update "${ID[$p]}" "$tmp" --post_status=publish >/dev/null
    $WP post meta update "${ID[$p]}" _wp_page_template page-no-title >/dev/null
    rm -f "$tmp"; echo "Pagina $p (ID ${ID[$p]}) actualizada"
done

# 4. Portada estatica y paginas que ya no corresponden a IMPORTEK (van a la papelera, recuperables)
$WP option update show_on_front page; $WP option update page_on_front "${ID[inicio]}"
for slug in proyectos soporte sample-page portal-empresarial; do
    for id in $($WP post list --post_type=page --name="$slug" --field=ID); do $WP post delete "$id" >/dev/null && echo "Pagina '$slug' (ID $id) enviada a la papelera"; done
done

# 5. Menu de navegacion del encabezado
NAV=$($WP post list --post_type=wp_navigation --field=ID | head -1)
[[ -n "$NAV" ]] || NAV=$($WPU post create --post_type=wp_navigation --post_status=publish --post_title="Menu IMPORTEK" --porcelain)
enlace() { printf '<!-- wp:navigation-link {"label":"%s","url":"%s","kind":"custom","isTopLevelLink":true} /-->\n' "$1" "$2"; }
{ for p in inicio nosotros servicios soluciones; do enlace "$($WP post get "${ID[$p]}" --field=post_title)" "$($WP post url "${ID[$p]}")"; done
  enlace "Catálogo" "http://$IP:8080/"; enlace "Contacto" "$URL_CONTACTO"; enlace "Portal PICE" "/portal/"; } > /tmp/nav.html
$WPU post update "$NAV" /tmp/nav.html --post_title="Menu IMPORTEK" >/dev/null && echo "Menu de navegacion (ID $NAV) actualizado"
$WP cache flush >/dev/null 2>&1 || true

echo; echo "== Verificacion"
for p in inicio nosotros servicios soluciones contacto; do
    u=$($WP post url "${ID[$p]}"); printf "  %-11s %s -> HTTP %s\n" "$p" "$u" "$(curl -s -o /dev/null -w '%{http_code}' "$u")"
done
echo "  Plantillas personalizadas en la base:"; $WP post list --post_type=wp_template,wp_template_part --fields=ID,post_name,post_type 2>/dev/null || true
