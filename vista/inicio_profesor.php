<?php
require_once __DIR__ . '/../procesamiento/auth_check.php';
require_once __DIR__ . '/../procesamiento/planificacion_service.php';

// Sólo usuarios autenticados llegan aquí; filtramos por docente en sesión
start_secure_session();
if (!isset($_SESSION['authenticated']) || $_SESSION['authenticated'] !== true) {
    header('Location: login.php'); exit;
}

$user_role = isset($_SESSION['rol']) ? strtolower($_SESSION['rol']) : '';
$is_profesor = (strpos($user_role, 'profesor') !== false);
if (!$is_profesor) {
    // No autorizado para ver este dashboard
    $_SESSION['error_message'] = 'No tiene permisos para acceder al panel de profesor.';
    header('Location: planificaciones.php'); exit;
}

$docente_id = $_SESSION['docente_id'] ?? null;
$formData = getAllDataForForms();
$periodo_actual = $formData['periodos'][0]['id'] ?? date('Y') . '-1';

$planificaciones = getPlanificacionesDetalladas($periodo_actual, null, $docente_id);

// Preparar lista corta de recientes y última decisión (aprobado/rechazado)
$recent_planificaciones = array_slice($planificaciones, 0, 3);
$last_decision = null;
foreach ($planificaciones as $p) {
  if (isset($p['aprobado']) && $p['aprobado'] != 0) {
    $last_decision = $p;
    break;
  }
}

function getStatusText($code) {
    switch ($code) {
        case 1: return ['Aprobada','aprobado'];
        case 2: return ['Rechazada','rechazado'];
        default: return ['Pendiente','pendiente'];
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Panel Profesor - SIGEPLAN</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="estilos/styles_panel.css">
  <style>
    .prof-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:18px }
  </style>
</head>
<body>
  <?php require_once __DIR__ . '/componentes/header.php'; ?>
  <main class="container">
    <?php if (isset($_SESSION['success_message'])): ?>
      <div class="success-banner"><?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error_message'])): ?>
      <div class="error-banner"><?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?></div>
    <?php endif; ?>

    <?php if ($last_decision):
            $sd = getStatusText($last_decision['aprobado']);
    ?>
      <div class="<?php echo $sd[1] === 'aprobado' ? 'success-banner' : 'error-banner'; ?>" style="margin-bottom:18px;">
        Última decisión: La planificación <strong><?php echo htmlspecialchars($last_decision['materia']); ?></strong> fue <strong><?php echo $sd[0]; ?></strong>.
      </div>
    <?php endif; ?>

    <section style="margin-bottom:20px;">
      <h2>Actividad reciente</h2>
      <?php if (empty($recent_planificaciones)): ?>
        <div class="no-planificaciones">No hay actividad reciente.</div>
      <?php else: ?>
        <div style="display:flex; gap:12px; flex-wrap:wrap;">
          <?php foreach ($recent_planificaciones as $rp): $s = getStatusText($rp['aprobado']); ?>
            <div style="background:#fff; padding:12px 14px; border-radius:8px; box-shadow:0 4px 12px rgba(0,0,0,0.06); min-width:260px;">
              <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                <strong><?php echo htmlspecialchars($rp['materia']); ?></strong>
                <span class="status-badge status-<?php echo $s[1]; ?>"><?php echo $s[0]; ?></span>
              </div>
              <div style="font-size:0.9rem; color:#666;">
                <?php echo htmlspecialchars($rp['dia'] . ' / ' . $rp['bloque_horario']); ?><br>
                <small><?php echo htmlspecialchars($rp['aula'] . ' (' . $rp['sede'] . ')'); ?></small>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <div class="prof-header">
      <h1>Panel Profesor — <?php echo htmlspecialchars($_SESSION['username'] ?? 'Profesor'); ?></h1>
      <div>
        <a href="crear_planificacion.php" class="btn btn-primary">Crear / Mandar Planificación</a>
        <a href="planificaciones.php" class="btn btn-secondary">Ver Todas (solo lectura)</a>
      </div>
    </div>

    <section>
      <h2>Mis Planificaciones</h2>
      <?php if (empty($planificaciones)): ?>
        <div class="no-planificaciones">No tienes planificaciones registradas.</div>
      <?php else: ?>
        <table class="planificaciones-table">
          <thead>
            <tr>
              <th>Materia</th>
              <th>Horario</th>
              <th>Ubicación</th>
              <th>Estado</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($planificaciones as $p): $s = getStatusText($p['aprobado']); ?>
              <tr class="<?php echo $s[1]; ?>">
                <td><strong><?php echo htmlspecialchars($p['materia']); ?></strong><br><small><?php echo htmlspecialchars($p['pnf_desc']); ?></small></td>
                <td><?php echo htmlspecialchars($p['dia'] . ' / ' . $p['bloque_horario']); ?></td>
                <td><?php echo htmlspecialchars($p['aula'] . ' (' . $p['sede'] . ')'); ?></td>
                <td><span class="status-badge status-<?php echo $s[1]; ?>"><?php echo $s[0]; ?></span></td>
                <td>
                  <a href="editar_planificacion.php?id=<?php echo $p['planificacion_id']; ?>">Editar</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
