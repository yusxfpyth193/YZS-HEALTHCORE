<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db_config.php';

try {
    $pdo = getDBConnection();

    $kpis = [
        'clinicas'  => (int)$pdo->query("SELECT COUNT(*) FROM clinicas WHERE estado='ONLINE'")->fetchColumn(),
        'pacientes' => (int)$pdo->query("SELECT COUNT(*) FROM pacientes")->fetchColumn(),
        'sensores'  => (int)$pdo->query("SELECT COUNT(*) FROM sensores_iot WHERE estado='ACTIVO'")->fetchColumn(),
        'criticas'  => (int)$pdo->query("SELECT COUNT(*) FROM lecturas_biometricas l INNER JOIN (SELECT id_paciente, MAX(id_lectura) AS max_id FROM lecturas_biometricas GROUP BY id_paciente) ult ON l.id_lectura = ult.max_id WHERE l.estado_alerta = 'CRITICA'")->fetchColumn(),
    ];

    $sql = "SELECT p.id_paciente, p.codigo_historial, p.nombre_completo, p.edad, p.grupo_sanguineo, p.patologia,
                   c.nombre AS clinica, c.ciudad,
                   s.serial_dispositivo, s.modelo, s.bateria_pct,
                   l.frecuencia_cardiaca, l.spo2, l.temperatura, l.estado_alerta, l.observaciones,
                   DATE_FORMAT(l.fecha_lectura, '%H:%i:%s') AS hora_lectura
            FROM pacientes p
            JOIN clinicas c ON p.id_clinica = c.id_clinica
            JOIN sensores_iot s ON p.id_paciente = s.id_paciente
            JOIN lecturas_biometricas l ON p.id_paciente = l.id_paciente
            INNER JOIN (
                SELECT id_paciente, MAX(id_lectura) AS max_id
                FROM lecturas_biometricas
                GROUP BY id_paciente
            ) ult ON l.id_lectura = ult.max_id
            ORDER BY FIELD(l.estado_alerta, 'CRITICA', 'PRECAUCION', 'NORMAL'), p.id_paciente DESC";

    $registros = $pdo->query($sql)->fetchAll();

    echo json_encode([
        'status' => 'ok',
        'server_time' => date('H:i:s'),
        'kpis' => $kpis,
        'registros' => $registros
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
