<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_lifetime', 0);
    ini_set('session.gc_maxlifetime', 3600);
    session_start();
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => true, 'msg' => 'Método no permitido.']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true);

$alias    = strtoupper(trim($body['alias']    ?? ''));
$password = trim($body['password'] ?? '');

// Validaciones básicas del lado del servidor
if (empty($alias) || empty($password)) {
    echo json_encode(['error' => true, 'msg' => 'Completá todos los campos.']);
    exit;
}

if (!preg_match('/^[A-Z0-9]+$/', $alias)) {
    echo json_encode(['error' => true, 'msg' => 'Alias inválido.']);
    exit;
}

// Buscar usuario
$alias_safe = mysqli_real_escape_string($conn, $alias);
$sql = "SELECT u.id, u.alias, u.password, u.first_name, u.last_name, u.role_id, r.level
        FROM users u
        JOIN roles r ON r.id = u.role_id
        WHERE u.alias = '$alias_safe' AND u.enabled = 1";

$res = mysqli_query($conn, $sql);

if (!$res || mysqli_num_rows($res) === 0) {
    echo json_encode(['error' => true, 'msg' => 'Usuario o contraseña incorrectos.']);
    exit;
}

$user = mysqli_fetch_assoc($res);

if (!password_verify($password, $user['password'])) {
    echo json_encode(['error' => true, 'msg' => 'Usuario o contraseña incorrectos.']);
    exit;
}

// Cargar páginas permitidas según el nivel del rol
$level = intval($user['level']);
$sql2  = "SELECT slug, label, menu_section
           FROM pages
           WHERE min_level <= $level
           ORDER BY menu_section, id";

$res2  = mysqli_query($conn, $sql2);
$pages = [];
while ($page = mysqli_fetch_assoc($res2)) {
    $pages[] = $page;
}

// Guardar sesión
$_SESSION['user_id']    = $user['id'];
$_SESSION['alias']      = $user['alias'];
$_SESSION['first_name'] = $user['first_name'];
$_SESSION['last_name']  = $user['last_name'];
$_SESSION['role_id']    = $user['role_id'];
$_SESSION['level']      = $level;
$_SESSION['pages']      = $pages;

echo json_encode([
    'error' => false,
    'msg'   => '',
    'user'  => [
        'first_name' => $user['first_name'],
        'last_name'  => $user['last_name'],
        'level'      => $level,
        'pages'      => $pages
    ]
]);