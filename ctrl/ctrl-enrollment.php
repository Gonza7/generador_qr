<?php
require_once '../includes/db.php';

error_reporting(0);
ini_set('display_errors', 0);

if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// ── GET público: cursos abiertos ──────────────────────────────
if ($method === 'GET' && $action === 'open_courses') {
    $today   = date('Y-m-d');
    $sql     = "SELECT id, description, type, duration, notes,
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
        $count = mysqli_fetch_row(mysqli_query($conn,
            "SELECT COUNT(*) FROM enrollments
             WHERE course_id = {$row['id']} AND role_id = 1 AND enabled = 1"
        ))[0];
        $row['enrolled_count'] = intval($count);
        $row['is_full']        = $row['enrollment_limit']
            ? $count >= $row['enrollment_limit']
            : false;
        $courses[] = $row;
    }
    echo json_encode(['error' => false, 'courses' => $courses]);
    exit;
}

// ── POST público: preinscripción ──────────────────────────────
if ($method === 'POST' && $action === 'preinscribir') {
    $body      = json_decode(file_get_contents('php://input'), true);
    $firstName = mysqli_real_escape_string($conn, trim($body['first_name'] ?? ''));
    $lastName  = mysqli_real_escape_string($conn, trim($body['last_name']  ?? ''));
    $dni       = mysqli_real_escape_string($conn, trim($body['dni']        ?? ''));
    $birthday  = mysqli_real_escape_string($conn, trim($body['birthday']   ?? ''));
    $sex_id    = intval($body['sex_id']    ?? 0);
    $email     = mysqli_real_escape_string($conn, trim($body['email']      ?? ''));
    $phone     = mysqli_real_escape_string($conn, trim($body['phone']      ?? ''));
    $address   = mysqli_real_escape_string($conn, trim($body['address']    ?? ''));
    $course_id = intval($body['course_id'] ?? 0);

    if (!$firstName || !$lastName || !$dni || !$birthday || !$sex_id ||
        !$email || !$phone || !$address || !$course_id) {
        echo json_encode(['error' => true, 'msg' => 'Todos los campos son obligatorios.']);
        exit;
    }
    if (!preg_match('/^\d{7,8}$/', $dni)) {
        echo json_encode(['error' => true, 'msg' => 'El DNI debe tener 7 u 8 dígitos.']);
        exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['error' => true, 'msg' => 'El email no es válido.']);
        exit;
    }

    $today  = date('Y-m-d');
    $course = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT id, description, enrollment_end, enrollment_limit
         FROM courses
         WHERE id = $course_id AND enabled = 1
           AND enrollment_start <= '$today'
           AND enrollment_end   >= '$today'"
    ));
    if (!$course) {
        echo json_encode(['error' => true, 'msg' => 'El curso no está disponible para inscripción.']);
        exit;
    }

    if ($course['enrollment_limit']) {
        $count = mysqli_fetch_row(mysqli_query($conn,
            "SELECT COUNT(*) FROM enrollments
             WHERE course_id = $course_id AND role_id = 1 AND enabled = 1"
        ))[0];
        if ($count >= $course['enrollment_limit']) {
            echo json_encode(['error' => true, 'msg' => 'El curso alcanzó el límite de inscripciones.']);
            exit;
        }
    }

    $person = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT id FROM people WHERE dni = '$dni' AND enabled = 1"
    ));

    if ($person) {
        $person_id = $person['id'];
        mysqli_query($conn,
            "UPDATE people SET email='$email', phone='$phone', address='$address' WHERE id=$person_id"
        );
    } else {
        $sql = "INSERT INTO people (first_name, last_name, dni, sex_id, birthday, email, phone, address)
                VALUES ('$firstName', '$lastName', '$dni', $sex_id, '$birthday', '$email', '$phone', '$address')";
        if (!mysqli_query($conn, $sql)) {
            echo json_encode(['error' => true, 'msg' => 'Error al registrar los datos personales.']);
            exit;
        }
        $person_id = mysqli_insert_id($conn);
    }

    $dup = mysqli_fetch_row(mysqli_query($conn,
        "SELECT id FROM enrollments
         WHERE person_id=$person_id AND course_id=$course_id AND role_id=1 AND enabled=1"
    ));
    if ($dup) {
        echo json_encode(['error' => true, 'msg' => 'Ya estás preinscripto en este curso.']);
        exit;
    }

    $sql = "INSERT INTO enrollments (person_id, course_id, role_id, status, enrollment_date)
            VALUES ($person_id, $course_id, 1, 'preinscripto', '$today')";
    if (!mysqli_query($conn, $sql)) {
        echo json_encode(['error' => true, 'msg' => 'Error al registrar la preinscripción.']);
        exit;
    }

    echo json_encode([
        'error'  => false,
        'msg'    => '¡Preinscripción registrada correctamente!',
        'name'   => "$firstName $lastName",
        'course' => $course['description']
    ]);
    exit;
}

// ── A partir de acá requiere login ────────────────────────────
if (!isset($_SESSION['user_id']) || $_SESSION['level'] < 2) {
    echo json_encode(['error' => true, 'msg' => 'Sin autorización.']);
    exit;
}

// ── GET: Listado de inscriptos por curso ──────────────────────
if ($method === 'GET' && $action === 'list') {
    $course_id = intval($_GET['course_id'] ?? 0);
    $status    = trim($_GET['status']      ?? '');
    $search    = trim($_GET['s']           ?? '');
    $page      = max(0, intval($_GET['page']  ?? 0));
    $limit     = min(100, max(1, intval($_GET['limit'] ?? 10)));
    $offset    = $page * $limit;

    if (!$course_id) {
        echo json_encode(['error' => true, 'msg' => 'Falta el curso.']);
        exit;
    }

    $where = "e.course_id=$course_id AND e.role_id=1 AND e.enabled=1";
    if ($status) {
        $s2     = mysqli_real_escape_string($conn, $status);
        $where .= " AND e.status='$s2'";
    }
    if ($search) {
        $s = mysqli_real_escape_string($conn, $search);
        $where .= " AND (p.first_name LIKE '%$s%' OR p.last_name LIKE '%$s%' OR p.dni LIKE '%$s%')";
    }

    $total = mysqli_fetch_row(mysqli_query($conn,
        "SELECT COUNT(*) FROM enrollments e JOIN people p ON p.id=e.person_id WHERE $where"
    ))[0];

    $sql  = "SELECT e.id AS enrollment_id, e.status, e.enrollment_date,
                    p.id AS person_id, p.first_name, p.last_name,
                    p.dni, p.email, p.phone, p.address
             FROM enrollments e JOIN people p ON p.id=e.person_id
             WHERE $where ORDER BY p.last_name, p.first_name LIMIT $offset, $limit";
    $res  = mysqli_query($conn, $sql);
    $rows = [];
    while ($row = mysqli_fetch_assoc($res)) $rows[] = $row;

    echo json_encode(['error' => false, 'total' => $total, 'enrollments' => $rows]);
    exit;
}

// ── PUT: Cambiar estado ───────────────────────────────────────
if ($method === 'PUT' && $action === 'update_status') {
    $body          = json_decode(file_get_contents('php://input'), true);
    $enrollment_id = intval($body['enrollment_id'] ?? 0);
    $status        = trim($body['status']          ?? '');

    $valid = ['preinscripto','pago_pendiente','regular','abandono','finalizado'];
    if (!in_array($status, $valid)) {
        echo json_encode(['error' => true, 'msg' => 'Estado inválido.']);
        exit;
    }

    $finish = in_array($status, ['abandono','finalizado'])
        ? ", finish_date='" . date('Y-m-d') . "'"
        : '';

    if (!mysqli_query($conn, "UPDATE enrollments SET status='$status'$finish WHERE id=$enrollment_id")) {
        echo json_encode(['error' => true, 'msg' => 'Error al actualizar el estado.']);
        exit;
    }

    $tempPass = null;
    if ($status === 'regular') {
        $enroll = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT person_id FROM enrollments WHERE id=$enrollment_id"
        ));
        if ($enroll) {
            $person_id = intval($enroll['person_id']);
            $exists    = mysqli_fetch_row(mysqli_query($conn,
                "SELECT id FROM student_users WHERE person_id=$person_id AND enabled=1"
            ));
            if (!$exists) {
                $chars    = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
                $tempPass = '';
                for ($i = 0; $i < 8; $i++) $tempPass .= $chars[random_int(0, strlen($chars)-1)];
                $hash = password_hash($tempPass, PASSWORD_DEFAULT);
                $tp   = mysqli_real_escape_string($conn, $tempPass);
                mysqli_query($conn,
                    "INSERT INTO student_users (person_id, password, temp_pass, must_change)
                     VALUES ($person_id, '$hash', '$tp', 1)"
                );
            }
        }
    }

    $resp = ['error' => false, 'msg' => 'Estado actualizado correctamente.'];
    if ($tempPass) {
        $resp['temp_pass'] = $tempPass;
        $resp['msg']      .= ' Se creó el acceso al portal del alumno.';
    }
    echo json_encode($resp);
    exit;
}

// ── PUT: Resetear contraseña del alumno ───────────────────────
if ($method === 'PUT' && $action === 'reset_student_pass') {
    $body      = json_decode(file_get_contents('php://input'), true);
    $person_id = intval($body['person_id'] ?? 0);

    $exists = mysqli_fetch_row(mysqli_query($conn,
        "SELECT id FROM student_users WHERE person_id=$person_id AND enabled=1"
    ));
    if (!$exists) {
        echo json_encode(['error' => true, 'msg' => 'Este alumno no tiene acceso al portal todavía.']);
        exit;
    }

    $chars    = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $tempPass = '';
    for ($i = 0; $i < 8; $i++) $tempPass .= $chars[random_int(0, strlen($chars)-1)];
    $hash = password_hash($tempPass, PASSWORD_DEFAULT);
    $tp   = mysqli_real_escape_string($conn, $tempPass);

    mysqli_query($conn,
        "UPDATE student_users SET password='$hash', temp_pass='$tp', must_change=1
         WHERE person_id=$person_id"
    );

    echo json_encode(['error' => false, 'temp_pass' => $tempPass, 'msg' => 'Contraseña reseteada.']);
    exit;
}

// ── PUT: Eliminar inscripción ─────────────────────────────────
if ($method === 'PUT' && $action === 'delete') {
    $body          = json_decode(file_get_contents('php://input'), true);
    $enrollment_id = intval($body['enrollment_id'] ?? 0);
    if (mysqli_query($conn, "UPDATE enrollments SET enabled=0 WHERE id=$enrollment_id")) {
        echo json_encode(['error' => false, 'msg' => 'Inscripción eliminada correctamente.']);
    } else {
        echo json_encode(['error' => true, 'msg' => 'Error al eliminar la inscripción.']);
    }
    exit;
}

// ── POST: Matricular masivo ───────────────────────────────────
if ($method === 'POST' && $action === 'bulk_enroll') {
    $body       = json_decode(file_get_contents('php://input'), true);
    $person_ids = $body['person_ids'] ?? [];
    $course_id  = intval($body['course_id'] ?? 0);
    $role_id    = intval($body['role_id']   ?? 1);
    $status     = trim($body['status']      ?? 'regular');

    $valid = ['preinscripto','pago_pendiente','regular','abandono','finalizado'];
    if (!$course_id || empty($person_ids) || !in_array($status, $valid)) {
        echo json_encode(['error' => true, 'msg' => 'Datos incompletos o inválidos.']);
        exit;
    }

    $today   = date('Y-m-d');
    $ok      = 0;
    $skipped = 0;

    foreach ($person_ids as $person_id) {
        $person_id = intval($person_id);
        $dup = mysqli_fetch_row(mysqli_query($conn,
            "SELECT id FROM enrollments
             WHERE person_id=$person_id AND course_id=$course_id AND role_id=$role_id AND enabled=1"
        ));
        if ($dup) { $skipped++; continue; }
        $sql = "INSERT INTO enrollments (person_id, course_id, role_id, status, enrollment_date)
                VALUES ($person_id, $course_id, $role_id, '$status', '$today')";
        if (mysqli_query($conn, $sql)) { $ok++; } else { $skipped++; }
    }

    echo json_encode([
        'error' => false,
        'msg'   => "$ok matriculado(s) correctamente." .
                   ($skipped ? " $skipped omitido(s) por duplicado o error." : '')
    ]);
    exit;
}

echo json_encode(['error' => true, 'msg' => 'Acción no reconocida.']);