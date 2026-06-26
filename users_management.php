<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['level'] < 3) {
    echo '<div class="alert alert-danger">Sin autorización.</div>';
    exit;
}
?>

<!-- Buscador -->
<div class="d-flex gap-2 mb-3">
  <input type="text" class="form-control" id="userSearch"
         placeholder="Buscar por nombre, apellido o DNI" style="max-width:340px;">
  <button class="btn btn-primary" id="btnUserSearch">
    <i class="bi bi-search"></i>
  </button>
  <button class="btn btn-secondary" id="btnUserReset">
    <i class="bi bi-x-lg"></i>
  </button>
  <button class="btn btn-success ms-auto" id="btnGoRegisterUser">
    <i class="bi bi-person-plus me-1"></i>Nuevo usuario
  </button>
</div>

<!-- Tabla -->
<div class="card shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-striped table-hover mb-0">
        <thead class="table-dark">
          <tr>
            <th>Alias</th>
            <th>Nombre</th>
            <th>Apellido</th>
            <th>DNI</th>
            <th>Sexo</th>
            <th>Rol</th>
            <th class="text-center">Acciones</th>
          </tr>
        </thead>
        <tbody id="usersTableBody">
          <tr><td colspan="7" class="text-center py-3">Cargando...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Paginación -->
<div id="usersPagination" class="d-flex justify-content-center gap-2 mt-3"></div>
<div id="managementAlert" class="mt-2"></div>

<!-- Modal gestión -->
<div class="modal fade" id="userModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title">Gestionar usuario</h5>
        <button type="button" class="btn-close btn-close-white"
                data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="userModalBody"></div>
      <div class="modal-footer">
        <div id="userModalAlert" class="me-auto"></div>
        <button type="button" class="btn btn-secondary"
                data-bs-dismiss="modal">Cerrar</button>
        <button type="button" class="btn btn-success" id="btnSaveData">
          Guardar datos
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal eliminar -->
<div class="modal fade" id="deleteUserModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title">Eliminar usuario</h5>
        <button type="button" class="btn-close btn-close-white"
                data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="deleteUserBody"></div>
      <div class="modal-footer">
        <div id="deleteUserAlert" class="me-auto"></div>
        <button type="button" class="btn btn-secondary"
                data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-danger" id="btnConfirmDelete">
          Eliminar
        </button>
      </div>
    </div>
  </div>
</div>
