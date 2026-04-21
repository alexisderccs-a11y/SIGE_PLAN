<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/db_pdo.php';

start_secure_session();

$planificacion_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$planificacion_id) {
    $_SESSION['error_message'] = "ID de planificación no válido.";
    header('Location: ../vista/planificaciones.php');
    exit;
}

$pdo = getPdoConnection();
try {
    // La transacción asegura que ambas eliminaciones (horario y planificación) ocurran o ninguna lo haga.
    $pdo->beginTransaction();

    // Primero, eliminamos los horarios asociados en `horarios_planificados`
    // La FK con ON DELETE CASCADE debería manejar esto, pero por si acaso lo hacemos explícito.
    $stmt_horarios = $pdo->prepare("DELETE FROM horarios_planificados WHERE planificacion_id = :id");
    $stmt_horarios->execute([':id' => $planificacion_id]);

    // Luego, eliminamos la planificación principal
    $stmt_plan = $pdo->prepare("DELETE FROM planificaciones WHERE id = :id");
    $stmt_plan->execute([':id' => $planificacion_id]);

    if ($stmt_plan->rowCount() > 0) {
        $_SESSION['success_message'] = "Planificación eliminada con éxito.";
    } else {
        $_SESSION['error_message'] = "No se encontró la planificación para eliminar, o ya fue borrada.";
    }

    $pdo->commit();

} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Error al eliminar planificación: " . $e->getMessage());
    $_SESSION['error_message'] = "Error de base de datos al intentar eliminar la planificación.";
}

header('Location: ../vista/planificaciones.php');
exit;
?>
