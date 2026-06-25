<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['level'] < 2) {
    echo '<div class="alert alert-danger">Sin autorización.</div>';
    exit;
}
?>

<!-- Filtros -->
<div class="card shadow-sm mb-3">
  <div class="card-header bg-dark text-white fw-semibold">
    <i class="bi bi-funnel me-2"></i>Filtros
  </div>
  <div class="card-body">
    <div class="row g-3 align-items-end">
      <div class="col-md-3">
        <label class="form-label fw-semibold">Desde</label>
        <input type="date" class="form-control" id="filterFrom">
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold">Hasta</label>
        <input type="date" class="form-control" id="filterTo">
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold">Curso / Carrera</label>
        <select class="form-select" id="filterCourse">
          <option value="0">Todos</option>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold">Persona</label>
        <input type="text" class="form-control" id="filterSearch"
               placeholder="Nombre, apellido o DNI">
      </div>
      <div class="col-12 d-flex gap-2">
        <button class="btn btn-primary" id="btnGenerate">
          <i class="bi bi-search me-1"></i>Generar reporte
        </button>
        <button class="btn btn-secondary" id="btnClear">
          <i class="bi bi-x-lg me-1"></i>Limpiar
        </button>
        <button class="btn btn-success ms-auto disabled" id="btnCsv">
          <i class="bi bi-file-earmark-spreadsheet me-1"></i>Descargar CSV
        </button>
        <button class="btn btn-danger disabled" id="btnPrint">
          <i class="bi bi-printer me-1"></i>Imprimir
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Resultado -->
<div id="reportStatus" class="mb-2"></div>
<div id="reportContainer"></div>

<style>
  @media print {
    /* Ocultar todo */
    body > * { display: none !important; }

    /* Mostrar solo el contenido del reporte */
    #content { display: block !important; }
    #content > *:not(#reportContainer):not(#reportStatus) { display: none !important; }

    /* Estilos de la tabla para impresión */
    #reportContainer {
      display: block !important;
    }
    #reportTable table {
      width: 100%;
      border-collapse: collapse;
      font-size: 11px;
    }
    #reportTable th,
    #reportTable td {
      border: 1px solid #000 !important;
      padding: 4px 6px !important;
      color: #000 !important;
      background: none !important;
    }
    #reportTable thead th {
      background: #eee !important;
      font-weight: bold;
    }
    .badge {
      border: 1px solid #000;
      padding: 1px 4px;
      font-size: 10px;
      color: #000 !important;
      background: none !important;
    }
  }
</style>
