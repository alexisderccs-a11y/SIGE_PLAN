<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/db_pdo.php';

// 1. Validar que la solicitud sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vista/crear_planificacion.php');
    exit;
}

start_secure_session();

// 2. Recoger y sanear los datos del formulario
$periodo_id = trim($_POST['periodo'] ?? '');
$sede_id = filter_input(INPUT_POST, 'sede', FILTER_VALIDATE_INT);
$pnf_id = trim($_POST['pnf'] ?? '');
$uc_id = trim($_POST['unidad_curricular'] ?? '');
$docente_id = filter_input(INPUT_POST, 'docente', FILTER_VALIDATE_INT);
$aula_id = filter_input(INPUT_POST, 'aula', FILTER_VALIDATE_INT);
$dia = trim($_POST['dia'] ?? '');
$hora_id = filter_input(INPUT_POST, 'hora', FILTER_VALIDATE_INT);
$semana_id = trim($_POST['semana'] ?? 'T');
$estudiantes = filter_input(INPUT_POST, 'cantidad_estimada', FILTER_VALIDATE_INT);

// 3. Validar que los datos esenciales no estén vacíos
// If the user is a professor, ensure we use the docente_id from session (prevent tampering)
$user_role = isset($_SESSION['rol']) ? strtolower($_SESSION['rol']) : '';
if ((strpos($user_role, 'profesor') !== false) && !empty($_SESSION['docente_id'])) {
    $docente_id = (int)$_SESSION['docente_id'];
}

if (empty($periodo_id) || !$sede_id || empty($pnf_id) || empty($uc_id) || !$docente_id || !$aula_id || empty($dia) || !$hora_id) {
    $_SESSION['form_error'] = "Error: Todos los campos marcados son obligatorios. Por favor, revise el formulario.";
    header('Location: ../vista/crear_planificacion.php');
    exit;
}

// 4. Iniciar transacción para garantizar la integridad de los datos
$pdo = getPdoConnection();
try {
    $pdo->beginTransaction();

    // 5. Insertar en la tabla principal `planificaciones`
    // El estado por defecto es 0 (Pendiente)
    $stmt_plan = $pdo->prepare(
        "INSERT INTO planificaciones (periodo_id, uc_id, docente_id, pnf_id, sede_id, semana_id, cant_estudiantes, aprobado) " . 
        "VALUES (:periodo, :uc, :docente, :pnf, :sede, :semana, :estudiantes, 0)"
    );
    $stmt_plan->execute([
        ':periodo' => $periodo_id,
        ':uc' => $uc_id,
        ':docente' => $docente_id,
        ':pnf' => $pnf_id,
        ':sede' => $sede_id,
        ':semana' => $semana_id,
        ':estudiantes' => $estudiantes
    ]);

    // Obtener el ID de la planificación recién creada
    $planificacion_id = $pdo->lastInsertId();

    // 6. Insertar en la tabla de horarios `horarios_planificados`
    $stmt_horario = $pdo->prepare(
        "INSERT INTO horarios_planificados (planificacion_id, dia, hora_id, aula_id) VALUES (:plan_id, :dia, :hora, :aula)"
    );
    $stmt_horario->execute([
        ':plan_id' => $planificacion_id,
        ':dia' => $dia,
        ':hora' => $hora_id,
        ':aula' => $aula_id
    ]);
    
    // 7. Si todo fue bien, confirmar la transacción
    $pdo->commit();

    // If profesor, use a tailored message
    if ((strpos($user_role, 'profesor') !== false)) {
        $_SESSION['form_success'] = "Listo — su planificación académica fue enviada y está pendiente de revisión.";
    } else {
        $_SESSION['form_success'] = "¡Planificación creada con éxito! Ahora está pendiente de aprobación.";
    }
    header('Location: ../vista/planificaciones.php'); // Redirigir a la lista para ver el resultado
    exit;

} catch (PDOException $e) {
    // 8. Si algo falla, revertir la transacción y mostrar un error
    $pdo->rollBack();
    error_log("Error al crear planificación: " . $e->getMessage());
    $_SESSION['form_error'] = "Error interno al guardar los datos. Por favor, inténtelo de nuevo.";
    header('Location: ../vista/crear_planificacion.php');
    exit;
}
?>
