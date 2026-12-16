<?php
require_once __DIR__ . '/db_config.php';
$pdo = getDBConnection();
$mensaje = '';
$tipo_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    try {
        if ($_POST['accion'] === 'nuevo_paciente') {
            $nombre    = trim($_POST['nombre_completo']);
            $edad      = (int)$_POST['edad'];
            $grupo     = trim($_POST['grupo_sanguineo']);
            $patologia = trim($_POST['patologia']);
            $id_clinica = (int)$_POST['id_clinica'];
            $modelo    = trim($_POST['modelo_sensor']);
            $fc        = (int)$_POST['frecuencia_cardiaca'];
            $spo2      = (float)$_POST['spo2'];
            $temp      = (float)$_POST['temperatura'];
            $obs       = trim($_POST['observaciones']) ?: 'Alta inicial en consola clínica';

            $alerta = 'NORMAL';
            if ($fc > 125 || $fc < 45 || $spo2 < 90.0 || $temp >= 38.5) {
                $alerta = 'CRITICA';
            } elseif ($fc > 105 || $spo2 < 94.0 || $temp >= 37.5) {
                $alerta = 'PRECAUCION';
            }

            $pdo->beginTransaction();
            $num = rand(200, 999);
            $cod_pac = "YZS-PAC-" . $num;
            $cod_sen = "YZS-BAND-" . rand(9000, 9999);

            $stmt = $pdo->prepare("INSERT INTO pacientes (codigo_historial, nombre_completo, edad, grupo_sanguineo, patologia, id_clinica) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$cod_pac, $nombre, $edad, $grupo, $patologia, $id_clinica]);
            $id_pac = $pdo->lastInsertId();

            $stmtS = $pdo->prepare("INSERT INTO sensores_iot (serial_dispositivo, modelo, bateria_pct, estado, id_paciente) VALUES (?, ?, 100, 'ACTIVO', ?)");
            $stmtS->execute([$cod_sen, $modelo, $id_pac]);

            $stmtL = $pdo->prepare("INSERT INTO lecturas_biometricas (id_paciente, frecuencia_cardiaca, spo2, temperatura, estado_alerta, observaciones) VALUES (?, ?, ?, ?, ?, ?)");
            $stmtL->execute([$id_pac, $fc, $spo2, $temp, $alerta, $obs]);

            $pdo->commit();
            $mensaje = "Cliente/Paciente registrado correctamente ($cod_pac) con sensor $cod_sen vinculado en MySQL (VLAN 20).";
            $tipo_msg = 'ok';
        } elseif ($_POST['accion'] === 'nueva_lectura') {
            $id_pac = (int)$_POST['id_paciente'];
            $fc     = (int)$_POST['frecuencia_cardiaca'];
            $spo2   = (float)$_POST['spo2'];
            $temp   = (float)$_POST['temperatura'];
            $obs    = trim($_POST['observaciones']) ?: 'Telemetría recibida en tiempo real';

            $alerta = 'NORMAL';
            if ($fc > 125 || $fc < 45 || $spo2 < 90.0 || $temp >= 38.5) {
                $alerta = 'CRITICA';
            } elseif ($fc > 105 || $spo2 < 94.0 || $temp >= 37.5) {
                $alerta = 'PRECAUCION';
            }

            $stmtL = $pdo->prepare("INSERT INTO lecturas_biometricas (id_paciente, frecuencia_cardiaca, spo2, temperatura, estado_alerta, observaciones) VALUES (?, ?, ?, ?, ?, ?)");
            $stmtL->execute([$id_pac, $fc, $spo2, $temp, $alerta, $obs]);
            $mensaje = "Nueva telemetría biométrica transmitida a srv-db-core (Estado: $alerta).";
            $tipo_msg = 'ok';
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $mensaje = "Error al escribir en VLAN 20: " . $e->getMessage();
        $tipo_msg = 'err';
    }
}

$clinicas = $pdo->query("SELECT id_clinica, nombre, ciudad FROM clinicas ORDER BY id_clinica")->fetchAll();
$pacientes_lista = $pdo->query("SELECT id_paciente, codigo_historial, nombre_completo FROM pacientes ORDER BY id_paciente DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Consola Clínica en Tiempo Real | YZS-HEALTHCORE</title>
<style>
  :root {
    --bg: #0b1120; --card: #111827; --border: #1f2937;
    --primary: #0ea5e9; --accent: #10b981; --warn: #f59e0b; --danger: #ef4444;
    --text: #f3f4f6; --muted: #9ca3af;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', system-ui, sans-serif; }
  body { background: var(--bg); color: var(--text); }
  header { background: #111827; border-bottom: 1px solid var(--border); padding: 1rem 4%; display: flex; justify-content: space-between; align-items: center; }
  .logo { font-size: 1.25rem; font-weight: 800; color: #fff; text-decoration: none; }
  .logo span { color: var(--primary); }
  .sync-pill { background: rgba(14,165,233,0.15); border: 1px solid rgba(14,165,233,0.4); color: #38bdf8; padding: 5px 12px; border-radius: 999px; font-size: 0.8rem; font-weight: 600; }
  .container { max-width: 1320px; margin: 2rem auto; padding: 0 4%; }
  .alert-banner { padding: 0.9rem 1.2rem; border-radius: 8px; margin-bottom: 1.5rem; font-weight: 600; }
  .alert-ok { background: rgba(16,185,129,0.15); border: 1px solid var(--accent); color: #6ee7b7; }
  .alert-err { background: rgba(239,68,68,0.15); border: 1px solid var(--danger); color: #fca5a5; }
  .kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.2rem; margin-bottom: 2rem; }
  .kpi { background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 1.25rem; }
  .kpi .val { font-size: 2rem; font-weight: 800; color: #fff; }
  .kpi .lbl { font-size: 0.85rem; color: var(--muted); }
  .kpi.crit .val { color: var(--danger); }
  .forms-grid { display: grid; grid-template-columns: 1.3fr 0.7fr; gap: 1.5rem; margin-bottom: 2rem; }
  .panel-box { background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 1.5rem; }
  .panel-box h3 { font-size: 1.05rem; margin-bottom: 1rem; color: var(--primary); border-bottom: 1px solid var(--border); padding-bottom: 0.6rem; }
  .form-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.8rem; margin-bottom: 0.8rem; }
  .form-row-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.8rem; margin-bottom: 0.8rem; }
  label { display: block; font-size: 0.78rem; color: var(--muted); margin-bottom: 4px; }
  input, select { width: 100%; background: #0b1120; border: 1px solid #374151; color: #fff; padding: 0.55rem 0.7rem; border-radius: 6px; font-size: 0.9rem; }
  input:focus, select:focus { outline: none; border-color: var(--primary); }
  button { background: var(--primary); color: #fff; border: none; padding: 0.7rem 1.2rem; border-radius: 6px; font-weight: 700; cursor: pointer; width: 100%; margin-top: 0.4rem; }
  button:hover { background: #0284c7; }
  button.btn-green { background: var(--accent); color: #052e16; }
  button.btn-green:hover { background: #059669; color: #fff; }
  table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
  th { text-align: left; padding: 0.85rem; background: #0f172a; color: var(--muted); border-bottom: 1px solid var(--border); font-size: 0.78rem; text-transform: uppercase; }
  td { padding: 0.85rem; border-bottom: 1px solid var(--border); }
  tr:hover { background: rgba(255,255,255,0.02); }
  .tag { padding: 3px 9px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; }
  .tag-NORMAL { background: rgba(16,185,129,0.15); color: #34d399; }
  .tag-PRECAUCION { background: rgba(245,158,11,0.15); color: #fbbf24; }
  .tag-CRITICA { background: rgba(239,68,68,0.2); color: #f87171; border: 1px solid rgba(239,68,68,0.5); }
  @media (max-width: 950px) { .kpis, .forms-grid, .form-row, .form-row-2 { grid-template-columns: 1fr; } }
</style>
</head>
<body>
<header>
  <a href="index.php" class="logo">YZS-<span>HEALTHCORE</span> &bull; Consola Clínica</a>
  <div style="display:flex; gap:12px; align-items:center;">
    <span class="sync-pill" id="sync-status">● Sincronización en vivo (4s) &bull; Última: --:--:--</span>
    <a href="index.php" style="color:#9ca3af; text-decoration:none; font-size:0.9rem;">&larr; Inicio</a>
  </div>
</header>

<div class="container">
  <?php if ($mensaje): ?>
    <div class="alert-banner <?= $tipo_msg === 'ok' ? 'alert-ok' : 'alert-err' ?>"><?= htmlspecialchars($mensaje) ?></div>
  <?php endif; ?>

  <div class="kpis">
    <div class="kpi"><div class="val" id="kpi-clinicas">-</div><div class="lbl">Clínicas Conectadas</div></div>
    <div class="kpi"><div class="val" id="kpi-pacientes">-</div><div class="lbl">Clientes / Pacientes Activos</div></div>
    <div class="kpi"><div class="val" id="kpi-sensores">-</div><div class="lbl">Sensores IoT Vinculados</div></div>
    <div class="kpi crit"><div class="val" id="kpi-criticas">-</div><div class="lbl">Alertas Clínicas Críticas</div></div>
  </div>

  <div class="forms-grid">
    <div class="panel-box">
      <h3>+ Alta de Nuevo Cliente / Paciente y Vinculación de Sensor IoT</h3>
      <form method="POST">
        <input type="hidden" name="accion" value="nuevo_paciente">
        <div class="form-row">
          <div><label>Nombre completo del cliente</label><input type="text" name="nombre_completo" placeholder="Ej. Dra. Laura Martínez" required></div>
          <div><label>Edad</label><input type="number" name="edad" value="44" min="1" max="115" required></div>
          <div><label>Grupo Sanguíneo</label>
            <select name="grupo_sanguineo">
              <option>A+</option><option>O+</option><option>B+</option><option>AB+</option>
              <option>A-</option><option>O-</option><option>B-</option><option>AB-</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div><label>Clínica Asignada</label>
            <select name="id_clinica">
              <?php foreach ($clinicas as $c): ?>
                <option value="<?= $c['id_clinica'] ?>"><?= htmlspecialchars($c['nombre'] . ' (' . $c['ciudad'] . ')') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div><label>Patología / Seguimiento</label><input type="text" name="patologia" value="Monitorización preventiva" required></div>
          <div><label>Dispositivo Biométrico</label>
            <select name="modelo_sensor">
              <option>YZS-VitalCore PRO v2</option>
              <option>YZS-VitalCore ONE</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div><label>Frecuencia Cardíaca (lpm)</label><input type="number" name="frecuencia_cardiaca" value="76" required></div>
          <div><label>Saturación SpO2 (%)</label><input type="number" step="0.1" name="spo2" value="98.5" required></div>
          <div><label>Temperatura (°C)</label><input type="number" step="0.1" name="temperatura" value="36.6" required></div>
        </div>
        <button type="submit" class="btn-green">Registrar Cliente en MySQL (VLAN 20) y Activar Telemetría</button>
      </form>
    </div>

    <div class="panel-box">
      <h3>Simular Nueva Lectura de Sensor</h3>
      <form method="POST">
        <input type="hidden" name="accion" value="nueva_lectura">
        <div style="margin-bottom:0.8rem;">
          <label>Seleccionar Paciente Monitorizado</label>
          <select name="id_paciente">
            <?php foreach ($pacientes_lista as $p): ?>
              <option value="<?= $p['id_paciente'] ?>"><?= htmlspecialchars($p['codigo_historial'] . ' - ' . $p['nombre_completo']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <div><label>FC (lpm)</label><input type="number" name="frecuencia_cardiaca" value="132" required></div>
          <div><label>SpO2 (%)</label><input type="number" step="0.1" name="spo2" value="89.0" required></div>
          <div><label>Temp (°C)</label><input type="number" step="0.1" name="temperatura" value="37.8" required></div>
        </div>
        <div style="margin-bottom:0.8rem;">
          <label>Nota Clínica</label>
          <input type="text" name="observaciones" value="Pico de frecuencia detectado por banda IoT">
        </div>
        <button type="submit">Transmitir Lectura en Tiempo Real</button>
      </form>
    </div>
  </div>

  <div class="panel-box">
    <h3>Monitorización Biométrica en Tiempo Real (Conexión Directa srv-app-web &rarr; srv-db-core)</h3>
    <div style="overflow-x:auto;">
      <table>
        <thead>
          <tr>
            <th>Historial</th>
            <th>Paciente / Cliente</th>
            <th>Clínica</th>
            <th>Sensor IoT</th>
            <th>FC (lpm)</th>
            <th>SpO2</th>
            <th>Temp</th>
            <th>Estado</th>
            <th>Última Lectura</th>
          </tr>
        </thead>
        <tbody id="tabla-telemetria">
          <tr><td colspan="9" style="text-align:center; color:#9ca3af;">Cargando telemetría desde MySQL 8.4 (10.10.20.10)...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
async function actualizarTelemetria() {
  try {
    const res = await fetch('api_telemetria.php?t=' + Date.now());
    const data = await res.json();
    if (data.status !== 'ok') return;

    document.getElementById('kpi-clinicas').textContent  = data.kpis.clinicas;
    document.getElementById('kpi-pacientes').textContent = data.kpis.pacientes;
    document.getElementById('kpi-sensores').textContent  = data.kpis.sensores;
    document.getElementById('kpi-criticas').textContent  = data.kpis.criticas;
    document.getElementById('sync-status').textContent   = '● Sincronizado en vivo (VLAN 20) • ' + data.server_time;

    const tbody = document.getElementById('tabla-telemetria');
    tbody.innerHTML = data.registros.map(r => `
      <tr>
        <td><strong>${r.codigo_historial}</strong></td>
        <td>${r.nombre_completo} <span style="color:#9ca3af; font-size:0.8rem;">(${r.edad}a, ${r.grupo_sanguineo})</span><br><span style="color:#9ca3af; font-size:0.78rem;">${r.patologia}</span></td>
        <td>${r.clinica}<br><span style="color:#9ca3af; font-size:0.78rem;">${r.ciudad}</span></td>
        <td>${r.serial_dispositivo}<br><span style="color:#10b981; font-size:0.78rem;">${r.modelo} (${r.bateria_pct}%)</span></td>
        <td><strong>${r.frecuencia_cardiaca}</strong> lpm</td>
        <td><strong>${r.spo2}%</strong></td>
        <td>${r.temperatura} °C</td>
        <td><span class="tag tag-${r.estado_alerta}">${r.estado_alerta}</span></td>
        <td>${r.hora_lectura}<br><span style="color:#9ca3af; font-size:0.75rem;">${r.observaciones || ''}</span></td>
      </tr>
    `).join('');
  } catch (err) {
    document.getElementById('sync-status').textContent = '● Reconectando con srv-db-core...';
  }
}

actualizarTelemetria();
setInterval(actualizarTelemetria, 4000);
</script>
</body>
</html>
