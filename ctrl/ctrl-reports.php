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

    // Cursos para el filtro
    if ($action === 'courses') {
        $res     = mysqli_query($conn,
            "SELECT id, description, type FROM courses WHERE enabled = 1 ORDER BY type, description"
        );
        $courses = [];
        while ($row = mysqli_fetch_assoc($res)) $courses[] = $row;
        echo json_encode(['error' => false, 'courses' => $courses]);
        exit;
    }

    // Generar reporte
    if ($action === 'generate') {
        $where = "c.enabled = 1";

        if (!empty($_GET['date_from'])) {
            $from  = mysqli_real_escape_string($conn, $_GET['date_from']);
            $where .= " AND c.certification_date >= '$from'";
        }
        if (!empty($_GET['date_to'])) {
            $to    = mysqli_real_escape_string($conn, $_GET['date_to']);
            $where .= " AND c.certification_date <= '$to'";
        }
        if (!empty($_GET['course_id']) && intval($_GET['course_id']) > 0) {
            $course_id = intval($_GET['course_id']);
            $where    .= " AND c.course_id = $course_id";
        }
        if (!empty($_GET['search'])) {
            $s     = mysqli_real_escape_string($conn, trim($_GET['search']));
            $where .= " AND (p.first_name LIKE '%$s%'
                         OR p.last_name  LIKE '%$s%'
                         OR p.dni        LIKE '%$s%')";
        }

        $sql = "SELECT
                    p.dni,
                    p.last_name,
                    p.first_name,
                    co.description  AS course,
                    co.type         AS course_type,
                    c.certification_date,
                    CASE WHEN c.qr_path IS NOT NULL THEN 'Sí' ELSE 'No' END AS has_qr
                FROM certifications c
                JOIN people  p  ON p.id  = c.person_id
                JOIN courses co ON co.id = c.course_id
                WHERE $where
                ORDER BY c.certification_date DESC, p.last_name ASC";

        $res  = mysqli_query($conn, $sql);
        $rows = [];
        while ($row = mysqli_fetch_assoc($res)) $rows[] = $row;

        echo json_encode([
            'error'   => false,
            'total'   => count($rows),
            'results' => $rows
        ]);
        exit;
    }
}

echo json_encode(['error' => true, 'msg' => 'Acción no reconocida.']);