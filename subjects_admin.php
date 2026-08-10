<?php
if (session_status() === PHP_SESSION_NONE)
  session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['level'] < 2) {
  echo '<div class="alert alert-danger">Sin autorización.</div>';
  exit;
}
?>

<div class="row g-3">

  <!-- Panel izquierdo: cursos -->
  <div class="col-md-3">
    <div class="card shadow-sm h-100">
      <div class="card-header bg-dark text-white fw-semibold">
        <i class="bi bi-book me-2"></i>Cursos
      </div>
      <div class="card-body p-2">
        <input type="text" class="form-control form-control-sm mb-2" id="subjectCourseSearch"
          placeholder="Buscar curso...">
        <div id="subjectCourseList" style="max-height:65vh; overflow-y:auto;">
          <div class="text-center text-muted py-3 small">Cargando...</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Panel central: materias del curso -->
  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-header bg-dark text-white d-flex align-items-center">
        <span class="fw-semibold" id="subjectPanelTitle">
          <i class="bi bi-journal me-1"></i>Seleccioná un curso
        </span>
        <button class="btn btn-sm btn-success ms-auto d-none" id="btnNewSubject">
          <i class="bi bi-plus-lg"></i> Nueva
        </button>
      </div>
      <div class="card-body p-2">
        <div id="subjectList" style="max-height:65vh; overflow-y:auto;">
          <div class="text-center text-muted py-4 small">
            Seleccioná un curso para ver sus materias.
          </div>
        </div>
      </div>
    </div>
    <div id="subjectAlert" class="mt-2"></div>
  </div>

  <!-- Panel derecho: inscriptos en la materia -->
  <div class="col-md-5">
    <div class="card shadow-sm">
      <div class="card-header bg-dark text-white d-flex align-items-center">
        <span class="fw-semibold" id="subjectEnrollTitle">
          <i class="bi bi-people me-1"></i>Seleccioná una materia
        </span>
        <button class="btn btn-sm btn-success ms-auto d-none" id="btnEnrollSubject">
          <i class="bi bi-person-plus"></i> Inscribir
        </button>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-sm table-hover mb-0">
            <thead class="table-dark">
              <tr>
                <th>Apellido y nombre</th>
                <th>DNI</th>
                <th>Estado</th>
                <th class="text-center">Acciones</th>
              </tr>
            </thead>
            <tbody id="subjectEnrollBody">
              <tr>
                <td colspan="4" class="text-center py-4 text-muted small">
                  Seleccioná una materia.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div id="subjectEnrollAlert" class="mt-2"></div>
  </div>

</div>

<!-- Modal nueva/editar materia -->
<div class="modal fade" id="subjectModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title" id="subjectModalTitle">Nueva materia</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="subjectModalAlert"></div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="subjectName">
        </div>
        <div class="row mb-3">
          <div class="col">
            <label class="form-label fw-semibold">Año</label>
            <input type="number" class="form-control" id="subjectYear" min="1" max="10" placeholder="Ej: 1">
          </div>
          <div class="col">
            <label class="form-label fw-semibold">Cuatrimestre</label>
            <select class="form-select" id="subjectSemester">
              <option value="">— Opcional —</option>
              <option value="1">1° cuatrimestre</option>
              <option value="2">2° cuatrimestre</option>
            </select>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Descripción</label>
          <textarea class="form-control" id="subjectDesc" rows="2" placeholder="Descripción opcional"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-success" id="btnSaveSubject">Guardar</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal inscribir en materia -->
<div class="modal fade" id="enrollSubjectModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title" id="enrollSubjectTitle">Inscribir en materia</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="d-flex gap-2 mb-2">
          <button class="btn btn-sm btn-outline-dark ms-auto" id="btnSubjectSelectAll">
            Seleccionar todos
          </button>
          <button class="btn btn-sm btn-outline-secondary" id="btnSubjectDeselectAll">
            Deseleccionar todos
          </button>
        </div>
        <div style="max-height:360px; overflow-y:auto;">
          <table class="table table-sm table-hover table-bordered mb-0">
            <thead class="table-dark sticky-top">
              <tr>
                <th style="width:40px;" class="text-center">
                  <input type="checkbox" id="subjectChkAll">
                </th>
                <th>Apellido y nombre</th>
                <th>DNI</th>
              </tr>
            </thead>
            <tbody id="availableSubjectBody">
              <tr>
                <td colspan="3" class="text-center py-3">Cargando...</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="mt-2 text-muted small" id="subjectSelectedCount">0 seleccionados</div>
      </div>
      <div class="modal-footer">
        <div id="enrollSubjectAlert" class="me-auto"></div>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-success" id="btnConfirmSubjectEnroll">
          <i class="bi bi-check-lg me-1"></i>Inscribir
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Modal cambiar estado en materia -->
<div class="modal fade" id="subjectStatusModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title">Estado en materia</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="subjectEnrollId">
        <p class="fw-semibold mb-3" id="subjectStatusName"></p>
        <div class="mb-3">
          <label class="form-label fw-semibold">Estado</label>
          <select class="form-select" id="subjectStatusSelect">
            <option value="activo">Activo</option>
            <option value="aprobado">Aprobado</option>
            <option value="reprobado">Reprobado</option>
            <option value="abandonado">Abandonado</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Nota (opcional)</label>
          <input type="number" class="form-control" id="subjectGrade" min="0" max="10" step="0.01"
            placeholder="Ej: 7.50">
        </div>
      </div>
      <div class="modal-footer">
        <div id="subjectStatusAlert" class="me-auto"></div>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-primary" id="btnSaveSubjectStatus">Guardar</button>
      </div>
    </div>
  </div>
</div>

<script src="js/subjects_admin.js"></script>