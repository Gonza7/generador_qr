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

    // Materias de un curso
    if ($action === 'list') {
        $course_id = intval($_GET['course_id'] ?? 0);
        if (!$course_id) {
            echo json_encode(['error' => true, 'msg' => 'Falta el curso.']);
            exit;
        }
        $sql = "SELECT id, name, description, year, semester, enabled
                FROM subjects
                WHERE course_id = $course_id AND enabled = 1
                ORDER BY year ASC, semester ASC, name ASC";
        $res = mysqli_query($conn, $sql);
        $subjects = [];
        while ($row = mysqli_fetch_assoc($res))
            $subjects[] = $row;
        echo json_encode(['error' => false, 'subjects' => $subjects]);
        exit;
    }

    // Detalle de una materia
    if ($action === 'single') {
        $id = intval($_GET['id']);
        $row = mysqli_fetch_assoc(mysqli_query(
            $conn,
            "SELECT id, course_id, name, description, year, semester
             FROM subjects WHERE id = $id AND enabled = 1"
        ));
        if ($row) {
            echo json_encode(['error' => false, 'subject' => $row]);
        } else {
            echo json_encode(['error' => true, 'msg' => 'Materia no encontrada.']);
        }
        exit;
    }

    // Inscriptos en una materia
    if ($action === 'enrollments') {
        $subject_id = intval($_GET['subject_id'] ?? 0);
        if (!$subject_id) {
            echo json_encode(['error' => true, 'msg' => 'Falta la materia.']);
            exit;
        }
        $sql = "SELECT se.id AS enrollment_id, se.status, se.grade,
                       p.id AS person_id, p.first_name, p.last_name, p.dni,
                       er.name AS role
                FROM subject_enrollments se
                JOIN people           p  ON p.id  = se.person_id
                JOIN enrollment_roles er ON er.id = se.role_id
                WHERE se.subject_id = $subject_id AND se.enabled = 1
                ORDER BY p.last_name, p.first_name";
        $res = mysqli_query($conn, $sql);
        $rows = [];
        while ($row = mysqli_fetch_assoc($res))
            $rows[] = $row;
        echo json_encode(['error' => false, 'enrollments' => $rows]);
        exit;
    }

    // Alumnos del curso disponibles para inscribir en la materia
    if ($action === 'available') {
        $subject_id = intval($_GET['subject_id'] ?? 0);
        $course_id = intval($_GET['course_id'] ?? 0);
        if (!$subject_id || !$course_id) {
            echo json_encode(['error' => true, 'msg' => 'Faltan datos.']);
            exit;
        }
        $sql = "SELECT p.id AS person_id, p.first_name, p.last_name, p.dni
                FROM enrollments e
                JOIN people p ON p.id = e.person_id
                WHERE e.course_id = $course_id
                  AND e.role_id = 1
                  AND e.enabled = 1
                  AND e.status IN ('regular', 'pago_pendiente')
                  AND p.id NOT IN (
                      SELECT person_id FROM subject_enrollments
                      WHERE subject_id = $subject_id AND enabled = 1
                  )
                ORDER BY p.last_name, p.first_name";
        $res = mysqli_query($conn, $sql);
        $rows = [];
        while ($row = mysqli_fetch_assoc($res))
            $rows[] = $row;
        echo json_encode(['error' => false, 'people' => $rows]);
        exit;
    }
}

// ── POST: Crear materia ───────────────────────────────────────

if ($method === 'POST' && $action === 'create') {
    $body = json_decode(file_get_contents('php://input'), true);
    $course_id = intval($body['course_id'] ?? 0);
    $name = mysqli_real_escape_string($conn, trim($body['name'] ?? ''));
    $desc = mysqli_real_escape_string($conn, trim($body['description'] ?? ''));
    $year = intval($body['year'] ?? 0);
    $semester = intval($body['semester'] ?? 0);

    if (!$course_id || !$name) {
        echo json_encode(['error' => true, 'msg' => 'El nombre es obligatorio.']);
        exit;
    }

    $dup = mysqli_fetch_row(mysqli_query(
        $conn,
        "SELECT COUNT(*) FROM subjects
         WHERE course_id = $course_id AND name = '$name' AND enabled = 1"
    ))[0];
    if ($dup > 0) {
        echo json_encode(['error' => true, 'msg' => 'Ya existe una materia con ese nombre en este curso.']);
        exit;
    }

    $sql = "INSERT INTO subjects (course_id, name, description, year, semester)
            VALUES ($course_id, '$name',
                " . ($desc ? "'$desc'" : 'NULL') . ",
                " . ($year ? $year : 'NULL') . ",
                " . ($semester ? $semester : 'NULL') . ")";

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['error' => false, 'msg' => 'Materia registrada correctamente.', 'id' => mysqli_insert_id($conn)]);
    } else {
        echo json_encode(['error' => true, 'msg' => 'Error al registrar la materia.']);
    }
    exit;
}

// ── PUT: Modificar / Eliminar materia ─────────────────────────

if ($method === 'PUT') {
    $body = json_decode(file_get_contents('php://input'), true);
    $id = intval($body['id'] ?? 0);

    if ($action === 'update') {
        $name = mysqli_real_escape_string($conn, trim($body['name'] ?? ''));
        $desc = mysqli_real_escape_string($conn, trim($body['description'] ?? ''));
        $year = intval($body['year'] ?? 0);
        $semester = intval($body['semester'] ?? 0);

        if (!$name) {
            echo json_encode(['error' => true, 'msg' => 'El nombre es obligatorio.']);
            exit;
        }

        $sql = "UPDATE subjects SET
                    name        = '$name',
                    description = " . ($desc ? "'$desc'" : 'NULL') . ",
                    year        = " . ($year ? $year : 'NULL') . ",
                    semester    = " . ($semester ? $semester : 'NULL') . "
                WHERE id = $id";

        if (mysqli_query($conn, $sql)) {
            echo json_encode(['error' => false, 'msg' => 'Materia actualizada correctamente.']);
        } else {
            echo json_encode(['error' => true, 'msg' => 'Error al actualizar la materia.']);
        }
        exit;
    }

    if ($action === 'delete') {
        $used = mysqli_fetch_row(mysqli_query(
            $conn,
            "SELECT COUNT(*) FROM subject_enrollments WHERE subject_id = $id AND enabled = 1"
        ))[0];
        if ($used > 0) {
            echo json_encode(['error' => true, 'msg' => 'No se puede eliminar: hay alumnos inscriptos en esta materia.']);
            exit;
        }
        if (mysqli_query($conn, "UPDATE subjects SET enabled = 0 WHERE id = $id")) {
            echo json_encode(['error' => false, 'msg' => 'Materia eliminada correctamente.']);
        } else {
            echo json_encode(['error' => true, 'msg' => 'Error al eliminar la materia.']);
        }
        exit;
    }

    // Cambiar estado de inscripción en materia
    if ($action === 'update_enrollment') {
        $enrollment_id = intval($body['enrollment_id'] ?? 0);
        $status = trim($body['status'] ?? '');
        $grade = isset($body['grade']) && $body['grade'] !== '' ? floatval($body['grade']) : null;

        $valid = ['activo', 'aprobado', 'reprobado', 'abandonado'];
        if (!in_array($status, $valid)) {
            echo json_encode(['error' => true, 'msg' => 'Estado inválido.']);
            exit;
        }

        $grade_sql = $grade !== null ? ", grade = $grade" : '';
        $finish = in_array($status, ['aprobado', 'reprobado', 'abandonado'])
            ? ", finish_date = '" . date('Y-m-d') . "'"
            : '';

        if (
            mysqli_query(
                $conn,
                "UPDATE subject_enrollments SET status='$status'$grade_sql$finish WHERE id=$enrollment_id"
            )
        ) {
            echo json_encode(['error' => false, 'msg' => 'Estado actualizado.']);
        } else {
            echo json_encode(['error' => true, 'msg' => 'Error al actualizar.']);
        }
        exit;
    }

    if ($action === 'delete_enrollment') {
        $enrollment_id = intval($body['enrollment_id'] ?? 0);
        if (mysqli_query($conn, "UPDATE subject_enrollments SET enabled = 0 WHERE id = $enrollment_id")) {
            echo json_encode(['error' => false, 'msg' => 'Inscripción eliminada correctamente.']);
        } else {
            echo json_encode(['error' => true, 'msg' => 'Error al eliminar la inscripción.']);
        }
        exit;
    }
}

// ── POST: Inscribir en materia (masivo) ───────────────────────

if ($method === 'POST' && $action === 'enroll') {
    $body = json_decode(file_get_contents('php://input'), true);
    $subject_id = intval($body['subject_id'] ?? 0);
    $person_ids = $body['person_ids'] ?? [];
    $role_id = intval($body['role_id'] ?? 1);

    if (!$subject_id || empty($person_ids)) {
        echo json_encode(['error' => true, 'msg' => 'Datos incompletos.']);
        exit;
    }

    $today = date('Y-m-d');
    $ok = 0;
    $skipped = 0;

    foreach ($person_ids as $person_id) {
        $person_id = intval($person_id);
        $dup = mysqli_fetch_row(mysqli_query(
            $conn,
            "SELECT id FROM subject_enrollments
             WHERE person_id=$person_id AND subject_id=$subject_id AND enabled=1"
        ));
        if ($dup) {
            $skipped++;
            continue;
        }

        $sql = "INSERT INTO subject_enrollments (person_id, subject_id, role_id, status, enrollment_date)
                VALUES ($person_id, $subject_id, $role_id, 'activo', '$today')";
        if (mysqli_query($conn, $sql)) {
            $ok++;
        } else {
            $skipped++;
        }
    }

    echo json_encode([
        'error' => false,
        'msg' => "$ok inscripto(s) correctamente." .
            ($skipped ? " $skipped omitido(s) por duplicado." : '')
    ]);
    exit;
}

echo json_encode(['error' => true, 'msg' => 'Acción no reconocida.']);