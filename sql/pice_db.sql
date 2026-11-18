-- Base de datos del Dashboard PICE - NOVATECH Solutions
CREATE DATABASE IF NOT EXISTS pice_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pice_db;

DROP TABLE IF EXISTS servicios;
CREATE TABLE servicios (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  nombre         VARCHAR(50)  NOT NULL,
  descripcion    VARCHAR(100) NOT NULL,
  puerto         INT          NULL,
  estado         ENUM('Activo','Inactivo','Proximamente') NOT NULL DEFAULT 'Activo',
  fecha_registro DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

DROP TABLE IF EXISTS registros_monitoreo;
CREATE TABLE registros_monitoreo (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  fecha       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cpu         DECIMAL(5,2) NOT NULL,
  ram         DECIMAL(5,2) NOT NULL,
  disco       DECIMAL(5,2) NOT NULL,
  carga       DECIMAL(5,2) NOT NULL,
  observacion VARCHAR(100) NULL
);

INSERT INTO servicios (nombre, descripcion, puerto, estado) VALUES
('Apache HTTP Server', 'Servidor web',             80,   'Activo'),
('MariaDB',            'Base de datos',            3306, 'Activo'),
('SSH',                'Administracion remota',    22,   'Activo'),
('WordPress',          'Sitio principal NOVATECH', 80,   'Activo'),
('Git',                'Control de versiones',     NULL, 'Activo'),
('Docker',             'Contenedores',             NULL, 'Proximamente'),
('IoT',                'Sensores y telemetria',    1883, 'Proximamente'),
('Asterisk',           'Telefonia IP',             5060, 'Proximamente');
