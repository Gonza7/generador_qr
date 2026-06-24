<?php
$host   = 'localhost';
$dbname = 'gqrdb';
$user   = 'root';
$pass   = '';          // En XAMPP por defecto no tiene contraseña

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die(json_encode([
        'error' => true,
        'msg'   => 'Error de conexión: ' . mysqli_connect_error()
    ]));
}

mysqli_set_charset($conn, 'utf8mb4');