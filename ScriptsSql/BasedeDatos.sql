-- Crear la base de datos
CREATE DATABASE sistema_reservas_vuelos;
USE sistema_reservas_vuelos;

-- Tabla de usuarios
CREATE TABLE usuarios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    telefono VARCHAR(20),
    fecha_nacimiento DATE,
    tipo_documento ENUM('CC', 'CE', 'PASAPORTE') DEFAULT 'CC',
    numero_documento VARCHAR(20) UNIQUE,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultimo_login TIMESTAMP NULL,
    activo BOOLEAN DEFAULT TRUE
);

-- Tabla de aerolíneas
CREATE TABLE aerolineas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    codigo VARCHAR(5) UNIQUE NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    logo_url VARCHAR(255),
    activa BOOLEAN DEFAULT TRUE
);

-- Tabla de aeropuertos
CREATE TABLE aeropuertos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    codigo_iata VARCHAR(3) UNIQUE NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    ciudad VARCHAR(100) NOT NULL,
    pais VARCHAR(100) DEFAULT 'Colombia'
);

-- Tabla de vuelos
CREATE TABLE vuelos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    aerolinea_id INT NOT NULL,
    numero_vuelo VARCHAR(10) NOT NULL,
    origen_id INT NOT NULL,
    destino_id INT NOT NULL,
    hora_salida TIME NOT NULL,
    hora_llegada TIME NOT NULL,
    duracion INT NOT NULL, -- en minutos
    precio_base DECIMAL(10,2) NOT NULL,
    equipaje_incluido BOOLEAN DEFAULT TRUE,
    equipaje_peso INT DEFAULT 23, -- en kg
    activo BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (aerolinea_id) REFERENCES aerolineas(id),
    FOREIGN KEY (origen_id) REFERENCES aeropuertos(id),
    FOREIGN KEY (destino_id) REFERENCES aeropuertos(id)
);

-- Tabla de asientos
CREATE TABLE asientos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    vuelo_id INT NOT NULL,
    numero_asiento VARCHAR(5) NOT NULL,
    clase ENUM('economica', 'ejecutiva', 'primera') DEFAULT 'economica',
    precio_extra DECIMAL(10,2) DEFAULT 0,
    disponible BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (vuelo_id) REFERENCES vuelos(id),
    UNIQUE KEY (vuelo_id, numero_asiento)
);

-- Tabla de reservas
CREATE TABLE reservas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    codigo_reserva VARCHAR(15) UNIQUE NOT NULL,
    usuario_id INT NOT NULL,
    vuelo_id INT NOT NULL,
    fecha_vuelo DATE NOT NULL,
    total_pagado DECIMAL(10,2) NOT NULL,
    estado ENUM('pendiente', 'confirmada', 'cancelada', 'completada') DEFAULT 'confirmada',
    fecha_reserva TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    metodo_pago ENUM('tarjeta_credito', 'tarjeta_debito', 'paypal') DEFAULT 'tarjeta_credito',
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (vuelo_id) REFERENCES vuelos(id)
);

-- Tabla de pasajeros por reserva
CREATE TABLE reserva_pasajeros (
    id INT PRIMARY KEY AUTO_INCREMENT,
    reserva_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    tipo_documento ENUM('CC', 'CE', 'PASAPORTE') NOT NULL,
    numero_documento VARCHAR(20) NOT NULL,
    fecha_nacimiento DATE NOT NULL,
    asiento_id INT NOT NULL,
    precio_pagado DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (reserva_id) REFERENCES reservas(id) ON DELETE CASCADE,
    FOREIGN KEY (asiento_id) REFERENCES asientos(id)
);

-- Tabla de pagos
CREATE TABLE pagos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    reserva_id INT NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    metodo_pago VARCHAR(50) NOT NULL,
    estado ENUM('pendiente', 'completado', 'fallido', 'reembolsado') DEFAULT 'completado',
    fecha_pago TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    transaccion_id VARCHAR(100),
    FOREIGN KEY (reserva_id) REFERENCES reservas(id)
);

-- Insertar datos de ejemplo
INSERT INTO aeropuertos (codigo_iata, nombre, ciudad) VALUES
('BOG', 'Aeropuerto Internacional El Dorado', 'Bogotá'),
('MDE', 'Aeropuerto Internacional José María Córdova', 'Medellín'),
('CTG', 'Aeropuerto Internacional Rafael Núñez', 'Cartagena'),
('CLO', 'Aeropuerto Internacional Alfonso Bonilla Aragón', 'Cali'),
('BAQ', 'Aeropuerto Internacional Ernesto Cortissoz', 'Barranquilla'),
('ADZ', 'Aeropuerto Internacional Gustavo Rojas Pinilla', 'San Andrés');

INSERT INTO aerolineas (codigo, nombre, logo_url) VALUES
('AV', 'Avianca', 'https://logo.clearbit.com/avianca.com'),
('LA', 'LATAM', 'https://logo.clearbit.com/latam.com'),
('VH', 'Viva Air', 'https://logo.clearbit.com/vivaair.com'),
('EF', 'EasyFly', 'https://logo.clearbit.com/easyfly.com.co'),
('WX', 'Wingo', 'https://logo.clearbit.com/wingo.com');

INSERT INTO vuelos (aerolinea_id, numero_vuelo, origen_id, destino_id, hora_salida, hora_llegada, duracion, precio_base) VALUES
(1, 'AV1234', 1, 2, '07:30:00', '08:35:00', 65, 285000),
(1, 'AV5678', 2, 1, '10:00:00', '11:05:00', 65, 275000),
(2, 'LA9012', 1, 3, '14:00:00', '15:30:00', 90, 320000),
(3, 'VH3456', 1, 2, '12:00:00', '13:05:00', 65, 189000);

-- Insertar asientos de ejemplo para el vuelo 1
INSERT INTO asientos (vuelo_id, numero_asiento, clase, precio_extra, disponible) VALUES
(1, '1A', 'primera', 80000, 1),
(1, '1B', 'primera', 80000, 1),
(1, '1C', 'primera', 80000, 1),
(1, '1D', 'primera', 80000, 1),
(1, '2A', 'primera', 80000, 1),
(1, '2B', 'primera', 80000, 1),
(1, '2C', 'primera', 80000, 1),
(1, '2D', 'primera', 80000, 1),
(1, '3A', 'ejecutiva', 50000, 1),
(1, '3B', 'ejecutiva', 50000, 1),
(1, '3C', 'ejecutiva', 50000, 1),
(1, '3D', 'ejecutiva', 50000, 1),
(1, '4A', 'ejecutiva', 50000, 1),
(1, '4B', 'ejecutiva', 50000, 1),
(1, '4C', 'ejecutiva', 50000, 1),
(1, '4D', 'ejecutiva', 50000, 1),
(1, '5A', 'economica', 0, 1),
(1, '5B', 'economica', 0, 1),
(1, '5C', 'economica', 0, 1),
(1, '5D', 'economica', 0, 1),
(1, '5E', 'economica', 0, 1),
(1, '5F', 'economica', 0, 1),
(1, '6A', 'economica', 0, 1),
(1, '6B', 'economica', 0, 1),
(1, '6C', 'economica', 0, 1),
(1, '6D', 'economica', 0, 1),
(1, '6E', 'economica', 0, 1),
(1, '6F', 'economica', 0, 1),
(1, '7A', 'economica', 30000, 1),
(1, '7B', 'economica', 30000, 1),
(1, '7C', 'economica', 30000, 1),
(1, '7D', 'economica', 30000, 1),
(1, '7E', 'economica', 30000, 1),
(1, '7F', 'economica', 30000, 1),
(1, '8A', 'economica', 0, 0),  -- Ocupado
(1, '8B', 'economica', 0, 0),  -- Ocupado
(1, '8C', 'economica', 0, 1),
(1, '8D', 'economica', 0, 1),
(1, '8E', 'economica', 0, 0),  -- Ocupado
(1, '8F', 'economica', 0, 0);  -- Ocupado