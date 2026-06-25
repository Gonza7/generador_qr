<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
?>
<div class="d-flex flex-column align-items-center justify-content-center mt-5 gap-3">
    <i class="bi bi-qr-code-scan" style="font-size:4rem;"></i>
    <p class="text-muted">El lector de QR se abre en una pestaña separada.</p>
    <a href="scan.php" target="_blank" class="btn btn-dark btn-lg">
        <i class="bi bi-camera me-2"></i>Abrir lector de QR
    </a>
</div>