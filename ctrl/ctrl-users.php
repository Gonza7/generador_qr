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
$level = $_SESSION['level'];

// ── GET ──────────────────────────────────────────────────────

if ($method === 'GET') {

    if ($action === 'list') {
        $page = max(0, intval($_GET['page'] ?? 0));
        $limit = min(100, max(1, intval($_GET['limit'] ?? 10)));
        $offset = $page * $limit;
        $search = trim($_GET['s'] ?? '');

        $where = "u.enabled = 1";
        if ($search) {
            $s = mysqli_real_escape_string($conn, $search);
            $where .= " AND (u.first_name LIKE '%$s%'
                         OR u.last_name  LIKE '%$s%'
                         OR u.dni        LIKE '%$s%')";
        }

        $total = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM users u WHERE $where"))[0];

        $sql = "SELECT u.id, u.alias, u.first_name, u.last_name,
                       u.dni, s.description AS sex, r.name AS role,
                       u.role_id, u.sex_id
                FROM users u
                JOIN sex   s ON s.id = u.sex_id
                JOIN roles r ON r.id = u.role_id
                WHERE $where
                ORDER BY u.last_name, u.first_name
                LIMIT $offset, $limit";

        $res = mysqli_query($conn, $sql);
        $users = [];
        while ($row = mysqli_fetch_assoc($res))
            $users[] = $row;

        echo json_encode(['error' => false, 'total' => $total, 'users' => $users]);
        exit;
    }

    if ($action === 'single') {
        $id = intval($_GET['id']);
        $sql = "SELECT u.id, u.alias, u.first_name, u.last_name,
                       u.dni, u.sex_id, u.role_id,
                       s.description AS sex, r.name AS role
                FROM users u
                JOIN sex   s ON s.id = u.sex_id
                JOIN roles r ON r.id = u.role_id
                WHERE u.id = $id AND u.enabled = 1";

        $row = mysqli_fetch_assoc(mysqli_query($conn, $sql));
        if ($row) {
            echo json_encode(['error' => false, 'user' => $row]);
        } else {
            echo json_encode(['error' => true, 'msg' => 'Usuario no encontrado.']);
        }
        exit;
    }

    if ($action === 'roles') {
        $res = mysqli_query($conn, "SELECT id, name FROM roles ORDER BY level");
        $roles = [];
        while ($row = mysqli_fetch_assoc($res))
            $roles[] = $row;
        echo json_encode(['error' => false, 'roles' => $roles]);
        exit;
    }

    if ($action === 'check_alias') {
        $alias = strtoupper(mysqli_real_escape_string($conn, trim($_GET['alias'] ?? '')));
        $res = mysqli_query($conn, "SELECT id FROM users WHERE alias = '$alias'");
        echo json_encode(['taken' => mysqli_num_rows($res) > 0]);
        exit;
    }
}

// ── POST: Registrar usuario ───────────────────────────────────

if ($method === 'POST' && $action === 'create') {
    $body = json_decode(file_get_contents('php://input'), true);

    $alias = strtoupper(mysqli_real_escape_string($conn, trim($body['alias'] ?? '')));
    $firstName = mysqli_real_escape_string($conn, trim($body['first_name'] ?? ''));
    $lastName = mysqli_real_escape_string($conn, trim($body['last_name'] ?? ''));
    $dni = mysqli_real_escape_string($conn, trim($body['dni'] ?? ''));
    $sex_id = intval($body['sex_id'] ?? 0);
    $role_id = intval($body['role_id'] ?? 1);
    $password = trim($body['password'] ?? '');

    if (!$alias || !$firstName || !$lastName || !$dni || !$sex_id || !$password) {
        echo json_encode(['error' => true, 'msg' => 'Todos los campos son obligatorios.']);
        exit;
    }
    if (!preg_match('/^[A-Z0-9]+$/', $alias)) {
        echo json_encode(['error' => true, 'msg' => 'El alias solo puede tener letras y números.']);
        exit;
    }
    if (!preg_match('/^\d{7,8}$/', $dni)) {
        echo json_encode(['error' => true, 'msg' => 'El DNI debe tener 7 u 8 dígitos.']);
        exit;
    }
    if (strlen($password) < 6) {
        echo json_encode(['error' => true, 'msg' => 'La contraseña debe tener al menos 6 caracteres.']);
        exit;
    }

    $dupAlias = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM users WHERE alias = '$alias'"))[0];
    $dupDni = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM users WHERE dni = '$dni'"))[0];

    if ($dupAlias > 0) {
        echo json_encode(['error' => true, 'msg' => 'El alias ya está en uso.']);
        exit;
    }
    if ($dupDni > 0) {
        echo json_encode(['error' => true, 'msg' => 'El DNI ya está registrado.']);
        exit;
    }

    if ($role_id >= 3 && $level < 4) {
        echo json_encode(['error' => true, 'msg' => 'No tenés permiso para asignar ese rol.']);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $sql = "INSERT INTO users (alias, password, first_name, last_name, dni, sex_id, role_id)
             VALUES ('$alias', '$hash', '$firstName', '$lastName', '$dni', $sex_id, $role_id)";

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['error' => false, 'msg' => 'Usuario registrado correctamente.']);
    } else {
        echo json_encode(['error' => true, 'msg' => 'Error al registrar el usuario.']);
    }
    exit;
}

// ── PUT: Modificar usuario ────────────────────────────────────

if ($method === 'PUT') {
    $body = json_decode(file_get_contents('php://input'), true);
    $id = intval($body['id'] ?? 0);

    if ($action === 'update_data') {
        $firstName = mysqli_real_escape_string($conn, trim($body['first_name'] ?? ''));
        $lastName = mysqli_real_escape_string($conn, trim($body['last_name'] ?? ''));
        $dni = mysqli_real_escape_string($conn, trim($body['dni'] ?? ''));
        $sex_id = intval($body['sex_id'] ?? 0);

        if (!$firstName || !$lastName || !$dni || !$sex_id) {
            echo json_encode(['error' => true, 'msg' => 'Todos los campos son obligatorios.']);
            exit;
        }
        if (!preg_match('/^\d{7,8}$/', $dni)) {
            echo json_encode(['error' => true, 'msg' => 'El DNI debe tener 7 u 8 dígitos.']);
            exit;
        }

        $dupDni = mysqli_fetch_row(mysqli_query(
            $conn,
            "SELECT COUNT(*) FROM users WHERE dni = '$dni' AND id != $id AND enabled = 1"
        ))[0];
        if ($dupDni > 0) {
            echo json_encode(['error' => true, 'msg' => 'El DNI ya está registrado por otro usuario.']);
            exit;
        }

        $sql = "UPDATE users
                SET first_name='$firstName', last_name='$lastName',
                    dni='$dni', sex_id=$sex_id
                WHERE id=$id";

        if (mysqli_query($conn, $sql)) {
            echo json_encode(['error' => false, 'msg' => 'Datos actualizados correctamente.']);
        } else {
            echo json_encode(['error' => true, 'msg' => 'Error al actualizar.']);
        }
        exit;
    }

    if ($action === 'update_role') {
        if ($level < 4) {
            echo json_encode(['error' => true, 'msg' => 'Solo el superadmin puede cambiar roles.']);
            exit;
        }
        $role_id = intval($body['role_id'] ?? 0);
        if (mysqli_query($conn, "UPDATE users SET role_id=$role_id WHERE id=$id")) {
            echo json_encode(['error' => false, 'msg' => 'Rol actualizado correctamente.']);
        } else {
            echo json_encode(['error' => true, 'msg' => 'Error al actualizar el rol.']);
        }
        exit;
    }

    if ($action === 'reset_pass') {
        if ($level < 4) {
            echo json_encode(['error' => true, 'msg' => 'Solo el superadmin puede resetear contraseñas.']);
            exit;
        }
        $password = trim($body['password'] ?? '');
        if (strlen($password) < 6) {
            echo json_encode(['error' => true, 'msg' => 'La contraseña debe tener al menos 6 caracteres.']);
            exit;
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        if (mysqli_query($conn, "UPDATE users SET password='$hash' WHERE id=$id")) {
            echo json_encode(['error' => false, 'msg' => 'Contraseña actualizada correctamente.']);
        } else {
            echo json_encode(['error' => true, 'msg' => 'Error al actualizar la contraseña.']);
        }
        exit;
    }

    if ($action === 'delete') {
        if (mysqli_query($conn, "UPDATE users SET enabled=0 WHERE id=$id")) {
            echo json_encode(['error' => false, 'msg' => 'Usuario eliminado correctamente.']);
        } else {
            echo json_encode(['error' => true, 'msg' => 'Error al eliminar el usuario.']);
        }
        exit;
    }
}

echo json_encode(['error' => true, 'msg' => 'Acción no reconocida.']);