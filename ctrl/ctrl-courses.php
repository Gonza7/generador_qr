<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE)
    session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['level'] < 3) {
    echo json_encode(['error' => true, 'msg' => 'Sin autorización.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// ── GET ──────────────────────────────────────────────────────

if ($method === 'GET') {

    if ($action === 'list') {
        $page = max(0, intval($_GET['page'] ?? 0));
        $limit = min(100, max(1, intval($_GET['limit'] ?? 10)));
        $offset = $page * $limit;
        $search = trim($_GET['s'] ?? '');
        $type = trim($_GET['type'] ?? '');

        $where = "enabled = 1";
        if ($search) {
            $s = mysqli_real_escape_string($conn, $search);
            $where .= " AND description LIKE '%$s%'";
        }
        if ($type === 'carrera' || $type === 'curso') {
            $where .= " AND type = '$type'";
        }

        $total = mysqli_fetch_row(mysqli_query(
            $conn,
            "SELECT COUNT(*) FROM courses WHERE $where"
        ))[0];

        $sql = "SELECT id, description, type, duration, notes
                FROM courses
                WHERE $where
                ORDER BY type, description
                LIMIT $offset, $limit";

        $res = mysqli_query($conn, $sql);
        $courses = [];
        while ($row = mysqli_fetch_assoc($res))
            $courses[] = $row;

        echo json_encode(['error' => false, 'total' => $total, 'courses' => $courses]);
        exit;
    }

    if ($action === 'single') {
        $id = intval($_GET['id']);
        $row = mysqli_fetch_assoc(mysqli_query(
            $conn,
            "SELECT id, description, type, duration, notes
             FROM courses WHERE id = $id AND enabled = 1"
        ));
        if ($row) {
            echo json_encode(['error' => false, 'course' => $row]);
        } else {
            echo json_encode(['error' => true, 'msg' => 'Curso no encontrado.']);
        }
        exit;
    }

    // Listado simple para usar en selects (ej: al registrar egresado)
    if ($action === 'select') {
        $type = trim($_GET['type'] ?? '');
        $where = "enabled = 1";
        if ($type === 'carrera' || $type === 'curso') {
            $where .= " AND type = '$type'";
        }
        $res = mysqli_query($conn, "SELECT id, description, type FROM courses WHERE $where ORDER BY type, description");
        $courses = [];
        while ($row = mysqli_fetch_assoc($res))
            $courses[] = $row;
        echo json_encode(['error' => false, 'courses' => $courses]);
        exit;
    }
}

// ── POST: Crear curso ─────────────────────────────────────────

if ($method === 'POST' && $action === 'create') {
    $body = json_decode(file_get_contents('php://input'), true);

    $description = mysqli_real_escape_string($conn, trim($body['description'] ?? ''));
    $type = trim($body['type'] ?? '');
    $duration = mysqli_real_escape_string($conn, trim($body['duration'] ?? ''));
    $notes = mysqli_real_escape_string($conn, trim($body['notes'] ?? ''));

    if (!$description) {
        echo json_encode(['error' => true, 'msg' => 'El nombre es obligatorio.']);
        exit;
    }
    if ($type !== 'carrera' && $type !== 'curso') {
        echo json_encode(['error' => true, 'msg' => 'El tipo es obligatorio.']);
        exit;
    }

    $dup = mysqli_fetch_row(mysqli_query(
        $conn,
        "SELECT COUNT(*) FROM courses WHERE description = '$description' AND enabled = 1"
    ))[0];
    if ($dup > 0) {
        echo json_encode(['error' => true, 'msg' => 'Ya existe un curso con ese nombre.']);
        exit;
    }

    $sql = "INSERT INTO courses (description, type, duration, notes)
            VALUES ('$description', '$type', " .
        ($duration ? "'$duration'" : 'NULL') . ", " .
        ($notes ? "'$notes'" : 'NULL') . ")";

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['error' => false, 'msg' => 'Curso registrado correctamente.', 'id' => mysqli_insert_id($conn)]);
    } else {
        echo json_encode(['error' => true, 'msg' => 'Error al registrar el curso.']);
    }
    exit;
}

// ── PUT: Modificar / Eliminar ─────────────────────────────────

if ($method === 'PUT') {
    $body = json_decode(file_get_contents('php://input'), true);
    $id = intval($body['id'] ?? 0);

    if ($action === 'update') {
        $description = mysqli_real_escape_string($conn, trim($body['description'] ?? ''));
        $type = trim($body['type'] ?? '');
        $duration = mysqli_real_escape_string($conn, trim($body['duration'] ?? ''));
        $notes = mysqli_real_escape_string($conn, trim($body['notes'] ?? ''));

        if (!$description) {
            echo json_encode(['error' => true, 'msg' => 'El nombre es obligatorio.']);
            exit;
        }
        if ($type !== 'carrera' && $type !== 'curso') {
            echo json_encode(['error' => true, 'msg' => 'El tipo es obligatorio.']);
            exit;
        }

        $dup = mysqli_fetch_row(mysqli_query(
            $conn,
            "SELECT COUNT(*) FROM courses WHERE description = '$description' AND enabled = 1 AND id != $id"
        ))[0];
        if ($dup > 0) {
            echo json_encode(['error' => true, 'msg' => 'Ya existe otro curso con ese nombre.']);
            exit;
        }

        $sql = "UPDATE courses
                SET description = '$description',
                    type        = '$type',
                    duration    = " . ($duration ? "'$duration'" : 'NULL') . ",
                    notes       = " . ($notes ? "'$notes'" : 'NULL') . "
                WHERE id = $id";

        if (mysqli_query($conn, $sql)) {
            echo json_encode(['error' => false, 'msg' => 'Curso actualizado correctamente.']);
        } else {
            echo json_encode(['error' => true, 'msg' => 'Error al actualizar el curso.']);
        }
        exit;
    }

    if ($action === 'delete') {
        // Verificar que no tenga certificaciones activas
        $used = mysqli_fetch_row(mysqli_query(
            $conn,
            "SELECT COUNT(*) FROM certifications WHERE course_id = $id AND enabled = 1"
        ))[0];
        if ($used > 0) {
            echo json_encode(['error' => true, 'msg' => 'No se puede eliminar: hay egresados con este curso asignado.']);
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