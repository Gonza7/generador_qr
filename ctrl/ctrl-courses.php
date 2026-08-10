<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['level'] < 2) {
    echo json_encode(['error' => true, 'msg' => 'Sin autorización.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET') {

    if ($action === 'list') {
        $page   = max(0, intval($_GET['page'] ?? 0));
        $limit  = min(100, max(1, intval($_GET['limit'] ?? 10)));
        $offset = $page * $limit;
        $search = trim($_GET['s'] ?? '');
        $type   = trim($_GET['type'] ?? '');

        $where = "enabled = 1";
        if ($search) {
            $s     = mysqli_real_escape_string($conn, $search);
            $where .= " AND description LIKE '%$s%'";
        }
        if ($type === 'carrera' || $type === 'curso') {
            $where .= " AND type = '$type'";
        }

        $total = mysqli_fetch_row(mysqli_query($conn,
            "SELECT COUNT(*) FROM courses WHERE $where"
        ))[0];

        $sql = "SELECT id, description, type, duration, notes,
                       enrollment_start, enrollment_end,
                       class_start, class_end, enrollment_limit
                FROM courses
                WHERE $where
                ORDER BY type, description
                LIMIT $offset, $limit";

        $res     = mysqli_query($conn, $sql);
        $courses = [];
        while ($row = mysqli_fetch_assoc($res)) $courses[] = $row;

        echo json_encode(['error' => false, 'total' => $total, 'courses' => $courses]);
        exit;
    }

    if ($action === 'single') {
        $id  = intval($_GET['id']);
        $row = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT id, description, type, duration, notes,
                    enrollment_start, enrollment_end,
                    class_start, class_end, enrollment_limit
             FROM courses WHERE id = $id AND enabled = 1"
        ));
        if ($row) {
            echo json_encode(['error' => false, 'course' => $row]);
        } else {
            echo json_encode(['error' => true, 'msg' => 'Curso no encontrado.']);
        }
        exit;
    }

    if ($action === 'select') {
        $type  = trim($_GET['type'] ?? '');
        $where = "enabled = 1";
        if ($type === 'carrera' || $type === 'curso') {
            $where .= " AND type = '$type'";
        }
        $res     = mysqli_query($conn,
            "SELECT id, description, type,
                    enrollment_start, enrollment_end, enrollment_limit
             FROM courses WHERE $where ORDER BY type, description"
        );
        $courses = [];
        while ($row = mysqli_fetch_assoc($res)) $courses[] = $row;
        echo json_encode(['error' => false, 'courses' => $courses]);
        exit;
    }

    // Cursos abiertos para preinscripción (uso público)
    if ($action === 'open') {
        $today = date('Y-m-d');
        $sql   = "SELECT id, description, type, duration, notes,
                         enrollment_start, enrollment_end,
                         class_start, class_end, enrollment_limit
                  FROM courses
                  WHERE enabled = 1
                    AND enrollment_start <= '$today'
                    AND enrollment_end   >= '$today'
                  ORDER BY enrollment_end ASC";
        $res     = mysqli_query($conn, $sql);
        $courses = [];
        while ($row = mysqli_fetch_assoc($res)) {
            // Contar inscriptos actuales
            $count = mysqli_fetch_row(mysqli_query($conn,
                "SELECT COUNT(*) FROM enrollments
                 WHERE course_id = {$row['id']} AND role_id = 1 AND enabled = 1"
            ))[0];
            $row['enrolled_count'] = intval($count);
            $row['is_full'] = $row['enrollment_limit']
                ? $count >= $row['enrollment_limit']
                : false;
            $courses[] = $row;
        }
        echo json_encode(['error' => false, 'courses' => $courses]);
        exit;
    }
}

if (($method === 'POST' && $action === 'create') || $method === 'PUT') {
    if ($_SESSION['level'] < 3) {
        echo json_encode(['error' => true, 'msg' => 'Sin autorización.']);
        exit;
    }
}

if ($method === 'POST' && $action === 'create') {
    $body = json_decode(file_get_contents('php://input'), true);

    $description      = mysqli_real_escape_string($conn, trim($body['description']      ?? ''));
    $type             = trim($body['type'] ?? '');
    $duration         = mysqli_real_escape_string($conn, trim($body['duration']         ?? ''));
    $notes            = mysqli_real_escape_string($conn, trim($body['notes']            ?? ''));
    $enrollment_start = mysqli_real_escape_string($conn, trim($body['enrollment_start'] ?? ''));
    $enrollment_end   = mysqli_real_escape_string($conn, trim($body['enrollment_end']   ?? ''));
    $class_start      = mysqli_real_escape_string($conn, trim($body['class_start']      ?? ''));
    $class_end        = mysqli_real_escape_string($conn, trim($body['class_end']        ?? ''));
    $enrollment_limit = intval($body['enrollment_limit'] ?? 0);

    if (!$description) {
        echo json_encode(['error' => true, 'msg' => 'El nombre es obligatorio.']);
        exit;
    }
    if ($type !== 'carrera' && $type !== 'curso') {
        echo json_encode(['error' => true, 'msg' => 'El tipo es obligatorio.']);
        exit;
    }

    $dup = mysqli_fetch_row(mysqli_query($conn,
        "SELECT COUNT(*) FROM courses WHERE description = '$description' AND enabled = 1"
    ))[0];
    if ($dup > 0) {
        echo json_encode(['error' => true, 'msg' => 'Ya existe un curso con ese nombre.']);
        exit;
    }

    $sql = "INSERT INTO courses
                (description, type, duration, notes,
                 enrollment_start, enrollment_end,
                 class_start, class_end, enrollment_limit)
            VALUES (
                '$description', '$type',
                " . ($duration         ? "'$duration'"         : 'NULL') . ",
                " . ($notes            ? "'$notes'"            : 'NULL') . ",
                " . ($enrollment_start ? "'$enrollment_start'" : 'NULL') . ",
                " . ($enrollment_end   ? "'$enrollment_end'"   : 'NULL') . ",
                " . ($class_start      ? "'$class_start'"      : 'NULL') . ",
                " . ($class_end        ? "'$class_end'"        : 'NULL') . ",
                " . ($enrollment_limit ? $enrollment_limit      : 'NULL') . "
            )";

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['error' => false, 'msg' => 'Curso registrado correctamente.', 'id' => mysqli_insert_id($conn)]);
    } else {
        echo json_encode(['error' => true, 'msg' => 'Error al registrar el curso.']);
    }
    exit;
}

if ($method === 'PUT') {
    $body = json_decode(file_get_contents('php://input'), true);
    $id   = intval($body['id'] ?? 0);

    if ($action === 'update') {
        $description      = mysqli_real_escape_string($conn, trim($body['description']      ?? ''));
        $type             = trim($body['type'] ?? '');
        $duration         = mysqli_real_escape_string($conn, trim($body['duration']         ?? ''));
        $notes            = mysqli_real_escape_string($conn, trim($body['notes']            ?? ''));
        $enrollment_start = mysqli_real_escape_string($conn, trim($body['enrollment_start'] ?? ''));
        $enrollment_end   = mysqli_real_escape_string($conn, trim($body['enrollment_end']   ?? ''));
        $class_start      = mysqli_real_escape_string($conn, trim($body['class_start']      ?? ''));
        $class_end        = mysqli_real_escape_string($conn, trim($body['class_end']        ?? ''));
        $enrollment_limit = intval($body['enrollment_limit'] ?? 0);

        if (!$description) {
            echo json_encode(['error' => true, 'msg' => 'El nombre es obligatorio.']);
            exit;
        }
        if ($type !== 'carrera' && $type !== 'curso') {
            echo json_encode(['error' => true, 'msg' => 'El tipo es obligatorio.']);
            exit;
        }

        $dup = mysqli_fetch_row(mysqli_query($conn,
            "SELECT COUNT(*) FROM courses WHERE description = '$description' AND enabled = 1 AND id != $id"
        ))[0];
        if ($dup > 0) {
            echo json_encode(['error' => true, 'msg' => 'Ya existe otro curso con ese nombre.']);
            exit;
        }

        $sql = "UPDATE courses SET
                    description      = '$description',
                    type             = '$type',
                    duration         = " . ($duration         ? "'$duration'"         : 'NULL') . ",
                    notes            = " . ($notes            ? "'$notes'"            : 'NULL') . ",
                    enrollment_start = " . ($enrollment_start ? "'$enrollment_start'" : 'NULL') . ",
                    enrollment_end   = " . ($enrollment_end   ? "'$enrollment_end'"   : 'NULL') . ",
                    class_start      = " . ($class_start      ? "'$class_start'"      : 'NULL') . ",
                    class_end        = " . ($class_end        ? "'$class_end'"        : 'NULL') . ",
                    enrollment_limit = " . ($enrollment_limit ? $enrollment_limit      : 'NULL') . "
                WHERE id = $id";

        if (mysqli_query($conn, $sql)) {
            echo json_encode(['error' => false, 'msg' => 'Curso actualizado correctamente.']);
        } else {
            echo json_encode(['error' => true, 'msg' => 'Error al actualizar el curso.']);
        }
        exit;
    }

    if ($action === 'delete') {
        $used = mysqli_fetch_row(mysqli_query($conn,
            "SELECT COUNT(*) FROM certifications WHERE course_id = $id AND enabled = 1"
        ))[0];
        if ($used > 0) {
            echo json_encode(['error' => true, 'msg' => 'No se puede eliminar: hay egresados con este curso asignado.']);
            exit;
        }

        $usedEnroll = mysqli_fetch_row(mysqli_query($conn,
            "SELECT COUNT(*) FROM enrollments WHERE course_id = $id AND enabled = 1"
        ))[0];
        if ($usedEnroll > 0) {
            echo json_encode(['error' => true, 'msg' => 'No se puede eliminar: hay inscriptos en este curso.']);
            exit;
        }

        if (mysqli_query($conn, "UPDATE courses SET enabled = 0 WHERE id = $id")) {
            echo json_encode(['error' => false, 'msg' => 'Curso eliminado correctamente.']);
        } else {
            echo json_encode(['error' => true, 'msg' => 'Error al eliminar el curso.']);
        }
        exit;
    }
}

echo json_encode(['error' => true, 'msg' => 'Acción no reconocida.']);