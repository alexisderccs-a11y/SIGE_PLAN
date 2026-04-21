<?php
require_once __DIR__ . '/db_pdo.php';

/**
 * Obtiene todos los datos maestros necesarios para rellenar los formularios de creación y edición.
 */
function getAllDataForForms() {
    $pdo = getPdoConnection();
    $data = [];

    try {
        $data['periodos'] = $pdo->query("SELECT id FROM periodo_academico ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
        $data['sedes'] = $pdo->query("SELECT id, nombre FROM sedes ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
        $data['pnfs'] = $pdo->query("SELECT id, descripcion FROM pnf ORDER BY descripcion")->fetchAll(PDO::FETCH_ASSOC);
        $data['unidades_curriculares'] = $pdo->query("SELECT id, nombre, pnf_id FROM unidad_curricular ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
        // Ensure the test professor 'Maria Rodriguez' exists so she appears in dropdowns
        try {
            $stmtCheck = $pdo->prepare("SELECT id FROM docente WHERE nombre = :nombre AND apellido = :apellido LIMIT 1");
            $stmtCheck->execute([':nombre' => 'Maria', ':apellido' => 'Rodriguez']);
            $exists = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            if (!$exists) {
                $stmtIns = $pdo->prepare("INSERT INTO docente (nombre, apellido) VALUES (:nombre, :apellido)");
                $stmtIns->execute([':nombre' => 'Maria', ':apellido' => 'Rodriguez']);
            }
        } catch (PDOException $e) {
            // ignore; we'll still try to fetch docentes below
        }

        $data['docentes'] = $pdo->query("SELECT id, nombre, apellido FROM docente ORDER BY apellido, nombre")->fetchAll(PDO::FETCH_ASSOC);
        $data['aulas'] = $pdo->query("SELECT id, nombre, sede_id FROM aulas ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
        $data['horas'] = $pdo->query("SELECT id, hora_academica FROM horario_academico ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
        $data['semanas'] = $pdo->query("SELECT id, descripcion FROM semana_clase")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error al obtener datos para formularios: " . $e->getMessage());
        return [
            'periodos' => [], 'sedes' => [], 'pnfs' => [], 'unidades_curriculares' => [],
            'docentes' => [], 'aulas' => [], 'horas' => [], 'semanas' => []
        ];
    }
    return $data;
}

/**
 * Ensure a docente exists, return its id.
 */
function ensureDocenteExists($nombre, $apellido) {
    $pdo = getPdoConnection();
    try {
        $stmt = $pdo->prepare("SELECT id FROM docente WHERE nombre = :nombre AND apellido = :apellido LIMIT 1");
        $stmt->execute([':nombre' => $nombre, ':apellido' => $apellido]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) return (int)$row['id'];

        $ins = $pdo->prepare("INSERT INTO docente (nombre, apellido) VALUES (:nombre, :apellido)");
        $ins->execute([':nombre' => $nombre, ':apellido' => $apellido]);
        return (int)$pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log("Error ensuring docente exists: " . $e->getMessage());
        return null;
    }
}

/**
 * Obtiene una lista detallada de todas las planificaciones para un periodo específico, con filtros opcionales.
 */
function getPlanificacionesDetalladas($periodo, $estado = null, $docente_id = null) {
    $pdo = getPdoConnection();
    $sql = "
        SELECT 
            p.id as planificacion_id, p.aprobado,
            uc.nombre as materia, pnf.descripcion as pnf_desc,
            d.nombre as docente_nombre, d.apellido as docente_apellido,
            hp.dia, ha.hora_academica as bloque_horario,
            a.nombre as aula, s.nombre as sede
        FROM planificaciones p
        JOIN unidad_curricular uc ON p.uc_id = uc.id
        JOIN pnf ON p.pnf_id = pnf.id
        JOIN docente d ON p.docente_id = d.id
        JOIN sedes s ON p.sede_id = s.id
        LEFT JOIN horarios_planificados hp ON p.id = hp.planificacion_id
        LEFT JOIN horario_academico ha ON hp.hora_id = ha.id
        LEFT JOIN aulas a ON hp.aula_id = a.id
        WHERE p.periodo_id = :periodo
    ";
    if ($docente_id !== null) {
        $sql .= " AND p.docente_id = :docente_id";
    }
    if ($estado !== null) {
        $sql .= " AND p.aprobado = :estado";
    }
    $sql .= " ORDER BY p.fecha_creacion DESC";
    try {
        $stmt = $pdo->prepare($sql);
        $params = [':periodo' => $periodo];
        if ($docente_id !== null) {
            $params[':docente_id'] = $docente_id;
        }
        if ($estado !== null) {
            $params[':estado'] = $estado;
        }
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error al obtener planificaciones detalladas: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtiene los conteos de planificaciones por estado para el dashboard.
 */
function getPlanificacionesCounts($periodo) {
    $pdo = getPdoConnection();
    $counts = [
        'total' => 0,
        'pendientes' => 0,
        'aprobadas' => 0,
        'rechazadas' => 0
    ];
    $sql = "SELECT aprobado, COUNT(*) as count FROM planificaciones WHERE periodo_id = :periodo GROUP BY aprobado";
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':periodo' => $periodo]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $total = 0;
        foreach ($results as $row) {
            $total += $row['count'];
            switch ($row['aprobado']) {
                case 0: $counts['pendientes'] = $row['count']; break;
                case 1: $counts['aprobadas'] = $row['count']; break;
                case 2: $counts['rechazadas'] = $row['count']; break;
            }
        }
        $counts['total'] = $total;
        
    } catch (PDOException $e) {
        error_log("Error al obtener conteo de planificaciones: " . $e->getMessage());
    }
    return $counts;
}

/**
 * Obtiene estadísticas de planificaciones agrupadas por PNF para un período.
 */
function getStatsByPnf($periodo) {
    $pdo = getPdoConnection();
    $sql = "
        SELECT 
            pnf.descripcion as pnf,
            COUNT(p.id) as total
        FROM planificaciones p
        JOIN pnf ON p.pnf_id = pnf.id
        WHERE p.periodo_id = :periodo
        GROUP BY pnf.descripcion
        ORDER BY total DESC
    ";
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':periodo' => $periodo]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error al obtener estadísticas por PNF: " . $e->getMessage());
        return [];
    }
}

?>
