<?php
require_once __DIR__ . '/db_config.php';
$db_online = false;
$stats = ['clinicas' => 0, 'pacientes' => 0, 'sensores' => 0];
$latencia_ms = 0;

try {
    $t0 = microtime(true);
    $pdo = getDBConnection();
    $latencia_ms = round((microtime(true) - $t0) * 1000, 2);
    $db_online = true;
    $stats['clinicas']  = (int)$pdo->query("SELECT COUNT(*) FROM clinicas")->fetchColumn();
    $stats['pacientes'] = (int)$pdo->query("SELECT COUNT(*) FROM pacientes")->fetchColumn();
    $stats['sensores']  = (int)$pdo->query("SELECT COUNT(*) FROM sensores_iot")->fetchColumn();
} catch (Throwable $e) {
    $db_error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>YZS-HEALTHCORE | Plataforma SaaS de Telemetría Biomédica</title>
<style>
  :root {
    --bg: #0b1120; --card: #111827; --border: #1f2937;
    --primary: #0ea5e9; --accent: #10b981; --text: #f3f4f6; --muted: #9ca3af;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', system-ui, sans-serif; }
  body { background: var(--bg); color: var(--text); line-height: 1.6; }
  header { background: rgba(17,24,39,0.95); border-bottom: 1px solid var(--border); padding: 1rem 5%; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 10; }
  .logo { font-size: 1.35rem; font-weight: 800; letter-spacing: 0.5px; color: #fff; display: flex; align-items: center; gap: 10px; }
  .logo span { color: var(--primary); }
  .badge-live { background: rgba(16,185,129,0.15); color: var(--accent); border: 1px solid rgba(16,185,129,0.4); padding: 4px 12px; border-radius: 999px; font-size: 0.8rem; font-weight: 600; }
  .hero { padding: 4.5rem 5% 3.5rem; max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 2.5rem; align-items: center; }
  .hero h1 { font-size: 2.6rem; line-height: 1.2; margin-bottom: 1rem; }
  .hero h1 span { color: var(--primary); }
  .hero p { color: var(--muted); font-size: 1.1rem; margin-bottom: 2rem; }
  .btn { display: inline-block; background: var(--primary); color: #fff; padding: 0.85rem 1.75rem; border-radius: 8px; text-decoration: none; font-weight: 700; transition: 0.2s; }
  .btn:hover { background: #0284c7; transform: translateY(-1px); }
  .status-box { background: var(--card); border: 1px solid var(--border); border-radius: 14px; padding: 1.75rem; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.4); }
  .status-box h3 { font-size: 1rem; text-transform: uppercase; letter-spacing: 1px; color: var(--muted); margin-bottom: 1rem; }
  .status-row { display: flex; justify-content: space-between; padding: 0.7rem 0; border-bottom: 1px solid var(--border); font-size: 0.92rem; }
  .status-row:last-child { border-bottom: none; }
  .ok { color: var(--accent); font-weight: 700; }
  .err { color: #ef4444; font-weight: 700; }
  .grid-section { max-width: 1200px; margin: 0 auto 4rem; padding: 0 5%; }
  .section-title { font-size: 1.5rem; margin-bottom: 1.5rem; border-left: 4px solid var(--primary); padding-left: 12px; }
  .cards { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5rem; }
  .card { background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 1.5rem; }
  .card h4 { color: var(--primary); margin-bottom: 0.5rem; font-size: 1.1rem; }
  .card p { color: var(--muted); font-size: 0.92rem; }
  .kpi-strip { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5rem; margin-bottom: 3rem; }
  .kpi { background: linear-gradient(145deg, #111827, #0f172a); border: 1px solid var(--border); border-radius: 12px; padding: 1.5rem; text-align: center; }
  .kpi .num { font-size: 2.3rem; font-weight: 800; color: var(--primary); }
  .kpi .lbl { color: var(--muted); font-size: 0.9rem; }
  footer { text-align: center; padding: 2rem; border-top: 1px solid var(--border); color: var(--muted); font-size: 0.85rem; }
  @media (max-width: 850px) { .hero, .cards, .kpi-strip { grid-template-columns: 1fr; } }
</style>
</head>
<body>
<header>
  <div class="logo">YZS-<span>HEALTHCORE</span></div>
  <div style="display:flex; gap:15px; align-items:center;">
    <span class="badge-live"><?= $db_online ? '● INFRAESTRUCTURA OPERATIVA' : '● ERROR DE CONEXIÓN' ?></span>
    <a href="panel.php" class="btn" style="padding:0.5rem 1.1rem; font-size:0.9rem;">Abrir Consola Clínica &rarr;</a>
  </div>
</header>

<section class="hero">
  <div>
    <h1>Telemetría Biomédica Segura sobre <span>Arquitectura Zero-Trust</span></h1>
    <p>Plataforma empresarial de monitorización clínica remota con aislamiento por VLANs, cifrado TLS/HTTPS, observabilidad en tiempo real con Prometheus & Grafana y respaldo deduplicado con Borg Backup.</p>
    <a href="panel.php" class="btn">Acceder al Panel Clínico en Vivo</a>
  </div>
  <div class="status-box">
    <h3>Diagnóstico de Red en Tiempo Real</h3>
    <div class="status-row"><span>Frontend Web (VLAN 10)</span><span class="ok">10.10.10.10 (HTTPS/TLS)</span></div>
    <div class="status-row"><span>Core Datos (VLAN 20)</span><span class="<?= $db_online ? 'ok' : 'err' ?>"><?= $db_online ? '10.10.20.10:3306 ONLINE' : 'OFFLINE' ?></span></div>
    <div class="status-row"><span>Motor Relacional</span><span>MySQL 8.4 LTS (InnoDB)</span></div>
    <div class="status-row"><span>Latencia Inter-VLAN</span><span class="ok"><?= $latencia_ms ?> ms</span></div>
    <div class="status-row"><span>Aislamiento Perimetral</span><span class="ok">UFW + OPNsense Activo</span></div>
    <div class="status-row"><span>Gestión & Observabilidad</span><span>VLAN 99 (Ansible + Grafana)</span></div>
  </div>
</section>

<section class="grid-section">
  <div class="kpi-strip">
    <div class="kpi"><div class="num"><?= $stats['clinicas'] ?></div><div class="lbl">Clínicas Privadas Conectadas</div></div>
    <div class="kpi"><div class="num"><?= $stats['pacientes'] ?></div><div class="lbl">Pacientes en Seguimiento Remoto</div></div>
    <div class="kpi"><div class="num"><?= $stats['sensores'] ?></div><div class="lbl">Bandas Biométricas IoT Activas</div></div>
  </div>

  <h2 class="section-title">Pilares Tecnológicos de YZS-HEALTHCORE</h2>
  <div class="cards">
    <div class="card">
      <h4>1. Segmentación en 3 VLANs</h4>
      <p>Separación estricta entre la DMZ Web (VLAN 10), la red crítica de datos clínicos (VLAN 20) y el plano de administración y monitorización (VLAN 99).</p>
    </div>
    <div class="card">
      <h4>2. Automatización IaC con Ansible</h4>
      <p>Despliegue idempotente compuesto por 9 roles modulares versionados en Git, garantizando reproducibilidad y cero errores manuales.</p>
    </div>
    <div class="card">
      <h4>3. Resiliencia y Green IT</h4>
      <p>Copias de seguridad cifradas y deduplicadas con Borg Backup junto con políticas de contención de logs y eficiencia energética en Debian 13.</p>
    </div>
  </div>
</section>

<footer>
  YZS-HEALTHCORE Enterprise Infrastructure &bull; Desplegado con Ansible en Debian 13 &bull; Valencia, España
</footer>
</body>
</html>
