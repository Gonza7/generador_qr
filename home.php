<?php require_once 'includes/auth.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sistema QR - FRTDF</title>
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/bootstrap-icons.min.css">
  <link rel="stylesheet" href="css/app.css">
</head>
<body class="bg-body-secondary min-vh-100 d-flex flex-column">

  <!-- NAVBAR -->
  <nav class="navbar navbar-expand-lg navbar-gqr py-0" style="min-height:52px;">
    <div class="container-fluid px-3">

      <!-- Logo / Título -->
      <a class="navbar-brand text-white fw-semibold d-flex align-items-center gap-2 py-2" href="#" id="btnHome">
        <img src="assets/img/logo.png" alt="Logo UTN" height="36">
      </a>

      <!-- Toggler mobile -->
      <button class="navbar-toggler border-0" type="button"
              data-bs-toggle="collapse" data-bs-target="#mainNav">
        <i class="bi bi-list text-white fs-4"></i>
      </button>

      <!-- Menú dinámico -->
      <div class="collapse navbar-collapse" id="mainNav">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0" id="navMenu">
          <!-- Se construye con JS según los permisos del usuario -->
        </ul>
        <div class="d-flex align-items-center gap-3">
          <span class="text-white-50 small d-none d-lg-inline" id="navUser"></span>
          <a href="ctrl/ctrl-logout.php" class="btn btn-sm btn-outline-light">
            <i class="bi bi-box-arrow-right me-1"></i>Salir
          </a>
        </div>
      </div>

    </div>
  </nav>

  <!-- CONTENIDO PRINCIPAL -->
  <main class="flex-grow-1 p-3" id="content">
    <!-- Las secciones se cargan acá -->
  </main>

  <!-- FOOTER -->
  <footer class="text-center text-muted small py-2 border-top bg-white">
    Universidad Tecnológica Nacional — Facultad Regional Tierra del Fuego
  </footer>

  <script>
    sessionStorage.setItem('user', JSON.stringify(<?php echo json_encode([
        'first_name' => $_SESSION['first_name'],
        'last_name'  => $_SESSION['last_name'],
        'level'      => (int)$_SESSION['level'],
        'pages'      => $_SESSION['pages']
    ]); ?>));
  </script>
  <script src="js/bootstrap.bundle.min.js"></script>
  <script src="js/api.js"></script>
  <script src="js/users.js"></script>
  <script src="js/courses.js"></script>
  <script src="js/graduates.js"></script>
  <script src="js/home.js"></script>
  <script src="js/reports.js"></script>
  <script src="js/enrollments_admin.js"></script>
  <script src="js/subjects_admin.js"></script>
</body>
</html>