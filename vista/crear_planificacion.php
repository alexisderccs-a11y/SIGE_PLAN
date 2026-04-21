<?php
require_once __DIR__ . '/../procesamiento/auth_check.php';
require_once __DIR__ . '/../procesamiento/planificacion_service.php';

// Ensure Maria Rodriguez is present in docentes so she appears in the select for admins
ensureDocenteExists('Maria', 'Rodriguez');

$formData = getAllDataForForms(); 
$periodo_actual = $formData['periodos'][0]['id'] ?? date('Y') . '-1';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Crear Nueva Planificación - SIGEPLAN</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="estilos/styles_panel.css">
</head>
<body>
  <?php require_once __DIR__ . '/componentes/header.php'; ?>

  <main class="container">
    <div class="page-header">
        <h1>Crear Nueva Planificación Académica</h1>
        <a href="planificaciones.php" class="btn btn-secondary">Volver al Panel</a>
    </div>

    <?php if (isset($_SESSION['form_error'])): ?>
      <div class="error-banner"><?php echo htmlspecialchars($_SESSION['form_error']); unset($_SESSION['form_error']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['form_success'])): ?>
      <div class="success-banner"><?php echo htmlspecialchars($_SESSION['form_success']); unset($_SESSION['form_success']); ?></div>
    <?php endif; ?>

    <form class="form-creacion" action="../procesamiento/crear_planificacion_action.php" method="post">
      <div class="form-grid">
        
        <div class="form-group">
          <label for="periodo">Periodo Académico</label>
          <input type="text" id="periodo" name="periodo" value="<?php echo htmlspecialchars($periodo_actual); ?>" readonly>
        </div>

        <div class="form-group">
          <label for="sede">Sede</label>
          <select id="sede" name="sede" required>
            <option value="">-- Seleccione --</option>
            <?php foreach ($formData['sedes'] as $sede): ?>
              <option value="<?php echo $sede['id']; ?>"><?php echo htmlspecialchars($sede['nombre']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="pnf">Programa de Formación (PNF)</label>
          <select id="pnf" name="pnf" required>
            <option value="">-- Seleccione --</option>
            <?php foreach ($formData['pnfs'] as $pnf): ?>
              <option value="<?php echo $pnf['id']; ?>"><?php echo htmlspecialchars($pnf['descripcion']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="unidad_curricular">Unidad Curricular (Materia)</label>
          <select id="unidad_curricular" name="unidad_curricular" required>
            <option value="">-- Seleccione --</option>
            <?php foreach ($formData['unidades_curriculares'] as $uc): ?>
                <option value="<?php echo $uc['id']; ?>"><?php echo htmlspecialchars($uc['nombre']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="docente">Docente</label>
          <?php if (isset($_SESSION['docente_id'])): ?>
            <?php // Mostrar el nombre del docente en sesión y usar campo oculto (mejor presentación) ?>
            <?php
              $selectedDocId = (int)$_SESSION['docente_id'];
              $docName = '';
              foreach ($formData['docentes'] as $docente) {
                  if ((int)$docente['id'] === $selectedDocId) {
                      $docName = htmlspecialchars($docente['apellido'] . ', ' . $docente['nombre']);
                      break;
                  }
              }
            ?>
            <div class="prof-name"><?php echo $docName ?: 'Miembro docente'; ?></div>
            <input type="hidden" name="docente" value="<?php echo $selectedDocId; ?>">
          <?php else: ?>
            <select id="docente" name="docente" required>
              <option value="">-- Seleccione --</option>
                <?php foreach ($formData['docentes'] as $docente): ?>
                  <option value="<?php echo $docente['id']; ?>"><?php echo htmlspecialchars($docente['apellido'] . ', ' . $docente['nombre']); ?></option>
                <?php endforeach; ?>
            </select>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label for="aula">Aula</label>
          <select id="aula" name="aula" required>
            <option value="">-- Seleccione --</option>
              <?php foreach ($formData['aulas'] as $aula): ?>
                <option value="<?php echo $aula['id']; ?>"><?php echo htmlspecialchars($aula['nombre']); ?></option>
              <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="dia">Día de la Semana</label>
          <select id="dia" name="dia" required>
            <option value="">-- Seleccione --</option>
            <option value="LUNES">Lunes</option>
            <option value="MARTES">Martes</option>
            <option value="MIERCOLES">Miércoles</option>
            <option value="JUEVES">Jueves</option>
            <option value="VIERNES">Viernes</option>
            <option value="SABADO">Sábado</option>
          </select>
        </div>

        <div class="form-group">
          <label for="hora">Bloque Horario</label>
          <select id="hora" name="hora" required>
            <option value="">-- Seleccione --</option>
            <?php foreach ($formData['horas'] as $hora): ?>
              <option value="<?php echo $hora['id']; ?>"><?php echo htmlspecialchars($hora['hora_academica']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        
        <div class="form-group">
          <label for="semana">Tipo de Semana</label>
          <select id="semana" name="semana">
            <option value="T">Todas las semanas</option>
            <?php foreach ($formData['semanas'] as $semana): ?>
              <option value="<?php echo $semana['id']; ?>"><?php echo htmlspecialchars($semana['descripcion']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="cantidad_estimada">Estudiantes Estimados</label>
          <input type="number" id="cantidad_estimada" name="cantidad_estimada" min="1" max="100" value="10">
        </div>

      </div>

      <div class="form-actions">
        <?php if (isset($_SESSION['rol']) && stripos($_SESSION['rol'], 'profesor') !== false): ?>
          <button type="submit" class="btn btn-primary">Mandar Planificación</button>
        <?php else: ?>
          <button type="submit" class="btn btn-primary">Crear Planificación</button>
        <?php endif; ?>
      </div>

    </form>
  </main>
  
</body>
</html>
