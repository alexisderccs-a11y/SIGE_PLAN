<?php
require_once __DIR__ . '/../procesamiento/auth_check.php';
require_once __DIR__ . '/../procesamiento/planificacion_service.php';

function getStatusInfo($status_code) {
    switch ($status_code) {
        case 1: return ['text' => 'Aprobado', 'class' => 'aprobado'];
        case 2: return ['text' => 'Rechazado', 'class' => 'rechazado'];
        default: return ['text' => 'Pendiente', 'class' => 'pendiente'];
    }
}

$formData = getAllDataForForms();
$periodo_actual = $formData['periodos'][0]['id'] ?? date('Y') . '-1';

// Datos para el resumen de la página de inicio
$stats = getPlanificacionesCounts($periodo_actual);
$statsPnf = getStatsByPnf($periodo_actual);

$user_role = isset($_SESSION['rol']) ? strtolower($_SESSION['rol']) : 'planificador';

?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Panel de Control - Planificación Académica</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="estilos/styles_panel.css">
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
    <?php if (isset($_SESSION['form_success'])): ?>
      <div class="success-banner"><?php echo htmlspecialchars($_SESSION['form_success']); unset($_SESSION['form_success']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['form_error'])): ?>
      <div class="error-banner"><?php echo htmlspecialchars($_SESSION['form_error']); unset($_SESSION['form_error']); ?></div>
    <?php endif; ?>

    <div class="page-header">
        <h1>Resumen del Periodo <?php echo htmlspecialchars($periodo_actual); ?></h1>
    </div>

    <!-- Tarjetas de estadísticas generales -->
    <div class="stats-grid">
      <div class="stats-card">
        <h3>Total Planificaciones</h3>
        <p><?php echo $stats['total']; ?></p>
      </div>
      <div class="stats-card">
        <h3>Pendientes</h3>
        <p><?php echo $stats['pendientes']; ?></p>
      </div>
      <div class="stats-card">
        <h3>Aprobadas</h3>
        <p><?php echo $stats['aprobadas']; ?></p>
      </div>
      <div class="stats-card">
        <h3>Rechazadas</h3>
        <p><?php echo $stats['rechazadas']; ?></p>
      </div>
    </div>

    <!-- Acciones principales -->
    <div class="dashboard-actions">
      <a href="planificaciones.php" class="btn-crear">Gestionar Planificaciones</a>
      <a href="crear_planificacion.php" class="btn-crear">+ Nueva Planificación</a>
    </div>

    <!-- Tabla de distribución por PNF -->
    <div class="page-header">
        <h2>Distribución por PNF</h2>
    </div>
    <?php if (empty($statsPnf)): ?>
      <div class="no-planificaciones">
          <p>Aún no hay planificaciones para mostrar estadísticas por PNF.</p>
      </div>
    <?php else: ?>
      <table class="planificaciones-table">
        <thead>
          <tr>
            <th>PNF</th>
            <th>Cantidad de Planificaciones</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($statsPnf as $row): ?>
          <tr>
            <td><?php echo htmlspecialchars($row['pnf']); ?></td>
            <td><?php echo htmlspecialchars($row['total']); ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>

  </main>
</body>
</html>
