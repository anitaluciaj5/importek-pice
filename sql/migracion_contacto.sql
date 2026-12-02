-- sql/migracion_contacto.sql - Mensajes del formulario de contacto del sitio WordPress
USE importek_db;
CREATE TABLE IF NOT EXISTS mensajes_contacto (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  nombre    VARCHAR(80)  NOT NULL,
  correo    VARCHAR(120) NOT NULL,
  telefono  VARCHAR(20)  NULL,
  interes   ENUM('Celulares','Accesorios','Gadgets','Venta corporativa','Soporte y garantia','Importacion bajo pedido') NOT NULL,
  mensaje   VARCHAR(1000) NOT NULL,
  ip        VARCHAR(45)  NOT NULL,
  estado    ENUM('nuevo','atendido') NOT NULL DEFAULT 'nuevo',
  atendido_por VARCHAR(30) NULL,
  fecha     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_estado (estado), INDEX idx_ip_fecha (ip, fecha)
) ENGINE=InnoDB;
