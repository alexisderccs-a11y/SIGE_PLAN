<?php

require_once __DIR__ . '/session_manager.php';

start_secure_session();

// La ruta a la página de login. Se construye de forma más robusta.
// Esto asume que la raíz del proyecto es /yoyo/ en el servidor web.
$login_page = '/yoyo/vista/login.php';

// Si la sesión no está autenticada, se redirige de forma inmediata y absoluta.
if (!isset($_SESSION['authenticated']) || $_SESSION['authenticated'] !== true) {
    
    // Se añade un mensaje de error para que el usuario sepa por qué fue redirigido.
    $_SESSION['login_error'] = 'Acceso denegado. Por favor, inicie sesión.';
    
    // Redirección usando una ruta absoluta para evitar cualquier tipo de error relativo.
    header('Location: ' . $login_page);
    exit;
}

?>
