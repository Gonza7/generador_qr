<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once '../includes/db.php';

error_reporting(0);
ini_set('display_errors', 0);

if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// ── POST: Login del alumno ─────────────────────────────────────
if ($method === 'POST' && $action === 'login') {
    $body = json_decode(file_get_contents('php://input'), true);
    $dni  = mysqli_real_escape_string($conn, trim($body['dni']      ?? ''));
    $pass = trim($body['password'] ?? '');

    if (!$dni || !$pass) {
        echo json_encode(['error' => true, 'msg' => 'Completá todos los campos.']);
        exit;
    }

    $row = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT su.id, su.password, su.must_change, p.id AS person_id,
                p.first_name, p.last_name, p.dni
         FROM student_users su
         JOIN people p ON p.id = su.person_id
         WHERE p.dni = '$dni' AND su.enabled = 1"
    ));

    if (!$row || !password_verify($pass, $row['password'])) {
        echo json_encode(['error' => true, 'msg' => 'DNI o contraseña incorrectos.']);
        exit;
    }

    $_SESSION['student_id']        = $row['id'];
    $_SESSION['student_person_id'] = $row['person_id'];
    $_SESSION['student_name']      = $row['first_name'] . ' ' . $row['last_name'];
    $_SESSION['student_must_change'] = $row['must_change'];

    echo json_encode([
        'error'       => false,
        'must_change' => (bool) $row['must_change'],
        'name'        => $_SESSION['student_name']
    ]);
    exit;
}

// ── POST: Logout ──────────────────────────────────────────────
if ($method === 'POST' && $action === 'logout') {
    unset($_SESSION['student_id'], $_SESSION['student_person_id'],
          $_SESSION['student_name'], $_SESSION['student_must_change']);
    echo json_encode(['error' => false]);
    exit;
}

// A partir de acá requiere sesión de alumno
if (!isset($_SESSION['student_id'])) {
    echo json_encode(['error' => true, 'msg' => 'Sin autorización.']);
    exit;
}

$person_id = intval($_SESSION['student_person_id']);

// ── PUT: Cambiar contraseña ───────────────────────────────────
if ($method === 'PUT' && $action === 'change_pass') {
    $body = json_decode(file_get_contents('php://input'), true);
    $pass = trim($body['password'] ?? '');

    if (strlen($pass) < 6) {
        echo json_encode(['error' => true, 'msg' => 'La contraseña debe tener al menos 6 caracteres.']);
        exit;
    }

    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $id   = intval($_SESSION['student_id']);

    if (mysqli_query($conn,
        "UPDATE student_users SET password='$hash', must_change=0, temp_pass=NULL WHERE id=$id"
    )) {
        $_SESSION['student_must_change'] = 0;
        echo json_encode(['error' => false, 'msg' => 'Contraseña actualizada correctamente.']);
    } else {
        echo json_encode(['error' => true, 'msg' => 'Error al actualizar la contraseña.']);
    }
    exit;
}

// ── GET: Mis cursos e inscripciones ───────────────────────────
if ($method === 'GET' && $action === 'my_courses') {
    $sql = "SELECT e.id AS enrollment_id, e.status, e.enrollment_date,
                   co.id AS course_id, co.description AS course,
                   co.type AS course_type, co.class_start, co.class_end
            FROM enrollments e
            JOIN courses co ON co.id = e.course_id
            WHERE e.person_id = $person_id AND e.role_id = 1 AND e.enabled = 1
            ORDER BY e.enrollment_date DESC";

    $res   = mysqli_query($conn, $sql);
    $rows  = [];
    while ($row = mysqli_fetch_assoc($res)) {
        // Materias del curso con estado del alumno
        $sqlS = "SELECT s.id, s.name, s.year, s.semester,
                        se.id AS subject_enrollment_id,
                        se.status AS subject_status, se.grade
                 FROM subjects s
                 LEFT JOIN subject_enrollments se
                        ON se.subject_id = s.id
                       AND se.person_id = $person_id
                       AND se.enabled = 1
                 WHERE s.course_id = {$row['course_id']} AND s.enabled = 1
                 ORDER BY s.year ASC, s.semester ASC, s.name ASC";
        $resS = mysqli_query($conn, $sqlS);
        $subjects = [];
        while ($rowS = mysqli_fetch_assoc($resS)) $subjects[] = $rowS;
        $row['subjects'] = $subjects;
        $rows[] = $row;
    }

    echo json_encode(['error' => false, 'enrollments' => $rows]);
    exit;
}

// ── POST: Inscribirse en una materia ──────────────────────────
if ($method === 'POST' && $action === 'enroll_subject') {
    $body       = json_decode(file_get_contents('php://input'), true);
    $subject_id = intval($body['subject_id'] ?? 0);

    if (!$subject_id) {
        echo json_encode(['error' => true, 'msg' => 'Materia inválida.']);
        exit;
    }

    $subject = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT course_id FROM subjects WHERE id = $subject_id AND enabled = 1"
    ));

    if (!$subject) {
        echo json_encode(['error' => true, 'msg' => 'Materia no encontrada.']);
        exit;
    }

    $course_id = intval($subject['course_id']);

    $enroll = mysqli_fetch_row(mysqli_query($conn,
        "SELECT id FROM enrollments
         WHERE person_id = $person_id AND course_id = $course_id
           AND role_id = 1 AND enabled = 1
           AND status IN ('regular', 'pago_pendiente')"
    ));

    if (!$enroll) {
        echo json_encode(['error' => true, 'msg' => 'No tenés acceso a esta materia.']);
        exit;
    }

    // Puede existir una inscripción previa deshabilitada (baja) para la misma
    // materia: person_id+subject_id+role_id es UNIQUE, así que hay que
    // reactivarla en vez de intentar un INSERT nuevo.
    $existing = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT id, enabled FROM subject_enrollments
         WHERE person_id = $person_id AND subject_id = $subject_id AND role_id = 1"
    ));

    if ($existing && $existing['enabled']) {
        echo json_encode(['error' => true, 'msg' => 'Ya estás inscripto en esta materia.']);
        exit;
    }

    $today = date('Y-m-d');

    if ($existing) {
        $id     = intval($existing['id']);
        $result = mysqli_query($conn,
            "UPDATE subject_enrollments
             SET status='activo', enrollment_date='$today', finish_date=NULL, grade=NULL, enabled=1
             WHERE id=$id"
        );
    } else {
        $result = mysqli_query($conn,
            "INSERT INTO subject_enrollments (person_id, subject_id, role_id, status, enrollment_date)
             VALUES ($person_id, $subject_id, 1, 'activo', '$today')"
        );
    }

    if ($result) {
        echo json_encode(['error' => false, 'msg' => 'Te inscribiste correctamente en la materia.']);
    } else {
        echo json_encode(['error' => true, 'msg' => 'Error al inscribirse: ' . mysqli_error($conn)]);
    }
    exit;
}

echo json_encode(['error' => true, 'msg' => 'Acción no reconocida.']);