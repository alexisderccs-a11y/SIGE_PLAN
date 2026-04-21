<?php
require_once __DIR__ . '/session_manager.php';
start_secure_session();

// Destruye toda la información de la sesión.
$_SESSION = [];

// Si se está usando una cookie de sesión, bórrala.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finalmente, destruye la sesión.
session_destroy();

// Redirige a la página de login.
header('Location: ../vista/login.php');
exit;
?>
