
-- Tabla de alumnos
CREATE TABLE alumnos (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50),
    apellidos VARCHAR(50),
    correo VARCHAR(150),
    contraseña VARCHAR(255),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabla de docentes
CREATE TABLE docentes (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50),
    apellidos VARCHAR(50),
    correo VARCHAR(150),
    contraseña VARCHAR(255),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabla de administrador
CREATE TABLE administrador (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50),
    apellidos VARCHAR(50),
    correo VARCHAR(150),
    contraseña VARCHAR(255),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    rol VARCHAR(20)
) ENGINE=InnoDB;

-- Tabla de temas
CREATE TABLE temas (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    numero_tema INT(11) NOT NULL UNIQUE,
    nombre VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- Insertar los temas
INSERT INTO temas (numero_tema, nombre) VALUES
(1, 'Introducción a la administración de redes'),
(2, 'Contenedores y virtualizadores'),
(3, 'Servidores'),
(4, 'FCAPS');

-- Tabla de documentos
CREATE TABLE documentos (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    tema_id INT(11) NOT NULL,
    practica VARCHAR(255),
    archivo_nombre VARCHAR(255) NULL,
    archivo_ruta VARCHAR(500) NULL,
    archivo_mime VARCHAR(100) NULL,
    archivo_tamano BIGINT UNSIGNED NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_documentos_temas
    FOREIGN KEY (tema_id)
    REFERENCES temas(id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT

) ENGINE=InnoDB;