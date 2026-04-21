<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/db_pdo.php';

$action = $_POST['action'] ?? $_GET['action'] ?? null;
$planificacion_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
 $user_role = isset($_SESSION['rol']) ? strtolower($_SESSION['rol']) : 'planificador';

// Considerar también username si contiene "admin"
$is_admin = (strpos($user_role, 'admin') !== false) || ($user_role === 'administrador') || (isset($_SESSION['username']) && stripos($_SESSION['username'], 'admin') !== false);

if (!$action || !$planificacion_id) {
    $_SESSION['error_message'] = "Acción o ID de planificación no válido.";
    header('Location: ../vista/planificaciones.php');
    exit;
}

// Solo usuarios administradores pueden ejecutar acciones de cambio de estado.
if (!$is_admin) {
    $_SESSION['error_message'] = "No tiene permisos para realizar esta acción.";
    header('Location: ../vista/planificaciones.php');
    exit;
}

$pdo = getPdoConnection();

switch ($action) {
    case 'approve':
    case 'reject':
        $new_status = ($action === 'approve') ? 1 : 2; // 1 para Aprobado, 2 para Rechazado
        $sql = "UPDATE planificaciones SET aprobado = :status WHERE id = :id";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':status' => $new_status, ':id' => $planificacion_id]);
            $_SESSION['success_message'] = "La planificación ha sido actualizada correctamente.";
        } catch (PDOException $e) {
            error_log("Error al cambiar estado de planificación: " . $e->getMessage());
            $_SESSION['error_message'] = "Error al actualizar la planificación.";
        }
        break;

    case 'delete':
        try {
            $pdo->beginTransaction();
            
            // Primero, borrar de la tabla hija `horarios_planificados`
            $stmt1 = $pdo->prepare("DELETE FROM horarios_planificados WHERE planificacion_id = :id");
            $stmt1->execute([':id' => $planificacion_id]);
            
            // Luego, borrar de la tabla principal `planificaciones`
            $stmt2 = $pdo->prepare("DELETE FROM planificaciones WHERE id = :id");
            $stmt2->execute([':id' => $planificacion_id]);
            
            $pdo->commit();
            $_SESSION['success_message'] = "La planificación ha sido eliminada permanentemente.";
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Error al eliminar planificación: " . $e->getMessage());
            $_SESSION['error_message'] = "Error al eliminar la planificación.";
        }
        break;

    default:
        $_SESSION['error_message'] = "Acción desconocida.";
        break;
}

header('Location: ../vista/planificaciones.php');
exit;
?>
