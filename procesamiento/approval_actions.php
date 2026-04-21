<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/db_pdo.php';

start_secure_session();

// Solo administradores pueden ejecutar estas acciones
if (!isset($_SESSION['rol']) || strtolower($_SESSION['rol']) !== 'admin') {
    $_SESSION['error_message'] = "No tienes permiso para realizar esta acción.";
    header('Location: ../vista/planificaciones.php');
    exit;
}

$planificacion_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$new_status = filter_input(INPUT_GET, 'status', FILTER_VALIDATE_INT);

if (!$planificacion_id || !in_array($new_status, [1, 2])) { // 1 para Aprobar, 2 para Rechazar
    $_SESSION['error_message'] = "Datos inválidos para la operación.";
    header('Location: ../vista/planificaciones.php');
    exit;
}

$pdo = getPdoConnection();
try {
    $stmt = $pdo->prepare("UPDATE planificaciones SET aprobado = :status WHERE id = :id");
    $stmt->execute([
        ':status' => $new_status,
        ':id' => $planificacion_id
    ]);

    if ($stmt->rowCount() > 0) {
        $action = ($new_status == 1) ? 'aprobada' : 'rechazada';
        $_SESSION['success_message'] = "La planificación ha sido {$action} correctamente.";
    } else {
        $_SESSION['error_message'] = "No se pudo actualizar la planificación o ya estaba en ese estado.";
    }

} catch (PDOException $e) {
    error_log("Error en approval_actions: " . $e->getMessage());
    $_SESSION['error_message'] = "Error de base de datos al intentar actualizar el estado.";
}

header('Location: ../vista/planificaciones.php');
exit;
?>
