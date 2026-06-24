<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['level'] < 3) {
    echo '<div class="alert alert-danger">Sin autorización.</div>';
    exit;
}
?>

<!-- Filtros -->
<div class="d-flex gap-2 mb-3 flex-wrap">
    <input type="text" class="form-control" id="courseSearch"
           placeholder="Buscar por nombre" style="max-width:280px;">
    <select class="form-select" id="courseTypeFilter" style="max-width:180px;">
        <option value="">Todos los tipos</option>
        <option value="carrera">Carrera</option>
        <option value="curso">Curso</option>
    </select>
    <button class="btn btn-primary" id="btnCourseSearch">
        <i class="bi bi-search"></i>
    </button>
    <button class="btn btn-secondary" id="btnCourseReset">
        <i class="bi bi-x-lg"></i>
    </button>
    <button class="btn btn-success ms-auto" id="btnNewCourse">
        <i class="bi bi-plus-lg me-1"></i>Nuevo
    </button>
</div>

<!-- Tabla -->
<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Nombre</th>
                        <th>Tipo</th>
                        <th>Duración</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody id="coursesTableBody">
                    <tr><td colspan="4" class="text-center py-3">Cargando...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="coursesPagination" class="d-flex justify-content-center gap-2 mt-3"></div>
<div id="coursesAlert" class="mt-2"></div>

<!-- Modal crear / editar -->
<div class="modal fade" id="courseModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title" id="courseModalTitle">Nuevo curso</h5>
                <button type="button" class="btn-close btn-close-white"
                        data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="courseModalAlert"></div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nombre</label>
                    <input type="text" class="form-control" id="courseDescription"
                           placeholder="Ej: Ingeniería en Sistemas de Información">
                </div>
                <div class="row mb-3">
                    <div class="col">
                        <label class="form-label fw-semibold">Tipo</label>
                        <select class="form-select" id="courseType">
                            <option value="">— Seleccioná —</option>
                            <option value="carrera">Carrera</option>
                            <option value="curso">Curso</option>
                        </select>
                    </div>
                    <div class="col">
                        <label class="form-label fw-semibold">Duración</label>
                        <input type="text" class="form-control" id="courseDuration"
                               placeholder="Ej: 5 años, 80 horas">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Notas</label>
                    <textarea class="form-control" id="courseNotes" rows="3"
                              placeholder="Descripción adicional (opcional)"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary"
                        data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-success"
                        id="btnSaveCourse">Guardar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal eliminar -->
<div class="modal fade" id="deleteCourseModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Eliminar curso</h5>
                <button type="button" class="btn-close btn-close-white"
                        data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="deleteCourseBody"></div>
            <div class="modal-footer">
                <div id="deleteCourseAlert" class="me-auto"></div>
                <button type="button" class="btn btn-secondary"
                        data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger"
                        id="btnConfirmDeleteCourse">Eliminar</button>
            </div>
        </div>
    </div>
</div>
