<?php
// procesamiento/error_handler.php

/**
 * Manejador de errores centralizado.
 *
 * Registra un mensaje de error detallado para el desarrollador y muestra
 * un mensaje genérico al usuario antes de terminar la ejecución.
 *
 * @param string \$userMessage Mensaje para mostrar al usuario.
 * @param string \$logMessage Mensaje detallado para registrar en el log de errores.
 */
function handleError($userMessage, $logMessage) {
    // Registrar el error detallado para depuración
    error_log($logMessage);

    // Limpiar cualquier salida que ya se haya generado
    if (ob_get_level() > 0) {
        ob_end_clean();
    }

    // Configurar la respuesta HTTP
    http_response_code(500); // Internal Server Error

    // Mostrar una página de error simple y amigable
    echo <<<HTML
<!doctype html>
<html lang=\"es\">
<head>
  <meta charset=\"utf-8\">
  <title>Error del Sistema</title>
  <style>
    body { font-family: sans-serif; background-color: #f2f2f2; color: #333; text-align: center; padding-top: 50px; }
    .wrap { max-width: 600px; margin: auto; background: #fff; padding: 20px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
    h1 { color: #d9534f; }
    p { line-height: 1.6; }
    a { color: #0275d8; text-decoration: none; }
    .error-details { font-family: monospace; text-align: left; background: #eee; padding: 10px; border-radius: 3px; font-size: 12px; margin-top: 20px; }
  </style>
</head>
<body>
  <div class=\"wrap\">\n    <h1>Error del Sistema</h1>
    <p>Lo sentimos, ha ocurrido un problema inesperado.</p>
    <p>Estamos trabajando para solucionarlo. Por favor, <a href=\"/vista/login.php\">vuelva a intentarlo</a> más tarde.</p>
  </div>
</body>
</html>
HTML;

    exit;
}
