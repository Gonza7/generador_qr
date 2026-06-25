<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_lifetime', 0);
    ini_set('session.gc_maxlifetime', 3600);
    session_start();
}
if (isset($_SESSION['user_id'])) {
    header('Location: /gqr/home.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sistema QR — Iniciar sesión</title>
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/bootstrap-icons.min.css">
  <link rel="stylesheet" href="css/app.css">
</head>
<body class="bg-body-secondary min-vh-100 d-flex align-items-center justify-content-center">

  <div class="card shadow-sm" style="width: 380px;">
    <div class="card-header bg-dark text-white text-center py-3">
      <h5 class="mb-0 fw-semibold">
        Inicio de Sesión
      </h5>
      <small class="text-white-50">UTN — Facultad Regional Tierra del Fuego</small>
    </div>
    <div class="card-body p-4">
      <div id="loginAlert" class="alert alert-danger d-none py-2" role="alert"></div>
      <div class="mb-3">
        <label for="alias" class="form-label fw-semibold">Alias</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-person"></i></span>
          <input type="text" class="form-control" id="alias"
                 placeholder="Tu alias" autocomplete="off">
        </div>
      </div>
      <div class="mb-4">
        <label for="password" class="form-label fw-semibold">Contraseña</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-key"></i></span>
          <input type="password" class="form-control" id="password"
                 placeholder="Tu contraseña">
        </div>
      </div>
      <button class="btn btn-dark w-100 fw-semibold" id="btnLogin">
        Iniciar sesión
      </button>
    </div>
  </div>

  <script src="js/bootstrap.bundle.min.js"></script>
  <script src="js/login.js"></script>
</body>
</html>