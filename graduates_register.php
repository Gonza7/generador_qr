<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['level'] < 2) {
    echo '<div class="alert alert-danger">Sin autorización.</div>';
    exit;
}
?>

<div class="row justify-content-center">
  <div class="col-md-6">
    <div class="card shadow-sm">
      <div class="card-header bg-dark text-white fw-semibold">
        <i class="bi bi-person-plus me-2"></i>Registrar persona
      </div>
      <div class="card-body">

        <!-- Búsqueda por DNI -->
        <p class="text-muted small mb-2">
          Primero buscá por DNI para evitar duplicados.
        </p>
        <div class="d-flex gap-2 mb-3">
          <input type="text" class="form-control" id="searchDni"
                 placeholder="DNI sin puntos" maxlength="8">
          <button class="btn btn-primary" id="btnSearchDni">
            <i class="bi bi-search"></i> Buscar
          </button>
        </div>
        <div id="searchResult" class="mb-3"></div>

        <!-- Formulario -->
        <div id="personForm" class="d-none">
          <hr>
          <div class="row mb-3">
            <div class="col">
              <label class="form-label fw-semibold">Nombre</label>
              <input type="text" class="form-control" id="regFirstName">
            </div>
            <div class="col">
              <label class="form-label fw-semibold">Apellido</label>
              <input type="text" class="form-control" id="regLastName">
            </div>
          </div>
          <div class="row mb-3">
            <div class="col">
              <label class="form-label fw-semibold">DNI</label>
              <input type="text" class="form-control" id="regDni" maxlength="8">
            </div>
            <div class="col">
              <label class="form-label fw-semibold">Fecha de nacimiento</label>
              <input type="date" class="form-control" id="regBirthday">
            </div>
          </div>
          <div class="mb-4">
            <label class="form-label fw-semibold">Sexo</label>
            <div class="d-flex gap-3">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="regSex" value="1">
                <label class="form-check-label">Masculino</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="regSex" value="2">
                <label class="form-check-label">Femenino</label>
              </div>
            </div>
          </div>

          <div id="registerAlert" class="mb-3"></div>

          <div class="d-flex gap-2">
            <button class="btn btn-secondary" id="btnCancelRegister">Cancelar</button>
            <button class="btn btn-success flex-fill" id="btnRegisterPerson">
              <i class="bi bi-check-lg me-1"></i>Registrar
            </button>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>

<script src="js/graduates.js"></script>