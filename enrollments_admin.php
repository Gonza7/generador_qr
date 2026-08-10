<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['level'] < 2) {
    echo '<div class="alert alert-danger">Sin autorización.</div>';
    exit;
}
$isSuperAdmin = $_SESSION['level'] >= 3;
?>

<div class="row g-3">

  <!-- Panel izquierdo: selector de curso -->
  <div class="col-md-4">
    <div class="card shadow-sm h-100">
      <div class="card-header bg-dark text-white fw-semibold">
        <i class="bi bi-book me-2"></i>Cursos
      </div>
      <div class="card-body p-2">
        <input type="text" class="form-control form-control-sm mb-2"
               id="courseFilterSearch" placeholder="Buscar curso...">
        <div id="courseFilterList" style="max-height:65vh; overflow-y:auto;">
          <div class="text-center text-muted py-3 small">Cargando...</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Panel derecho: inscriptos del curso seleccionado -->
  <div class="col-md-8">
    <div class="card shadow-sm">
      <div class="card-header bg-dark text-white d-flex align-items-center gap-2">
        <span class="fw-semibold" id="enrollPanelTitle">
          <i class="bi bi-people me-1"></i>Seleccioná un curso
        </span>
        <div class="ms-auto d-flex gap-2" id="enrollPanelActions" style="display:none!important">
          <?php if ($isSuperAdmin): ?>
          <button class="btn btn-sm btn-success" id="btnManualEnroll">
            <i class="bi bi-person-plus me-1"></i>Matricular
          </button>
          <?php endif; ?>
        </div>
      </div>
      <div class="card-body p-2">

        <!-- Filtros -->
        <div class="d-flex gap-2 mb-2 flex-wrap" id="enrollFilters" style="display:none!important">
          <input type="text" class="form-control form-control-sm" id="enrollSearch"
                 placeholder="Buscar por nombre o DNI" style="max-width:240px;">
          <select class="form-select form-select-sm" id="enrollStatusFilter" style="max-width:180px;">
            <option value="">Todos los estados</option>
            <option value="preinscripto">Preinscripto</option>
            <option value="pago_pendiente">Pago pendiente</option>
            <option value="regular">Regular</option>
            <option value="abandono">Abandono</option>
            <option value="finalizado">Finalizado</option>
          </select>
          <button class="btn btn-sm btn-primary" id="btnEnrollSearch">
            <i class="bi bi-search"></i>
          </button>
          <button class="btn btn-sm btn-secondary" id="btnEnrollReset">
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <!-- Tabla -->
        <div class="table-responsive">
          <table class="table table-sm table-striped table-hover mb-0">
            <thead class="table-dark">
              <tr>
                <th>Apellido y nombre</th>
                <th>DNI</th>
                <th>Email</th>
                <th>Teléfono</th>
                <th>Estado</th>
                <th class="text-center">Acciones</th>
              </tr>
            </thead>
            <tbody id="enrollTableBody">
              <tr><td colspan="7" class="text-center py-4 text-muted">
                Seleccioná un curso para ver sus inscriptos.
              </td></tr>
            </tbody>
          </table>
        </div>
        <div id="enrollPagination" class="mt-2"></div>
        <div id="enrollAlert" class="mt-2"></div>
      </div>
    </div>
  </div>

</div>

<!-- Modal cambiar estado -->
<div class="modal fade" id="statusModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title">Cambiar estado</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="statusEnrollId">
        <p class="fw-semibold mb-3" id="statusPersonName"></p>
        <label class="form-label fw-semibold">Nuevo estado</label>
        <select class="form-select" id="statusSelect">
          <option value="preinscripto">Preinscripto</option>
          <option value="pago_pendiente">Pago pendiente</option>
          <option value="regular">Regular</option>
          <option value="abandono">Abandono</option>
          <option value="finalizado">Finalizado</option>
        </select>
      </div>
      <div class="modal-footer">
        <div id="statusAlert" class="me-auto"></div>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-primary" id="btnSaveStatus">Guardar</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal matricular manualmente -->
<!-- Modal matricular manualmente -->
<div class="modal fade" id="manualEnrollModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title">Matricular personas</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row mb-3">
          <div class="col-md-4">
            <label class="form-label fw-semibold">Rol</label>
            <select class="form-select" id="manualRole">
              <option value="1">Alumno</option>
              <option value="2">Profesor</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Estado inicial</label>
            <select class="form-select" id="manualStatus">
              <option value="regular">Regular</option>
              <option value="preinscripto">Preinscripto</option>
              <option value="pago_pendiente">Pago pendiente</option>
            </select>
          </div>
        </div>
        <hr>
        <p class="fw-semibold mb-2">Seleccioná las personas a matricular</p>
        <div class="d-flex gap-2 mb-2">
          <input type="text" class="form-control form-control-sm" id="manualSearch"
                 placeholder="Buscar por nombre o DNI" style="max-width:280px;">
          <button class="btn btn-sm btn-primary" id="btnManualSearch">
            <i class="bi bi-search"></i>
          </button>
          <button class="btn btn-sm btn-secondary" id="btnManualSearchReset">
            <i class="bi bi-x-lg"></i>
          </button>
          <button class="btn btn-sm btn-outline-dark ms-auto" id="btnManualSelectAll">
            Seleccionar todos
          </button>
          <button class="btn btn-sm btn-outline-secondary" id="btnManualDeselectAll">
            Deseleccionar todos
          </button>
        </div>
        <div style="max-height:340px; overflow-y:auto;">
          <table class="table table-sm table-hover table-bordered mb-0">
            <thead class="table-dark sticky-top">
              <tr>
                <th style="width:40px;" class="text-center">
                  <input type="checkbox" id="manualChkAll">
                </th>
                <th>Apellido y nombre</th>
                <th>DNI</th>
              </tr>
            </thead>
            <tbody id="manualTableBody">
              <tr><td colspan="3" class="text-center py-3">Cargando...</td></tr>
            </tbody>
          </table>
        </div>
        <div class="mt-2 text-muted small" id="manualSelectedCount">0 seleccionadas</div>
      </div>
      <div class="modal-footer">
        <div id="manualEnrollAlert" class="me-auto"></div>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-success" id="btnConfirmManual">
          <i class="bi bi-check-lg me-1"></i>Matricular seleccionados
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal ver detalle -->
<div class="modal fade" id="detailModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title">Detalle del inscripto</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="detailBody"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<script src="js/enrollments_admin.js"></script>