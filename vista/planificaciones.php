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

$filter = $_GET['view'] ?? 'all';
$statusParam = null;
switch ($filter) {
    case 'pending': $statusParam = 0; break;
    case 'approved': $statusParam = 1; break;
    case 'rejected': $statusParam = 2; break;
    default: $statusParam = null; break;
}

$user_role = isset($_SESSION['rol']) ? strtolower($_SESSION['rol']) : 'planificador';
$is_professor = (strpos($user_role, 'profesor') !== false);
$docente_filter = $is_professor && isset($_SESSION['docente_id']) ? (int)$_SESSION['docente_id'] : null;
$planificaciones = getPlanificacionesDetalladas($periodo_actual, $statusParam, $docente_filter);
$is_admin = (strpos($user_role, 'admin') !== false) || ($user_role === 'administrador') || (isset($_SESSION['username']) && stripos($_SESSION['username'], 'admin') !== false);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Planificaciones - SIGEPLAN</title>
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

    <div class="page-header">
        <h1>Planificaciones - Periodo <?php echo htmlspecialchars($periodo_actual); ?></h1>
        <a href="crear_planificacion.php" class="btn btn-primary" style="margin-left:20px;">+ Nueva</a>
        <div class="filter-tabs">
            <a href="planificaciones.php?view=all" class="<?php echo $filter === 'all' ? 'active' : ''; ?>">Todas</a>
            <a href="planificaciones.php?view=pending" class="<?php echo $filter === 'pending' ? 'active' : ''; ?>">Pendientes</a>
            <a href="planificaciones.php?view=approved" class="<?php echo $filter === 'approved' ? 'active' : ''; ?>">Aprobadas</a>
            <a href="planificaciones.php?view=rejected" class="<?php echo $filter === 'rejected' ? 'active' : ''; ?>">Rechazadas</a>
        </div>
    </div>

    <div class="table-search">
        <input type="text" id="searchInput" placeholder="Buscar materia, docente, aula...">
    </div>
    <?php if (empty($planificaciones)): ?>
      <div class="no-planificaciones">
        <p>No se encontraron planificaciones para el filtro seleccionado.</p>
      </div>
    <?php else: ?>
      <table class="planificaciones-table">
        <thead>
          <tr>
            <th>Materia / PNF</th>
            <th>Docente</th>
            <th>Horario</th>
            <th>Ubicación</th>
            <th>Estado</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($planificaciones as $plan): 
              $status_info = getStatusInfo($plan['aprobado']);
              $rowClass = $status_info['class'];
          ?>
            <tr class="<?php echo $rowClass; ?>">
              <td>
                <strong><?php echo htmlspecialchars($plan['materia']); ?></strong><br>
                <small><?php echo htmlspecialchars($plan['pnf_desc']); ?></small>
              </td>
              <td><?php echo htmlspecialchars($plan['docente_apellido'] . ', ' . $plan['docente_nombre']); ?></td>
              <td><?php echo htmlspecialchars($plan['dia'] . ' / ' . $plan['bloque_horario']); ?></td>
              <td>
                <?php echo htmlspecialchars($plan['aula']); ?><br>
                <small>(<?php echo htmlspecialchars($plan['sede']); ?>)</small>
              </td>
              <td>
                <span class="status-badge status-<?php echo $status_info['class']; ?>">
                  <?php echo $status_info['text']; ?>
                </span>
              </td>
              <td class="actions">
                <a href="editar_planificacion.php?id=<?php echo $plan['planificacion_id']; ?>">Editar</a>

                <?php if ($is_admin): ?>
                  <?php if ($plan['aprobado'] == 0): // PENDIENTE ?>
                    <form action="../procesamiento/planificacion_actions.php" method="post" style="display:inline-block; margin-right:6px;">
                      <input type="hidden" name="id" value="<?php echo $plan['planificacion_id']; ?>">
                      <input type="hidden" name="action" value="approve">
                      <button type="submit" class="btn-action btn-approve" onclick="return confirm('¿Está seguro de que desea APROBAR esta planificación?')">Aprobar</button>
                    </form>

                    <form action="../procesamiento/planificacion_actions.php" method="post" style="display:inline-block; margin-right:6px;">
                      <input type="hidden" name="id" value="<?php echo $plan['planificacion_id']; ?>">
                      <input type="hidden" name="action" value="reject">
                      <button type="submit" class="btn-action btn-reject" onclick="return confirm('¿Está seguro de que desea RECHAZAR esta planificación?')">Rechazar</button>
                    </form>
                  <?php else: // APROBADA o RECHAZADA ?>
                    <a href="../procesamiento/planificacion_actions.php?id=<?php echo $plan['planificacion_id']; ?>&action=delete" class="delete" data-confirm="¿Está seguro de que desea ELIMINAR PERMANENTEMENTE esta planificación?">Borrar</a>
                  <?php endif; ?>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>

  </main>
  <script>
    document.getElementById('searchInput')?.addEventListener('input', function() {
      const query = this.value.toLowerCase();
      document.querySelectorAll('.planificaciones-table tbody tr').forEach(function(row) {
        const text = row.textContent.toLowerCase();
        row.style.display = text.indexOf(query) !== -1 ? '' : 'none';
      });
    });
  </script>
</body>
</html>
