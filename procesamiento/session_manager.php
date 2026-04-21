<?php

function start_secure_session() {
    if (session_status() === PHP_SESSION_NONE) {
        
        // ¡CORREGIDO! Se cambia el nombre de la sesión a uno compatible con HTTP (localhost).
        // El prefijo '__Host-' REQUERÍA HTTPS y estaba causando que el navegador
        // rechazara la cookie de sesión en un entorno de desarrollo local.
        session_name('PlanifSID'); // Nombre de sesión simple y único.

        $cookieParams = [
            'lifetime' => 0,       // La sesión dura hasta que el navegador se cierre
            'path'     => '/',      // Disponible en todo el sitio
            'domain'   => null,     // No restringir a un subdominio específico
            'secure'   => false,    // ¡CORREGIDO! Se establece a false para que funcione en localhost (HTTP)
            'httponly' => true,     // No accesible por JavaScript (buena práctica)
            'samesite' => 'Lax'     // Mitiga ataques CSRF (buena práctica)
        ];

        session_set_cookie_params($cookieParams);
        session_start();
    }
}

function regenerate_session() {
    // Regenera el ID de sesión para prevenir ataques de fijación de sesión.
    // Es crucial después de un cambio de privilegio como el login.
    session_regenerate_id(true);
}
