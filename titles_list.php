<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['level'] < 3) {
    echo '<div class="alert alert-danger">Sin autorización.</div>';
    exit;
}
?>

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

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Nombre</th>
                        <th>Tipo</th>
                        <th>Duración</th>
                        <th>Inscripciones</th>
                        <th>Clases</th>
                        <th>Límite</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody id="coursesTableBody">
                    <tr><td colspan="7" class="text-center py-3">Cargando...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="coursesPagination" class="mt-3"></div>
<div id="coursesAlert" class="mt-2"></div>

<!-- Modal crear / editar -->
<div class="modal fade" id="courseModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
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
                           placeholder="Ej: Diplomatura en Redes Informáticas">
                </div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Tipo</label>
                        <select class="form-select" id="courseType">
                            <option value="">— Seleccioná —</option>
                            <option value="carrera">Carrera</option>
                            <option value="curso">Curso</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Duración</label>
                        <input type="text" class="form-control" id="courseDuration"
                               placeholder="Ej: 6 meses, 80 horas">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Límite de inscripciones</label>
                        <input type="number" class="form-control" id="courseLimit"
                               min="0" placeholder="Sin límite">
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Apertura de inscripciones</label>
                        <input type="date" class="form-control" id="courseEnrollStart">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Cierre de inscripciones</label>
                        <input type="date" class="form-control" id="courseEnrollEnd">
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Inicio de clases</label>
                        <input type="date" class="form-control" id="courseClassStart">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Fin de clases</label>
                        <input type="date" class="form-control" id="courseClassEnd">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Notas</label>
                    <textarea class="form-control" id="courseNotes" rows="2"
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

<script src="js/courses.js"></script>