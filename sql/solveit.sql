CREATE DATABASE IF NOT EXISTS solveit_simple CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE solveit_simple;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Un usuario tiene muchos problemas. Si se borra el usuario, se borran sus problemas.
CREATE TABLE IF NOT EXISTS problemas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  expresion VARCHAR(255) NOT NULL,          -- la expresión confirmada por el usuario
  tipo ENUM('operacion','ecuacion') NOT NULL,
  resultado VARCHAR(255) NOT NULL,
  pasos_json LONGTEXT NOT NULL,             -- lista de pasos en formato JSON
  resumen VARCHAR(300) NOT NULL DEFAULT '',
  nota VARCHAR(500) NOT NULL DEFAULT '',    -- nota personal, se puede editar
  imagen_ruta VARCHAR(255) NULL,            -- PNG del pizarrón (NULL si se usó el teclado)
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);
