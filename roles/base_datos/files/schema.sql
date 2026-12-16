DROP DATABASE IF EXISTS yzs_healthcore;
CREATE DATABASE yzs_healthcore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE yzs_healthcore;

CREATE TABLE clinicas (
    id_clinica INT AUTO_INCREMENT PRIMARY KEY,
    codigo_centro VARCHAR(20) NOT NULL UNIQUE,
    nombre VARCHAR(120) NOT NULL,
    ciudad VARCHAR(80) NOT NULL,
    telefono_guardia VARCHAR(25) NOT NULL,
    estado ENUM('ONLINE', 'MANTENIMIENTO') DEFAULT 'ONLINE',
    fecha_alta TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pacientes (
    id_paciente INT AUTO_INCREMENT PRIMARY KEY,
    codigo_historial VARCHAR(20) NOT NULL UNIQUE,
    nombre_completo VARCHAR(120) NOT NULL,
    edad INT NOT NULL,
    grupo_sanguineo VARCHAR(5) NOT NULL,
    patologia VARCHAR(120) NOT NULL,
    id_clinica INT NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_paciente_clinica FOREIGN KEY (id_clinica) REFERENCES clinicas(id_clinica) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sensores_iot (
    id_sensor INT AUTO_INCREMENT PRIMARY KEY,
    serial_dispositivo VARCHAR(30) NOT NULL UNIQUE,
    modelo VARCHAR(60) NOT NULL,
    bateria_pct INT NOT NULL DEFAULT 100,
    estado ENUM('ACTIVO', 'INACTIVO') DEFAULT 'ACTIVO',
    id_paciente INT NOT NULL UNIQUE,
    CONSTRAINT fk_sensor_paciente FOREIGN KEY (id_paciente) REFERENCES pacientes(id_paciente) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lecturas_biometricas (
    id_lectura INT AUTO_INCREMENT PRIMARY KEY,
    id_paciente INT NOT NULL,
    frecuencia_cardiaca INT NOT NULL,
    spo2 DECIMAL(4,1) NOT NULL,
    temperatura DECIMAL(4,1) NOT NULL,
    estado_alerta ENUM('NORMAL', 'PRECAUCION', 'CRITICA') NOT NULL DEFAULT 'NORMAL',
    observaciones VARCHAR(200) DEFAULT NULL,
    fecha_lectura TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_lectura_paciente FOREIGN KEY (id_paciente) REFERENCES pacientes(id_paciente) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO clinicas (codigo_centro, nombre, ciudad, telefono_guardia, estado) VALUES
('CLN-VLC-01', 'Hospital Privado Turia Salud', 'Valencia', '+34 963 401 120', 'ONLINE'),
('CLN-MAD-02', 'Centro Cardiológico Castellana', 'Madrid', '+34 914 820 330', 'ONLINE'),
('CLN-BCN-03', 'Instituto Biomédico Diagonal', 'Barcelona', '+34 932 190 450', 'ONLINE'),
('CLN-SEV-04', 'Clínica Avanzada Nervión', 'Sevilla', '+34 954 712 890', 'ONLINE');

INSERT INTO pacientes (codigo_historial, nombre_completo, edad, grupo_sanguineo, patologia, id_clinica) VALUES
('YZS-PAC-101', 'Elena Navarro Vidal', 64, 'A+', 'Insuficiencia cardíaca crónica', 1),
('YZS-PAC-102', 'Carlos Mendoza Ruiz', 52, 'O+', 'Hipertensión arterial severa', 1),
('YZS-PAC-103', 'Sofía Belenguer Ortiz', 38, 'B-', 'Arritmia sinusal en seguimiento', 2),
('YZS-PAC-104', 'Javier Alarcón Gómez', 71, 'O-', 'EPOC moderado / control SpO2', 3),
('YZS-PAC-105', 'Lucía Ferrer Santamaría', 45, 'AB+', 'Postoperatorio valvular mitral', 2),
('YZS-PAC-106', 'Miguel Ángel Torres Pino', 59, 'A-', 'Cardiopatía isquémica estable', 4);

INSERT INTO sensores_iot (serial_dispositivo, modelo, bateria_pct, estado, id_paciente) VALUES
('YZS-BAND-8801', 'YZS-VitalCore PRO v2', 94, 'ACTIVO', 1),
('YZS-BAND-8802', 'YZS-VitalCore PRO v2', 81, 'ACTIVO', 2),
('YZS-BAND-8803', 'YZS-VitalCore ONE', 98, 'ACTIVO', 3),
('YZS-BAND-8804', 'YZS-VitalCore PRO v2', 67, 'ACTIVO', 4),
('YZS-BAND-8805', 'YZS-VitalCore PRO v2', 89, 'ACTIVO', 5),
('YZS-BAND-8806', 'YZS-VitalCore ONE', 75, 'ACTIVO', 6);

INSERT INTO lecturas_biometricas (id_paciente, frecuencia_cardiaca, spo2, temperatura, estado_alerta, observaciones) VALUES
(1, 74, 98.2, 36.6, 'NORMAL', 'Ritmo sinusal estable en reposo'),
(2, 118, 95.4, 37.1, 'PRECAUCION', 'Taquicardia leve tras esfuerzo moderado'),
(3, 68, 99.0, 36.5, 'NORMAL', 'Parámetros dentro de rango óptimo'),
(4, 134, 88.5, 37.9, 'CRITICA', 'Desaturación de oxígeno y taquicardia - aviso a guardia'),
(5, 79, 97.8, 36.7, 'NORMAL', 'Evolución postoperatoria favorable'),
(6, 71, 98.5, 36.4, 'NORMAL', 'Control matinal sin incidencias');
