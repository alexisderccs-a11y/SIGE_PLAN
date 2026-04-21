<?php
require_once __DIR__ . '/error_handler.php';

/**
 * Obtiene una conexión PDO a una base de datos SQLite autogestionada.
 * Crea la base de datos desde un archivo de respaldo si no existe.
 *
 * @return PDO La instancia de la conexión PDO.
 */
function getPdoConnection() {
    // Usamos una variable estática para mantener la conexión y no reabrirla en cada llamada.
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    // Definición de las rutas clave.
    $project_root = __DIR__ . '/../';
    $db_path = $project_root . 'data/planificacion_academica.sqlite';
    $backup_sql_path = $project_root . 'backup_incripcion_2025_proyV2_db.sql';

    // Asegurarse de que el directorio de datos exista.
    $db_dir = dirname($db_path);
    if (!is_dir($db_dir)) {
        if (!mkdir($db_dir, 0755, true)) {
            handleError("Error del sistema", "No se pudo crear el directorio de datos en: {$db_dir}");
        }
    }

    try {
        // Comprobar si la base de datos necesita ser creada desde el backup.
        $needs_initialization = !file_exists($db_path) || filesize($db_path) === 0;

        // Crear la conexión PDO a SQLite.
        $pdo = new PDO("sqlite:" . $db_path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);

        // Si la BD es nueva, cargarla desde el archivo SQL.
        if ($needs_initialization) {
            if (!file_exists($backup_sql_path) || !is_readable($backup_sql_path)) {
                handleError("Error de configuración", "No se encontró el archivo de respaldo SQL necesario: {$backup_sql_path}");
            }
            $sql_content = file_get_contents($backup_sql_path);
            $pdo->exec($sql_content);
        }

    } catch (PDOException $e) {
        // Si algo falla, usar nuestro manejador de errores profesional.
        handleError("Error de Base de Datos", "No se pudo inicializar o conectar a la base de datos local: " . $e->getMessage());
    }

    return $pdo;
}
