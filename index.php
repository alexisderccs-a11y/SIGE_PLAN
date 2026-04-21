<?php
// Incluir y arrancar la sesión de forma segura para poder destruirla.
require_once __DIR__ . '/procesamiento/session_manager.php';
start_secure_session();

// Destruir la sesión actual, sea cual sea. Esto fuerza a que se pida el login de nuevo.
session_destroy();

// Redireccionar incondicionalmente a la página de login.
header('Location: vista/login.php');
exit;
?>
