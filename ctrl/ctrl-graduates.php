<?php
require_once '../includes/db.php';

error_reporting(0);
ini_set('display_errors', 0);

if (session_status() === PHP_SESSION_NONE)
    session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['level'] < 2) {
    echo json_encode(['error' => true, 'msg' => 'Sin autorización.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// ── GET ──────────────────────────────────────────────────────

if ($method === 'GET') {

    // Buscar persona por DNI
    if ($action === 'find_person') {
        $dni = mysqli_real_escape_string($conn, trim($_GET['dni'] ?? ''));
        if (!$dni) {
            echo json_encode(['error' => true, 'msg' => 'Ingresá un DNI.']);
            exit;
        }
        $row = mysqli_fetch_assoc(mysqli_query(
            $conn,
            "SELECT id, first_name, last_name, dni, sex_id, birthday
             FROM people WHERE dni = '$dni' AND enabled = 1"
        ));
        if ($row) {
            echo json_encode(['error' => false, 'found' => true, 'person' => $row]);
        } else {
            echo json_encode(['error' => false, 'found' => false]);
        }
        exit;
    }

    // Listado de personas con sus certificaciones
    if ($action === 'list') {
        $page = max(0, intval($_GET['page'] ?? 0));
        $limit = min(100, max(1, intval($_GET['limit'] ?? 10)));
        $offset = $page * $limit;
        $search = trim($_GET['s'] ?? '');

        $where = "p.enabled = 1";
        if ($search) {
            $s = mysqli_real_escape_string($conn, $search);
            $where .= " AND (p.first_name LIKE '%$s%'
                         OR p.last_name  LIKE '%$s%'
                         OR p.dni        LIKE '%$s%')";
        }

        $total = mysqli_fetch_row(mysqli_query(
            $conn,
            "SELECT COUNT(*) FROM people p WHERE $where"
        ))[0];

        $sql = "SELECT
                    p.id            AS person_id,
                    p.first_name,
                    p.last_name,
                    p.dni,
                    COUNT(c.id)     AS cert_count
                FROM people p
                LEFT JOIN certifications c ON c.person_id = p.id AND c.enabled = 1
                WHERE $where
                GROUP BY p.id, p.first_name, p.last_name, p.dni
                ORDER BY p.last_name, p.first_name
                LIMIT $offset, $limit";

        $res = mysqli_query($conn, $sql);
        $rows = [];
        while ($row = mysqli_fetch_assoc($res))
            $rows[] = $row;

        echo json_encode(['error' => false, 'total' => $total, 'people' => $rows]);
        exit;
    }

    // Certificaciones de una persona
    if ($action === 'person_certs') {
        $person_id = intval($_GET['person_id']);
        $sql = "SELECT
                    c.id            AS cert_id,
                    co.description  AS course,
                    co.type         AS course_type,
                    c.certification_date,
                    c.qr_code,
                    c.qr_path
                FROM certifications c
                JOIN courses co ON co.id = c.course_id
                WHERE c.person_id = $person_id AND c.enabled = 1
                ORDER BY c.certification_date DESC";

        $res = mysqli_query($conn, $sql);
        $rows = [];
        while ($row = mysqli_fetch_assoc($res))
            $rows[] = $row;
        echo json_encode(['error' => false, 'certs' => $rows]);
        exit;
    }

    // Cursos disponibles para el select
    if ($action === 'select_courses') {
        $res = mysqli_query(
            $conn,
            "SELECT id, description, type FROM courses WHERE enabled = 1 ORDER BY type, description"
        );
        $courses = [];
        while ($row = mysqli_fetch_assoc($res))
            $courses[] = $row;
        echo json_encode(['error' => false, 'courses' => $courses]);
        exit;
    }

    // Detalle de una persona
    if ($action === 'single_person') {
        $id = intval($_GET['id']);
        $row = mysqli_fetch_assoc(mysqli_query(
            $conn,
            "SELECT p.id, p.first_name, p.last_name, p.dni, p.birthday, p.sex_id, s.description AS sex
             FROM people p
             JOIN sex s ON s.id = p.sex_id
             WHERE p.id = $id AND p.enabled = 1"
        ));
        if ($row) {
            echo json_encode(['error' => false, 'person' => $row]);
        } else {
            echo json_encode(['error' => true, 'msg' => 'Persona no encontrada.']);
        }
        exit;
    }
}

// ── POST: Registrar persona ───────────────────────────────────

if ($method === 'POST' && $action === 'create_person') {
    $body = json_decode(file_get_contents('php://input'), true);

    $firstName = mysqli_real_escape_string($conn, trim($body['first_name'] ?? ''));
    $lastName = mysqli_real_escape_string($conn, trim($body['last_name'] ?? ''));
    $dni = mysqli_real_escape_string($conn, trim($body['dni'] ?? ''));
    $sex_id = intval($body['sex_id'] ?? 0);
    $birthday = mysqli_real_escape_string($conn, trim($body['birthday'] ?? ''));

    if (!$firstName || !$lastName || !$dni || !$sex_id || !$birthday) {
        echo json_encode(['error' => true, 'msg' => 'Todos los campos son obligatorios.']);
        exit;
    }
    if (!preg_match('/^\d{7,8}$/', $dni)) {
        echo json_encode(['error' => true, 'msg' => 'El DNI debe tener 7 u 8 dígitos.']);
        exit;
    }

    $dup = mysqli_fetch_row(mysqli_query(
        $conn,
        "SELECT id FROM people WHERE dni = '$dni' AND enabled = 1"
    ));
    if ($dup) {
        echo json_encode(['error' => true, 'msg' => 'El DNI ya está registrado.']);
        exit;
    }

    $sql = "INSERT INTO people (first_name, last_name, dni, sex_id, birthday)
            VALUES ('$firstName', '$lastName', '$dni', $sex_id, '$birthday')";

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['error' => false, 'msg' => 'Persona registrada correctamente.', 'id' => mysqli_insert_id($conn)]);
    } else {
        echo json_encode(['error' => true, 'msg' => 'Error al registrar la persona.']);
    }
    exit;
}

// ── POST: Asignar certificación ───────────────────────────────

if ($method === 'POST' && $action === 'create_cert') {
    $body = json_decode(file_get_contents('php://input'), true);

    $person_id = intval($body['person_id'] ?? 0);
    $course_id = intval($body['course_id'] ?? 0);
    $cert_date = mysqli_real_escape_string($conn, trim($body['certification_date'] ?? ''));

    if (!$person_id || !$course_id || !$cert_date) {
        echo json_encode(['error' => true, 'msg' => 'Todos los campos son obligatorios.']);
        exit;
    }

    $dup = mysqli_fetch_row(mysqli_query(
        $conn,
        "SELECT id FROM certifications
         WHERE person_id = $person_id AND course_id = $course_id AND enabled = 1"
    ));
    if ($dup) {
        echo json_encode(['error' => true, 'msg' => 'Esta persona ya tiene una certificación para ese curso.']);
        exit;
    }

    $qr_code = bin2hex(random_bytes(10));

    require_once '../private/libs/phpqrcode/qrlib.php';
    $qr_dir = '../private/qr_images/' . date('Y') . '/' . date('m') . '/';
    if (!is_dir($qr_dir))
        mkdir($qr_dir, 0755, true);
    $qr_file = $qr_dir . $qr_code . '.png';
    $qr_url = 'http://localhost/gqr/scan.php?code=' . $qr_code;
    QRcode::png($qr_url, $qr_file, QR_ECLEVEL_M, 6, 2);

    $qr_path = 'private/qr_images/' . date('Y') . '/' . date('m') . '/' . $qr_code . '.png';

    $sql = "INSERT INTO certifications (person_id, course_id, certification_date, qr_code, qr_path)
            VALUES ($person_id, $course_id, '$cert_date', '$qr_code', '$qr_path')";

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['error' => false, 'msg' => 'Certificación registrada correctamente.', 'qr_path' => $qr_path]);
    } else {
        echo json_encode(['error' => true, 'msg' => 'Error al registrar la certificación.']);
    }
    exit;
}

if ($method === 'POST' && $action === 'bulk_cert') {
    $body       = json_decode(file_get_contents('php://input'), true);
    $person_ids = $body['person_ids'] ?? [];
    $course_id  = intval($body['course_id'] ?? 0);
    $cert_date  = mysqli_real_escape_string($conn, trim($body['certification_date'] ?? ''));

    if (empty($person_ids) || !$course_id || !$cert_date) {
        echo json_encode(['error' => true, 'msg' => 'Todos los campos son obligatorios.']);
        exit;
    }

    require_once '../private/libs/phpqrcode/qrlib.php';

    $ok      = [];
    $skipped = [];
    $errors  = [];

    foreach ($person_ids as $person_id) {
        $person_id = intval($person_id);

        // Verificar si ya tiene esa certificación
        $dup = mysqli_fetch_row(mysqli_query($conn,
            "SELECT id FROM certifications
             WHERE person_id = $person_id AND course_id = $course_id AND enabled = 1"
        ));
        if ($dup) {
            $skipped[] = $person_id;
            continue;
        }

        // Traer datos para el nombre del QR
        $infoRow = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT p.last_name, p.first_name, co.description
             FROM people p JOIN courses co ON co.id = $course_id
             WHERE p.id = $person_id"
        ));
        if (!$infoRow) { $errors[] = $person_id; continue; }

        $slugify  = fn($str) => preg_replace('/[^a-z0-9]+/', '_',
            strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $str)));
        $fileName = $slugify($infoRow['last_name']) . '_' .
                    $slugify($infoRow['first_name']) . '_' .
                    $slugify($infoRow['description']);

        $qr_code = bin2hex(random_bytes(10));
        $qr_dir  = '../private/qr_images/' . date('Y') . '/' . date('m') . '/';
        if (!is_dir($qr_dir)) mkdir($qr_dir, 0755, true);
        $qr_file = $qr_dir . $fileName . '.png';
        $qr_url  = 'http://localhost/gqr/scan.php?code=' . $qr_code;
        QRcode::png($qr_url, $qr_file, QR_ECLEVEL_M, 6, 2);
        $qr_path = 'private/qr_images/' . date('Y') . '/' . date('m') . '/' . $fileName . '.png';

        $sql = "INSERT INTO certifications (person_id, course_id, certification_date, qr_code, qr_path)
                VALUES ($person_id, $course_id, '$cert_date', '$qr_code', '$qr_path')";

        if (mysqli_query($conn, $sql)) {
            $ok[] = $person_id;
        } else {
            $errors[] = $person_id;
        }
    }

    echo json_encode([
        'error'   => false,
        'ok'      => count($ok),
        'skipped' => count($skipped),
        'errors'  => count($errors),
        'msg'     => count($ok) . ' certificación(es) registrada(s). ' .
                     (count($skipped) ? count($skipped) . ' omitida(s) por duplicado. ' : '') .
                     (count($errors)  ? count($errors)  . ' error(es).' : '')
    ]);
    exit;
}

// ── PUT: Eliminar certificación ───────────────────────────────

if ($method === 'PUT' && $action === 'delete_cert') {
    $body = json_decode(file_get_contents('php://input'), true);
    $id = intval($body['id'] ?? 0);
    if (mysqli_query($conn, "UPDATE certifications SET enabled = 0 WHERE id = $id")) {
        echo json_encode(['error' => false, 'msg' => 'Certificación eliminada correctamente.']);
    } else {
        echo json_encode(['error' => true, 'msg' => 'Error al eliminar la certificación.']);
    }
    exit;
}

// ── PUT: Eliminar persona ─────────────────────────────────────

if ($method === 'PUT' && $action === 'delete_person') {
    $body = json_decode(file_get_contents('php://input'), true);
    $id = intval($body['id'] ?? 0);
    if (mysqli_query($conn, "UPDATE people SET enabled = 0 WHERE id = $id")) {
        echo json_encode(['error' => false, 'msg' => 'Persona eliminada correctamente.']);
    } else {
        echo json_encode(['error' => true, 'msg' => 'Error al eliminar la persona.']);
    }
    exit;
}

echo json_encode(['error' => true, 'msg' => 'Acción no reconocida.']);