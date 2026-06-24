<?php
require_once 'includes/db.php';

$code = mysqli_real_escape_string($conn, trim($_GET['code'] ?? ''));

if (!$code) {
    header('Location: index.php');
    exit;
}

$row = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT * FROM v_certifications WHERE qr_code = '$code' AND enabled = 1"
));
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>GQR — Verificación de título</title>
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/app.css">
</head>
<body class="bg-body-secondary min-vh-100 d-flex align-items-center justify-content-center">
  <div class="card shadow-sm" style="max-width:480px; width:100%;">
    <div class="card-header bg-dark text-white text-center py-3">
      <h5 class="mb-0"><i class="bi bi-patch-check me-2"></i>Verificación de título</h5>
      <small class="text-white-50">UTN — Facultad Regional Tierra del Fuego</small>
    </div>
    <div class="card-body p-4">
      <?php if ($row): ?>
        <div class="alert alert-success text-center fw-bold">
          ✓ Título verificado correctamente
        </div>
        <table class="table table-bordered table-sm">
          <tr><th>Apellido y nombre</th>
              <td><?= htmlspecialchars($row['last_name'] . ', ' . $row['first_name']) ?></td></tr>
          <tr><th>DNI</th>
              <td><?= htmlspecialchars($row['dni']) ?></td></tr>
          <tr><th>Título</th>
              <td><?= htmlspecialchars($row['course']) ?></td></tr>
          <tr><th>Fecha</th>
              <td><?= htmlspecialchars($row['certification_date']) ?></td></tr>
        </table>
      <?php else: ?>
        <div class="alert alert-danger text-center fw-bold">
          ✗ Código QR inválido o no encontrado
        </div>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>