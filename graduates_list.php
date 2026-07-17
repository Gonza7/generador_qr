<?php
if (session_status() === PHP_SESSION_NONE)
  session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['level'] < 99) {
  echo '<div class="alert alert-danger">Esta sección no está disponible.</div>';
  exit;
}
?>

<div class="d-flex gap-2 mb-3">
  <input type="text" class="form-control" id="graduateSearch" placeholder="Buscar por nombre, apellido o DNI"
    style="max-width:340px;">
  <button class="btn btn-primary" id="btnGraduateSearch">
    <i class="bi bi-search"></i>
  </button>
  <button class="btn btn-secondary" id="btnGraduateReset">
    <i class="bi bi-x-lg"></i>
  </button>
  <button class="btn btn-success ms-auto" id="btnGoRegisterPerson">
    <i class="bi bi-person-plus me-1"></i>Nueva persona
  </button>
  <button class="btn btn-primary" id="btnBulkCert">
    <i class="bi bi-award me-1"></i>Asignación masiva
  </button>
</div>

<div class="card shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-striped table-hover mb-0">
        <thead class="table-dark">
          <tr>
            <th>Apellido y nombre</th>
            <th>DNI</th>
            <th class="text-center">Certificaciones</th>
            <th class="text-center">Acciones</th>
          </tr>
        </thead>
        <tbody id="graduatesTableBody">
          <tr>
            <td colspan="4" class="text-center py-3">Cargando...</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div id="graduatesPagination" class="d-flex justify-content-center gap-2 mt-3"></div>
<div id="graduatesAlert" class="mt-2"></div>

<!-- Modal certificaciones de una persona -->
<div class="modal fade" id="certsModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title" id="certsModalTitle">Certificaciones</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="certsAlert" class="mb-3"></div>

        <!-- Asignar nueva certificación -->
        <div class="card mb-3 border-success">
          <div class="card-header bg-success text-white fw-semibold">
            <i class="bi bi-plus-lg me-1"></i>Asignar certificación
          </div>
          <div class="card-body">
            <div class="row g-2 align-items-end">
              <div class="col-md-6">
                <label class="form-label fw-semibold">Curso / Carrera</label>
                <select class="form-select" id="certCourse">
                  <option value="">Cargando...</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold">Fecha de certificación</label>
                <input type="date" class="form-control" id="certDate">
              </div>
              <div class="col-md-2">
                <button class="btn btn-success w-100" id="btnAddCert">
                  <i class="bi bi-check-lg"></i>
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Listado de certificaciones existentes -->
        <table class="table table-bordered table-sm mb-0">
          <thead class="table-secondary">
            <tr>
              <th>Curso / Carrera</th>
              <th>Tipo</th>
              <th>Fecha</th>
              <th>QR</th>
              <th class="text-center">Eliminar</th>
            </tr>
          </thead>
          <tbody id="certsTableBody">
            <tr>
              <td colspan="5" class="text-center py-2 text-muted">Sin certificaciones.</td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal ver QR -->
<div class="modal fade" id="qrModal" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title">Código QR</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center" id="qrModalBody"></div>
      <div class="modal-footer">
        <a href="#" class="btn btn-success" id="btnDownloadQr" download>
          <i class="bi bi-download me-1"></i>Descargar
        </a>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal eliminar persona -->
<div class="modal fade" id="deletePersonModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title">Eliminar persona</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="deletePersonBody"></div>
      <div class="modal-footer">
        <div id="deletePersonAlert" class="me-auto"></div>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-danger" id="btnConfirmDeletePerson">Eliminar</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal asignación masiva -->
<div class="modal fade" id="bulkCertModal" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title">Asignación masiva de certificaciones</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">

        <!-- Curso y fecha -->
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label fw-semibold">Curso / Carrera</label>
            <select class="form-select" id="bulkCourse">
              <option value="">Cargando...</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Fecha de certificación</label>
            <input type="date" class="form-control" id="bulkDate">
          </div>
          <div class="col-md-2 d-flex align-items-end">
            <span class="text-muted small" id="bulkSelectedCount">0 seleccionadas</span>
          </div>
        </div>

        <!-- Buscador dentro del modal -->
        <div class="d-flex gap-2 mb-2">
          <input type="text" class="form-control form-control-sm" id="bulkSearch" placeholder="Filtrar personas..."
            style="max-width:300px;">
          <button class="btn btn-sm btn-outline-primary" id="btnBulkSearch">
            <i class="bi bi-search"></i>
          </button>
          <button class="btn btn-sm btn-outline-secondary" id="btnBulkReset">
            <i class="bi bi-x-lg"></i>
          </button>
          <button class="btn btn-sm btn-outline-dark ms-auto" id="btnSelectAll">
            Seleccionar todos
          </button>
          <button class="btn btn-sm btn-outline-secondary" id="btnDeselectAll">
            Deseleccionar todos
          </button>
        </div>

        <!-- Tabla de personas -->
        <div style="max-height:360px; overflow-y:auto;">
          <table class="table table-sm table-hover table-bordered mb-0">
            <thead class="table-dark sticky-top">
              <tr>
                <th style="width:40px;" class="text-center">
                  <input type="checkbox" id="chkAll">
                </th>
                <th>Apellido y nombre</th>
                <th>DNI</th>
              </tr>
            </thead>
            <tbody id="bulkTableBody">
              <tr>
                <td colspan="3" class="text-center py-3">Cargando...</td>
              </tr>
            </tbody>
          </table>
        </div>

      </div>
      <div class="modal-footer">
        <div id="bulkAlert" class="me-auto"></div>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-success" id="btnConfirmBulk">
          <i class="bi bi-check-lg me-1"></i>Confirmar asignación
        </button>
      </div>
    </div>
  </div>
</div>
<script src="js/graduates.js"></script>