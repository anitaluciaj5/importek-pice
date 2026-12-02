# IMPORTEK Store - Portal PICE

Portal interno de **IMPORTEK Store**, almacén de tecnología importada (celulares, accesorios y gadgets).
Proyecto final integrador de Comunicaciones Avanzadas (UTA - FISEI). Integrantes: **Ana Apo** y **Viviana Maiza**.

## Funcionalidades
- Inicio y cierre de sesión con contraseñas `password_hash`, roles (administrador, bodega, ventas), CSRF y bitácora de accesos.
- Dashboard con monitoreo real (CPU, RAM, disco, carga, uptime) leído de `/proc` y estado de servicios por verificación de puertos.
- **Aplicación propia: inventario** con registro, consulta, filtros, modificación, eliminación, validación y movimientos de stock.
- Directorio corporativo de telefonía IP (centrales Issabel Matriz y Sucursal-Bodega).

## Estructura
| Ruta | Función |
|---|---|
| `login.php`, `logout.php` | Autenticación |
| `index.php` | Dashboard |
| `inventario.php`, `producto.php`, `movimiento.php` | Aplicación de inventario |
| `telefonia.php` | Directorio telefónico |
| `api/metricas.php` | Métricas en JSON |
| `includes/` | Funciones, autenticación y plantilla |
| `sql/importek_db.sql` | Esquema y datos iniciales |
| `tools/crear_usuario.php` | Alta de usuarios por consola |

## Instalación
1. `mysql -u root -p < sql/importek_db.sql`
2. Crear el usuario `importek_app` con permisos SELECT, INSERT, UPDATE, DELETE sobre `importek_db`.
3. Copiar `config/db.example.php` a `config/db.php` y colocar la contraseña (este archivo no se versiona).
4. `php tools/crear_usuario.php admin "Nombre" administrador`

Servidor: Rocky Linux 8.10 · Apache 2.4 · PHP 8.2 · MariaDB 10.3 · `srv-importek.importek.local` (10.10.10.10).
