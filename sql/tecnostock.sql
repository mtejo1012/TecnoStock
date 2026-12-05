-- TecnoStock | Importar en una base nueva. No elimina datos existentes.
CREATE DATABASE IF NOT EXISTS tecnostock CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tecnostock;
CREATE TABLE usuario (
 id_usuario INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(100) NOT NULL,
 correo VARCHAR(150) NOT NULL UNIQUE,
 clave VARCHAR(255) NOT NULL,
 estado TINYINT NOT NULL DEFAULT 1 CHECK (estado IN (0,1))
) ENGINE=InnoDB;
CREATE TABLE categoria (
 id_categoria INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(80) NOT NULL UNIQUE,
 descripcion VARCHAR(255) NOT NULL DEFAULT '',
 estado TINYINT NOT NULL DEFAULT 1 CHECK (estado IN (0,1))
) ENGINE=InnoDB;
CREATE TABLE producto (
 id_producto INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 codigo VARCHAR(40) NOT NULL UNIQUE,
 nombre VARCHAR(100) NOT NULL,
 descripcion VARCHAR(500) NOT NULL DEFAULT '',
 precio DECIMAL(12,2) NOT NULL CHECK (precio >= 0),
 stock_actual INT NOT NULL DEFAULT 0 CHECK (stock_actual >= 0),
 stock_minimo INT NOT NULL CHECK (stock_minimo >= 0),
 estado TINYINT NOT NULL DEFAULT 1 CHECK (estado IN (0,1)),
 id_categoria INT UNSIGNED NOT NULL,
 FOREIGN KEY (id_categoria) REFERENCES categoria(id_categoria) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE movimiento (
 id_movimiento INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 tipo ENUM('entrada','salida') NOT NULL,
 cantidad INT NOT NULL CHECK (cantidad > 0),
 observacion VARCHAR(255) NOT NULL DEFAULT '',
 id_producto INT UNSIGNED NOT NULL,
 id_usuario INT UNSIGNED NOT NULL,
 FOREIGN KEY (id_producto) REFERENCES producto(id_producto) ON DELETE RESTRICT ON UPDATE RESTRICT,
 FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT,
 INDEX ix_fecha (fecha_hora)
) ENGINE=InnoDB;
INSERT INTO usuario (nombre,correo,clave) VALUES ('Encargado de inventario','admin@tecnostock.local','$2y$12$Hc2XIt.7wITNCRPVD7MZTux30BlaD9CF.v7OBTr8BQQy7ucxuWbDC');
INSERT INTO categoria (nombre,descripcion) VALUES ('Cables y adaptadores','Conectividad'),('Audio','Audífonos y parlantes'),('Periféricos','Accesorios de computador');
START TRANSACTION;
INSERT INTO producto (codigo,nombre,descripcion,precio,stock_actual,stock_minimo,id_categoria) VALUES
 ('TEC-001','Cable USB-C','Cable de 1 metro',4990,20,5,1),
 ('TEC-002','Audífonos cableados','Conector de 3,5 mm',8990,3,5,2),
 ('TEC-003','Mouse óptico','Conexión USB',6990,10,4,3);
INSERT INTO movimiento (tipo,cantidad,observacion,id_producto,id_usuario) VALUES
 ('entrada',20,'Stock inicial',1,1),('entrada',3,'Stock inicial',2,1),('entrada',10,'Stock inicial',3,1);
COMMIT;
