<?php
require_once __DIR__ . '/procesamiento/db_pdo.php';

function setupDatabase() {
    try {
        $pdo = getPdoConnection();
        
        // Comprobar si ya existe el usuario 'Admin' o 'admin'
        $stmt_check_user = $pdo->prepare("SELECT * FROM usuarios WHERE usuario = 'Admin' OR usuario = 'admin'");
        $stmt_check_user->execute();
        $existing_user = $stmt_check_user->fetch();

        $admin_username = 'Admin';
        $admin_password = '123456';
        $hashed_password = password_hash($admin_password, PASSWORD_ARGON2ID);

        if ($existing_user) {
            // Si el usuario existe, lo actualizamos
            $sql_update = "UPDATE usuarios SET usuario = :username, clave = :password WHERE id = :id";
            $stmt_update = $pdo->prepare($sql_update);
            $stmt_update->execute([
                ':username' => $admin_username,
                ':password' => $hashed_password,
                ':id' => $existing_user['id']
            ]);
            echo "<li>Usuario administrador existente actualizado a 'Admin' con la nueva contraseña.</li>";
        } else {
            // Si no existe, lo creamos (caso de primera instalación)
            $sql_insert = "INSERT INTO usuarios (usuario, clave, rol) VALUES (:username, :password, 'admin')";
            $stmt_insert = $pdo->prepare($sql_insert);
            $stmt_insert->execute([
                ':username' => $admin_username,
                ':password' => $hashed_password
            ]);
            echo "<li>Usuario administrador 'Admin' creado con éxito.</li>";
        }

        return "<p style='color:green;font-weight:bold;'>Proceso de actualización completado. Ahora puedes iniciar sesión con usuario 'Admin' y contraseña '123456'.</p>";

    } catch (PDOException $e) {
        return "<p style='color:red;font-weight:bold;'>Error durante la configuración: " . $e->getMessage() . "</p>";
    }
}

// Solo para visualización si se accede directamente
if (basename(__FILE__) == basename($_SERVER["SCRIPT_FILENAME"])) {
    echo "<h1>Actualizando Credenciales de Administrador...</h1><ul>";
    echo setupDatabase();
    echo "</ul>";
    echo "<p><a href='vista/login.php'>Ir a la página de inicio de sesión</a></p>";
}
?>
