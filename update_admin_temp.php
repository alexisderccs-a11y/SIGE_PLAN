<?php
require_once 'procesamiento/db_pdo.php';

$new_username = 'Admin';
$new_password = '123456';
$new_password_hash = password_hash($new_password, PASSWORD_ARGON2ID);
// Asumimos que el usuario a modificar es el que antes se llamaba 'admin'
$target_username = 'admin'; 

try {
    $pdo = getPdoConnection();

    // Primero, buscamos si el usuario es 'admin' o 'Admin' para ser más robustos
    $stmt_find = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = :target1 OR usuario = :target2");
    $stmt_find->execute([':target1' => $target_username, ':target2' => $new_username]);
    $user = $stmt_find->fetch();

    if ($user) {
        $user_id = $user['id'];
        $stmt_update = $pdo->prepare("UPDATE usuarios SET usuario = :new_username, clave = :new_password_hash WHERE id = :user_id");
        $stmt_update->execute([
            ':new_username' => $new_username,
            ':new_password_hash' => $new_password_hash,
            ':user_id' => $user_id
        ]);

        if ($stmt_update->rowCount() > 0) {
            echo "Credenciales del administrador actualizadas correctamente.";
        } else {
            echo "No se necesitaron cambios o hubo un error al actualizar.";
        }
    } else {
        echo "No se encontró al usuario administrador original ('admin' o 'Admin').";
    }

} catch (PDOException $e) {
    error_log("Error en script de actualización: " . $e->getMessage());
    echo "Error de base de datos al intentar actualizar.";
}
?>
