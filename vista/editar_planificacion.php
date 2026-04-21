<?php
require_once __DIR__ . '/../procesamiento/auth_check.php';
require_once __DIR__ . '/../procesamiento/planificacion_service.php'; // Ya tenemos funciones útiles aquí

$planificacion_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$planificacion_id) {
    header('Location: planificaciones.php');
    exit;
}

// Función para obtener los datos de una planificación específica
function getPlanificacionParaEdicion($id) {
    $pdo = getPdoConnection();
    $stmt = $pdo->prepare(
        "SELECT p.*, hp.dia, hp.hora_id, hp.aula_id
         FROM planificaciones p
         LEFT JOIN horarios_planificados hp ON p.id = hp.planificacion_id
         WHERE p.id = :id"
    );
    $stmt->execute([':id' => $id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

$plan_data = getPlanificacionParaEdicion($planificacion_id);

$user_role = isset($_SESSION['rol']) ? strtolower($_SESSION['rol']) : 'planificador';
$is_admin = (strpos($user_role, 'admin') !== false) || ($user_role === 'administrador') || (isset($_SESSION['username']) && stripos($_SESSION['username'], 'admin') !== false);

$is_profesor = (strpos($user_role, 'profesor') !== false);

// If the user is a professor, ensure they can only edit their own planificaciones
if ($is_profesor) {
  $session_docente = isset($_SESSION['docente_id']) ? (int)$_SESSION['docente_id'] : null;
  $plan_docente = isset($plan_data['docente_id']) ? (int)$plan_data['docente_id'] : null;
  if ($session_docente === null || $plan_docente !== $session_docente) {
    $_SESSION['error_message'] = "No tiene permisos para editar esta planificación.";
    header('Location: inicio_profesor.php');
    exit;
  }
}

// Si no se encuentra la planificación, redirigir
if (!$plan_data) {
    $_SESSION['error_message'] = "Planificación no encontrada.";
    header('Location: planificaciones.php');
    exit;
}

// Obtener todos los datos para los desplegables
$formData = getAllDataForForms();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Editar Planificación - SIGEPLAN</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="estilos/styles_panel.css">
</head>
<body>
  <?php require_once __DIR__ . '/componentes/header.php'; ?>

  <main class="container">
    <div class="page-header">
        <h1>Editar Planificación Académica</h1>
        <a href="planificaciones.php" class="btn btn-secondary">Volver al Panel</a>
    </div>

    <?php if (isset($_SESSION['form_error'])): ?>
      <div class="error-banner"><?php echo htmlspecialchars($_SESSION['form_error']); unset($_SESSION['form_error']); ?></div>
    <?php endif; ?>

    <form class="form-creacion" action="../procesamiento/editar_planificacion_action.php" method="post">
      <input type="hidden" name="planificacion_id" value="<?php echo $plan_data['id']; ?>">

      <div class="form-grid">
        
        <div class="form-group">
          <label for="periodo">Periodo Académico</label>
          <input type="text" id="periodo" name="periodo" value="<?php echo htmlspecialchars($plan_data['periodo_id']); ?>" readonly>
        </div>

        <div class="form-group">
          <label for="sede">Sede</label>
          <select id="sede" name="sede" required>
            <?php foreach ($formData['sedes'] as $sede): ?>
              <option value="<?php echo $sede['id']; ?>" <?php echo ($sede['id'] == $plan_data['sede_id']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($sede['nombre']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="pnf">Programa de Formación (PNF)</label>
          <select id="pnf" name="pnf" required>
            <?php foreach ($formData['pnfs'] as $pnf): ?>
              <option value="<?php echo $pnf['id']; ?>" <?php echo ($pnf['id'] == $plan_data['pnf_id']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($pnf['descripcion']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="unidad_curricular">Unidad Curricular (Materia)</label>
          <select id="unidad_curricular" name="unidad_curricular" required>
             <?php foreach ($formData['unidades_curriculares'] as $uc): ?>
                <option value="<?php echo $uc['id']; ?>" <?php echo ($uc['id'] == $plan_data['uc_id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($uc['nombre']); ?>
                </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="docente">Docente</label>
          <select id="docente" name="docente" required>
            <?php foreach ($formData['docentes'] as $docente): ?>
              <option value="<?php echo $docente['id']; ?>" <?php echo ($docente['id'] == $plan_data['docente_id']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($docente['apellido'] . ', ' . $docente['nombre']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="aula">Aula</label>
          <select id="aula" name="aula" required>
            <?php foreach ($formData['aulas'] as $aula): ?>
                <option value="<?php echo $aula['id']; ?>" <?php echo ($aula['id'] == $plan_data['aula_id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($aula['nombre']); ?>
                </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="dia">Día de la Semana</label>
          <select id="dia" name="dia" required>
            <?php $dias = ['LUNES', 'MARTES', 'MIERCOLES', 'JUEVES', 'VIERNES', 'SABADO']; ?>
            <?php foreach ($dias as $d): ?>
              <option value="<?php echo $d; ?>" <?php echo ($d == $plan_data['dia']) ? 'selected' : ''; ?>><?php echo ucfirst(strtolower($d)); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="hora">Bloque Horario</label>
          <select id="hora" name="hora" required>
            <?php foreach ($formData['horas'] as $hora): ?>
              <option value="<?php echo $hora['id']; ?>" <?php echo ($hora['id'] == $plan_data['hora_id']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($hora['hora_academica']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        
        <div class="form-group">
          <label for="semana">Tipo de Semana</label>
          <select id="semana" name="semana">
            <?php foreach ($formData['semanas'] as $semana): ?>
                <option value="<?php echo $semana['id']; ?>" <?php echo ($semana['id'] == $plan_data['semana_id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($semana['descripcion']); ?>
                </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="cantidad_estimada">Estudiantes Estimados</label>
          <input type="number" id="cantidad_estimada" name="cantidad_estimada" min="1" max="100" value="<?php echo htmlspecialchars($plan_data['cant_estudiantes']); ?>">
        </div>

      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Guardar Cambios</button>
      </div>
    </form>
    <?php if ($is_admin): ?>
      <div class="admin-actions" style="margin-top:16px;">
        <form action="../procesamiento/planificacion_actions.php" method="post" style="display:inline-block; margin-right:8px;">
          <input type="hidden" name="id" value="<?php echo $plan_data['id']; ?>">
          <input type="hidden" name="action" value="approve">
          <button type="submit" class="btn btn-success" onclick="return confirm('¿Está seguro de que desea APROBAR esta planificación?')">Aprobar</button>
        </form>

        <form action="../procesamiento/planificacion_actions.php" method="post" style="display:inline-block;">
          <input type="hidden" name="id" value="<?php echo $plan_data['id']; ?>">
          <input type="hidden" name="action" value="reject">
          <button type="submit" class="btn btn-danger" onclick="return confirm('¿Está seguro de que desea RECHAZAR esta planificación?')">Rechazar</button>
        </form>
      </div>
    <?php endif; ?>
  </main>
  
</body>
</html>
