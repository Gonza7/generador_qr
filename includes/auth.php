<?php
if (session_status() === PHP_SESSION_NONE) {
    // La sesión expira al cerrar el navegador
    ini_set('session.cookie_lifetime', 0);
    ini_set('session.gc_maxlifetime', 3600);
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: /gqr/index.php');
    exit;
}