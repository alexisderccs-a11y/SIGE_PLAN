<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/db_pdo.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vista/planificaciones.php');
    exit;
}

start_secure_session();

// Recoger y validar todos los datos del formulario
$planificacion_id = filter_input(INPUT_POST, 'planificacion_id', FILTER_VALIDATE_INT);
$sede_id = filter_input(INPUT_POST, 'sede', FILTER_VALIDATE_INT);
$pnf_id = trim($_POST['pnf'] ?? '');
$uc_id = trim($_POST['unidad_curricular'] ?? '');
$docente_id = filter_input(INPUT_POST, 'docente', FILTER_VALIDATE_INT);
$aula_id = filter_input(INPUT_POST, 'aula', FILTER_VALIDATE_INT);
$dia = trim($_POST['dia'] ?? '');
$hora_id = filter_input(INPUT_POST, 'hora', FILTER_VALIDATE_INT);
$semana_id = trim($_POST['semana'] ?? 'T');
$estudiantes = filter_input(INPUT_POST, 'cantidad_estimada', FILTER_VALIDATE_INT);

// Validar que los datos esenciales no estén vacíos
if (!$planificacion_id || !$sede_id || empty($pnf_id) || empty($uc_id) || !$docente_id || !$aula_id || empty($dia) || !$hora_id) {
    $_SESSION['form_error'] = "Error: Todos los campos son obligatorios al editar. Por favor, revise el formulario.";
    header('Location: ../vista/editar_planificacion.php?id=' . $planificacion_id);
    exit;
}

$pdo = getPdoConnection();
try {
    $pdo->beginTransaction();

    // Actualizar la tabla principal `planificaciones`
    // El estado de aprobación se resetea a 'Pendiente' (0) al editar, para requerir nueva aprobación.
    $stmt_plan = $pdo->prepare(
        "UPDATE planificaciones SET " . 
        "uc_id = :uc, docente_id = :docente, pnf_id = :pnf, sede_id = :sede, " . 
        "semana_id = :semana, cant_estudiantes = :estudiantes, aprobado = 0 " . 
        "WHERE id = :id"
    );
    $stmt_plan->execute([
        ':uc' => $uc_id,
        ':docente' => $docente_id,
        ':pnf' => $pnf_id,
        ':sede' => $sede_id,
        ':semana' => $semana_id,
        ':estudiantes' => $estudiantes,
        ':id' => $planificacion_id
    ]);

    // Actualizar la tabla de horarios `horarios_planificados`
    $stmt_horario = $pdo->prepare(
        "UPDATE horarios_planificados SET dia = :dia, hora_id = :hora, aula_id = :aula " . 
        "WHERE planificacion_id = :plan_id"
    );
    $stmt_horario->execute([
        ':dia' => $dia,
        ':hora' => $hora_id,
        ':aula' => $aula_id,
        ':plan_id' => $planificacion_id
    ]);
    
    $pdo->commit();

    $_SESSION['success_message'] = "¡Planificación actualizada con éxito! Ha sido marcada como pendiente para su revisión.";
    header('Location: ../vista/planificaciones.php');
    exit;

} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Error al editar planificación: " . $e->getMessage());
    $_SESSION['form_error'] = "Error interno al guardar los cambios. Por favor, inténtelo de nuevo.";
    header('Location: ../vista/editar_planificacion.php?id=' . $planificacion_id);
    exit;
}
?>
