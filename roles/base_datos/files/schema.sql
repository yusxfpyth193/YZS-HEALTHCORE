CREATE TABLE IF NOT EXISTS clinicas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    ciudad VARCHAR(60) NOT NULL,
    telefono VARCHAR(20)
);

CREATE TABLE IF NOT EXISTS pacientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nhc VARCHAR(20) UNIQUE NOT NULL,
    nombre_completo VARCHAR(120) NOT NULL,
    patologia_cronica VARCHAR(100) NOT NULL,
    clinica_id INT,
    FOREIGN KEY (clinica_id) REFERENCES clinicas(id)
);

CREATE TABLE IF NOT EXISTS registros_monitorizacion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    paciente_id INT NOT NULL,
    frecuencia_cardiaca INT NOT NULL,
    saturacion_o2 DECIMAL(4,1) NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (paciente_id) REFERENCES pacientes(id)
);

INSERT IGNORE INTO clinicas (id, nombre, ciudad, telefono) VALUES
(1, 'Clínica Privada Turia Salud', 'Valencia', '960001122');

INSERT IGNORE INTO pacientes (id, nhc, nombre_completo, patologia_cronica, clinica_id) VALUES
(1, 'NHC-2026-001', 'Carlos Navarro Soler', 'Hipertensión arterial', 1),
(2, 'NHC-2026-002', 'Elena Martínez Gil', 'EPOC leve', 1);

INSERT INTO registros_monitorizacion (paciente_id, frecuencia_cardiaca, saturacion_o2)
SELECT 1, 74, 98.2 WHERE NOT EXISTS (SELECT 1 FROM registros_monitorizacion);
