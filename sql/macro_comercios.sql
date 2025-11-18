CREATE DATABASE IF NOT EXISTS macro_comercios CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE macro_comercios;
CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100),
  email VARCHAR(150) UNIQUE,
  password VARCHAR(255),
  rol ENUM('admin','comercio') DEFAULT 'comercio'
);
CREATE TABLE comercios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT,
  nombre VARCHAR(150),
  rubro VARCHAR(100),
  horario VARCHAR(200),
  email VARCHAR(150),
  logo VARCHAR(255),
  lat DECIMAL(10,7),
  lng DECIMAL(10,7)
);
CREATE TABLE ofertas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  comercio_id INT,
  titulo VARCHAR(150),
  descripcion TEXT,
  foto VARCHAR(255),
  vistas INT DEFAULT 0
);
-- Insert admin example (use create_admin.php instead for secure hash)
INSERT INTO usuarios (nombre,email,password,rol) VALUES ('Administrador','admin@macro.com','', 'admin');
