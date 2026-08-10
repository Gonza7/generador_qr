<?php require_once 'includes/db.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Portal de Alumnos — UTN FRTDF</title>
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/bootstrap-icons.min.css">
  <link rel="stylesheet" href="css/app.css">
</head>
<body class="bg-body-secondary min-vh-100 d-flex flex-column">

  <nav class="navbar navbar-gqr py-2 px-3 d-flex justify-content-between align-items-center">
    <div class="d-flex align-items-center gap-2">
      <img src="assets/img/logo.png" alt="UTN FRTDF" height="36">
      <span class="text-white fw-semibold d-none d-md-inline">
        UTN — Facultad Regional Tierra del Fuego
      </span>
    </div>
    <div id="navStudentUser" class="d-none d-flex align-items-center gap-2">
      <span class="text-white-50 small" id="navStudentName"></span>
      <button class="btn btn-sm btn-outline-light" id="btnStudentLogout">
        <i class="bi bi-box-arrow-right me-1"></i>Salir
      </button>
    </div>
  </nav>

  <main class="flex-grow-1 p-3 p-md-4">
    <div class="row justify-content-center">
      <div class="col-md-8 col-lg-7">

        <!-- Tabs: Preinscripción / Acceso alumnos -->
        <ul class="nav nav-tabs mb-4" id="mainTabs">
          <li class="nav-item">
            <button class="nav-link active" id="tabEnroll">
              <i class="bi bi-pencil-square me-1"></i>Preinscripción
            </button>
          </li>
          <li class="nav-item">
            <button class="nav-link" id="tabLogin">
              <i class="bi bi-person-circle me-1"></i>Acceso alumnos
            </button>
          </li>
        </ul>

        <!-- ── PESTAÑA PREINSCRIPCIÓN ── -->
        <div id="panelEnroll">

          <div id="stepCourse">
            <h5 class="fw-semibold mb-1">Cursos y diplomaturas disponibles</h5>
            <p class="text-muted small mb-4">
              Seleccioná el curso al que querés preinscribirte y completá tus datos personales.
            </p>
            <div id="courseList">
              <div class="text-center py-4 text-muted">
                <div class="spinner-border spinner-border-sm me-2"></div>
                Cargando cursos disponibles...
              </div>
            </div>
          </div>

          <div id="stepForm" class="d-none">
            <div class="d-flex align-items-center gap-2 mb-3">
              <button class="btn btn-sm btn-outline-secondary" id="btnBackToCourses">
                <i class="bi bi-arrow-left"></i>
              </button>
              <h5 class="fw-semibold mb-0" id="selectedCourseTitle"></h5>
            </div>
            <div class="card shadow-sm">
              <div class="card-header bg-dark text-white fw-semibold">
                <i class="bi bi-person-fill me-2"></i>Datos personales
              </div>
              <div class="card-body">
                <div class="row mb-3">
                  <div class="col-md-6">
                    <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="fFirstName">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label fw-semibold">Apellido <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="fLastName">
                  </div>
                </div>
                <div class="row mb-3">
                  <div class="col-md-4">
                    <label class="form-label fw-semibold">DNI <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="fDni" maxlength="8">
                  </div>
                  <div class="col-md-4">
                    <label class="form-label fw-semibold">Fecha de nacimiento <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="fBirthday">
                  </div>
                  <div class="col-md-4">
                    <label class="form-label fw-semibold">Sexo <span class="text-danger">*</span></label>
                    <select class="form-select" id="fSex">
                      <option value="">— Seleccioná —</option>
                      <option value="1">Masculino</option>
                      <option value="2">Femenino</option>
                    </select>
                  </div>
                </div>
                <div class="row mb-3">
                  <div class="col-md-6">
                    <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" id="fEmail">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label fw-semibold">Teléfono <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="fPhone">
                  </div>
                </div>
                <div class="mb-4">
                  <label class="form-label fw-semibold">Domicilio <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="fAddress">
                </div>
                <div id="formAlert" class="mb-3"></div>
                <button class="btn btn-success w-100 fw-semibold" id="btnSubmit">
                  <i class="bi bi-check-lg me-1"></i>Enviar preinscripción
                </button>
              </div>
            </div>
          </div>

          <div id="stepDone" class="d-none text-center py-5">
            <i class="bi bi-check-circle-fill text-success" style="font-size:4rem;"></i>
            <h4 class="mt-3 fw-semibold">¡Preinscripción recibida!</h4>
            <p class="text-muted" id="doneMsg"></p>
            <div class="alert alert-warning text-start mt-3">
              <i class="bi bi-exclamation-triangle-fill me-2"></i>
              <strong>Importante:</strong> Para confirmar tu lugar debés abonar el arancel de
              inscripción de manera <strong>presencial</strong> en la sede de la facultad.
            </div>
            <button class="btn btn-outline-dark mt-2" id="btnNewEnrollment">
              Realizar otra preinscripción
            </button>
          </div>

        </div>

        <!-- ── PESTAÑA LOGIN ── -->
        <div id="panelLogin" class="d-none">

          <!-- Formulario de login -->
          <div id="studentLoginForm">
            <div class="card shadow-sm" style="max-width:400px; margin:0 auto;">
              <div class="card-header bg-dark text-white fw-semibold">
                <i class="bi bi-person-circle me-2"></i>Acceso alumnos
              </div>
              <div class="card-body">
                <div class="mb-3">
                  <label class="form-label fw-semibold">DNI</label>
                  <input type="text" class="form-control" id="loginDni"
                         placeholder="Tu DNI sin puntos" maxlength="8">
                </div>
                <div class="mb-4">
                  <label class="form-label fw-semibold">Contraseña</label>
                  <input type="password" class="form-control" id="loginPass">
                </div>
                <div id="loginAlert" class="mb-3"></div>
                <button class="btn btn-dark w-100 fw-semibold" id="btnStudentLogin">
                  Ingresar
                </button>
              </div>
            </div>
          </div>

          <!-- Portal del alumno (post login) -->
          <div id="studentPortal" class="d-none">

            <!-- Cambiar contraseña (primera vez) -->
            <div id="changePassPanel" class="d-none">
              <div class="card shadow-sm border-warning mb-4" style="max-width:400px; margin:0 auto;">
                <div class="card-header bg-warning fw-semibold">
                  <i class="bi bi-key me-2"></i>Cambiá tu contraseña
                </div>
                <div class="card-body">
                  <p class="text-muted small">Es tu primer acceso. Por seguridad, establecé una contraseña nueva.</p>
                  <div class="mb-3">
                    <label class="form-label fw-semibold">Nueva contraseña</label>
                    <input type="password" class="form-control" id="newPass1"
                           placeholder="Mínimo 6 caracteres">
                  </div>
                  <div class="mb-3">
                    <label class="form-label fw-semibold">Repetir contraseña</label>
                    <input type="password" class="form-control" id="newPass2">
                  </div>
                  <div id="changePassAlert" class="mb-3"></div>
                  <button class="btn btn-warning w-100 fw-semibold" id="btnChangePass">
                    Guardar contraseña
                  </button>
                </div>
              </div>
            </div>

            <!-- Mis inscripciones y materias -->
            <div id="myCoursesPanel" class="d-none">
              <h5 class="fw-semibold mb-3">Mis cursos</h5>
              <div id="myCoursesContent">
                <div class="text-center py-4 text-muted">
                  <div class="spinner-border spinner-border-sm"></div>
                </div>
              </div>
            </div>

          </div>
        </div>

      </div>
    </div>
  </main>

  <footer class="text-center text-muted small py-2 border-top bg-white">
    Universidad Tecnológica Nacional — Facultad Regional Tierra del Fuego
  </footer>

  <script src="js/bootstrap.bundle.min.js"></script>
  <script src="js/api.js"></script>
  <script src="js/enrollment.js"></script>
</body>
</html>