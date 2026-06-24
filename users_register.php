<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['level'] < 3) {
    echo '<div class="alert alert-danger">Sin autorización.</div>';
    exit;
}
?>

<div class="row justify-content-center">
  <div class="col-md-6">
    <div class="card shadow-sm">
      <div class="card-header bg-dark text-white fw-semibold">
        <i class="bi bi-person-plus me-2"></i>Registrar usuario
      </div>
      <div class="card-body">
        <div id="registerAlert"></div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Alias</label>
          <input type="text" class="form-control" id="regAlias"
                 placeholder="Solo letras y números, sin espacios" autocomplete="off">
          <div class="form-text" id="aliasStatus"></div>
        </div>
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
            <input type="text" class="form-control" id="regDni"
                   placeholder="Sin puntos" maxlength="8">
          </div>
          <div class="col">
            <label class="form-label fw-semibold">Sexo</label>
            <select class="form-select" id="regSex">
              <option value="">— Seleccioná —</option>
              <option value="1">Masculino</option>
              <option value="2">Femenino</option>
            </select>
          </div>
        </div>
        <div class="row mb-3">
          <div class="col">
            <label class="form-label fw-semibold">Contraseña</label>
            <input type="password" class="form-control" id="regPassword"
                   placeholder="Mínimo 6 caracteres">
          </div>
          <div class="col">
            <label class="form-label fw-semibold">Rol</label>
            <select class="form-select" id="regRole">
              <option value="">Cargando...</option>
            </select>
          </div>
        </div>
        <button class="btn btn-dark w-100 fw-semibold" id="btnRegisterUser">
          <i class="bi bi-check-lg me-1"></i>Registrar
        </button>
      </div>
    </div>
  </div>
</div>
