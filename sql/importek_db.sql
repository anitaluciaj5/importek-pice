-- =====================================================================
-- IMPORTEK Store - Base de datos del Portal PICE e Inventario
-- Motor: MariaDB 10.3  |  Archivo: sql/importek_db.sql
-- =====================================================================
CREATE DATABASE IF NOT EXISTS importek_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE importek_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS movimientos, productos, marcas, categorias, usuarios, servicios, registros_monitoreo, extensiones, bitacora_accesos;
SET FOREIGN_KEY_CHECKS = 1;

-- Usuarios del portal (contrasenas con password_hash de PHP)
CREATE TABLE usuarios (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  usuario       VARCHAR(30)  NOT NULL UNIQUE,
  nombre        VARCHAR(80)  NOT NULL,
  clave_hash    VARCHAR(255) NOT NULL,
  rol           ENUM('administrador','ventas','bodega') NOT NULL DEFAULT 'ventas',
  activo        TINYINT(1)   NOT NULL DEFAULT 1,
  ultimo_acceso DATETIME     NULL,
  creado        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE bitacora_accesos (
  id       INT AUTO_INCREMENT PRIMARY KEY,
  usuario  VARCHAR(30) NOT NULL,
  evento   ENUM('login_ok','login_fallido','logout') NOT NULL,
  ip       VARCHAR(45) NOT NULL,
  fecha    DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Catalogo
CREATE TABLE categorias (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  nombre      VARCHAR(50)  NOT NULL UNIQUE,
  descripcion VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE marcas (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  nombre      VARCHAR(50) NOT NULL UNIQUE,
  pais_origen VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE productos (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  sku            VARCHAR(20)   NOT NULL UNIQUE,
  nombre         VARCHAR(100)  NOT NULL,
  categoria_id   INT           NOT NULL,
  marca_id       INT           NOT NULL,
  modelo         VARCHAR(60)   NOT NULL,
  descripcion    VARCHAR(255)  NULL,
  precio_compra  DECIMAL(10,2) NOT NULL,
  precio_venta   DECIMAL(10,2) NOT NULL,
  stock          INT           NOT NULL DEFAULT 0,
  stock_minimo   INT           NOT NULL DEFAULT 5,
  pais_importacion VARCHAR(50) NOT NULL,
  garantia_meses TINYINT       NOT NULL DEFAULT 12,
  activo         TINYINT(1)    NOT NULL DEFAULT 1,
  creado         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_prod_cat   FOREIGN KEY (categoria_id) REFERENCES categorias(id),
  CONSTRAINT fk_prod_marca FOREIGN KEY (marca_id)     REFERENCES marcas(id),
  CONSTRAINT chk_precios   CHECK (precio_compra > 0 AND precio_venta >= precio_compra),
  CONSTRAINT chk_stock     CHECK (stock >= 0 AND stock_minimo >= 0)
) ENGINE=InnoDB;

-- Historial de entradas y salidas de bodega
CREATE TABLE movimientos (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  producto_id INT          NOT NULL,
  tipo        ENUM('entrada','salida','ajuste') NOT NULL,
  cantidad    INT          NOT NULL,
  motivo      VARCHAR(120) NOT NULL,
  usuario     VARCHAR(30)  NOT NULL,
  fecha       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_mov_prod FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Monitoreo del servidor
CREATE TABLE servicios (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  nombre      VARCHAR(50)  NOT NULL,
  descripcion VARCHAR(100) NOT NULL,
  host        VARCHAR(45)  NOT NULL DEFAULT '127.0.0.1',
  puerto      INT          NOT NULL,
  critico     TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE registros_monitoreo (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  fecha       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cpu         DECIMAL(5,2) NOT NULL,
  ram         DECIMAL(5,2) NOT NULL,
  disco       DECIMAL(5,2) NOT NULL,
  carga       DECIMAL(5,2) NOT NULL,
  observacion VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

-- Directorio corporativo de telefonia IP
CREATE TABLE extensiones (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  extension    VARCHAR(10)  NOT NULL UNIQUE,
  nombre       VARCHAR(80)  NOT NULL,
  departamento VARCHAR(50)  NOT NULL,
  central      VARCHAR(40)  NOT NULL,
  ip_central   VARCHAR(45)  NOT NULL
) ENGINE=InnoDB;

-- ===================== DATOS INICIALES =====================
INSERT INTO categorias (nombre, descripcion) VALUES
('Celulares',          'Smartphones importados de gama media y alta'),
('Accesorios moviles', 'Cargadores, cables, fundas, protectores y power banks'),
('Audio',              'Audifonos inalambricos, parlantes y barras de sonido'),
('Wearables',          'Relojes y bandas inteligentes'),
('Tablets',            'Tablets y lectores digitales'),
('Gadgets innovadores','Drones, camaras de accion, hogar inteligente y novedades digitales');

INSERT INTO marcas (nombre, pais_origen) VALUES
('Apple','Estados Unidos'),('Samsung','Corea del Sur'),('Xiaomi','China'),
('Motorola','Estados Unidos'),('Google','Estados Unidos'),('Honor','China'),
('Anker','China'),('JBL','Estados Unidos'),('DJI','China'),('Huawei','China'),('GoPro','Estados Unidos');

INSERT INTO productos (sku,nombre,categoria_id,marca_id,modelo,descripcion,precio_compra,precio_venta,stock,stock_minimo,pais_importacion,garantia_meses) VALUES
('CEL-APL-001','iPhone 15 128 GB',1,1,'A3090','Pantalla 6.1, chip A16, USB-C',690.00,899.00,12,5,'Estados Unidos',12),
('CEL-APL-002','iPhone 15 Pro 256 GB',1,1,'A3102','Titanio, chip A17 Pro',980.00,1249.00,4,5,'Estados Unidos',12),
('CEL-SAM-001','Samsung Galaxy S24 256 GB',1,2,'SM-S921B','Galaxy AI, 8 GB RAM',610.00,799.00,9,4,'Corea del Sur',12),
('CEL-SAM-002','Samsung Galaxy A55 5G',1,2,'SM-A556E','128 GB, triple camara 50 MP',290.00,399.00,18,6,'Vietnam',12),
('CEL-XIA-001','Xiaomi Redmi Note 13 Pro',1,3,'2312DRA50G','256 GB, camara 200 MP',220.00,319.00,25,8,'China',12),
('CEL-XIA-002','Xiaomi 14T',1,3,'2406APNFAG','Leica, 512 GB',470.00,649.00,3,4,'China',12),
('CEL-MOT-001','Motorola Edge 50 Fusion',1,4,'XT2429-2','256 GB, pOLED 144 Hz',240.00,339.00,14,5,'China',12),
('CEL-GOO-001','Google Pixel 8a',1,5,'GKV4X','128 GB, Tensor G3',360.00,499.00,6,3,'Estados Unidos',12),
('CEL-HON-001','Honor Magic6 Lite',1,6,'ALI-NX1','256 GB, bateria 5300 mAh',210.00,299.00,11,4,'China',12),
('ACC-ANK-001','Cargador Anker 65 W GaN',2,7,'A2668','3 puertos USB-C/USB-A',28.00,45.00,40,15,'China',18),
('ACC-ANK-002','Power Bank Anker 20000 mAh',2,7,'A1336','Carga rapida 22.5 W',30.00,49.00,22,10,'China',18),
('ACC-APL-001','Cable USB-C a USB-C 1 m',2,1,'MQKJ3','Original Apple, 60 W',12.00,25.00,60,20,'Estados Unidos',12),
('ACC-SAM-001','Funda Silicone Galaxy S24',2,2,'EF-PS921','Color negro',9.00,19.00,8,10,'Corea del Sur',6),
('AUD-APL-001','AirPods Pro 2 USB-C',3,1,'A3047','Cancelacion activa de ruido',185.00,249.00,10,4,'Estados Unidos',12),
('AUD-SAM-001','Galaxy Buds3 Pro',3,2,'SM-R630','ANC inteligente',150.00,219.00,7,3,'Corea del Sur',12),
('AUD-JBL-001','Parlante JBL Flip 6',3,8,'JBLFLIP6','IP67, 12 h de bateria',85.00,129.00,15,5,'China',12),
('AUD-XIA-001','Redmi Buds 6 Active',3,3,'M2344E1','Bluetooth 5.4',14.00,29.00,35,10,'China',6),
('WEA-APL-001','Apple Watch Series 9 45 mm',4,1,'A2980','GPS, sensor de oxigeno',330.00,449.00,5,3,'Estados Unidos',12),
('WEA-SAM-001','Galaxy Watch7 44 mm',4,2,'SM-L310','Wear OS, BioActive',220.00,319.00,2,3,'Corea del Sur',12),
('WEA-XIA-001','Xiaomi Smart Band 9',4,3,'M2345B1','AMOLED, 21 dias de bateria',28.00,49.00,30,10,'China',12),
('TAB-APL-001','iPad 10.a gen 64 GB',5,1,'A2696','Wi-Fi, 10.9 pulgadas',310.00,429.00,6,3,'Estados Unidos',12),
('TAB-XIA-001','Xiaomi Pad 6',5,3,'23043RP34G','128 GB, 144 Hz',250.00,349.00,9,3,'China',12),
('GAD-DJI-001','Drone DJI Mini 4 Pro',6,9,'MT4MFVD','4K HDR, sensores omnidireccionales',650.00,869.00,3,2,'China',12),
('GAD-DJI-002','Estabilizador DJI Osmo Mobile 6',6,9,'OF100','Gimbal para smartphone',95.00,149.00,12,4,'China',12),
('GAD-GOP-001','Camara GoPro HERO12 Black',6,11,'CHDHX-121','5.3K, HDR, sumergible',300.00,419.00,4,3,'Estados Unidos',12),
('GAD-XIA-001','Camara de seguridad Xiaomi C400',6,3,'MJSXJ11CM','2.5K, vision nocturna',30.00,55.00,0,5,'China',12),
('GAD-HUA-001','Huawei Watch Fit 3',4,10,'SLO-B09','AMOLED 1.82, GPS',95.00,149.00,9,3,'China',12);

INSERT INTO movimientos (producto_id, tipo, cantidad, motivo, usuario) VALUES
(1,'entrada',15,'Importacion lote USA-2026-11','admin'),
(1,'salida',3,'Venta mostrador','vendedor'),
(3,'entrada',10,'Importacion lote KOR-2026-10','admin'),
(3,'salida',1,'Venta tienda en linea','vendedor'),
(19,'salida',2,'Venta corporativa','vendedor'),
(26,'salida',6,'Venta mayorista','vendedor');

INSERT INTO servicios (nombre, descripcion, host, puerto, critico) VALUES
('Apache HTTP Server','Servidor web y portal','127.0.0.1',80,1),
('MariaDB','Base de datos importek_db','127.0.0.1',3306,1),
('OpenSSH','Administracion remota','127.0.0.1',22,1),
('Docker - Catalogo','Contenedor del catalogo publico','127.0.0.1',8080,0);

INSERT INTO extensiones (extension, nombre, departamento, central, ip_central) VALUES
('1001','Ventas Matriz','Ventas','PBX Matriz Ambato','por definir'),
('1002','Gerencia General','Gerencia','PBX Matriz Ambato','por definir'),
('2001','Soporte Tecnico','Soporte y garantias','PBX Sucursal Bodega','por definir'),
('2002','Bodega de Importacion','Bodega','PBX Sucursal Bodega','por definir');
