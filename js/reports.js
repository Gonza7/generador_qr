document.addEventListener('pageloaded', async () => {
    if (!document.getElementById('btnGenerate')) return;

    const ctrl = 'ctrl/ctrl-reports.php';
    let reportData = [];

    // Cargar cursos en el filtro
    const data = await api.get(`${ctrl}?action=courses`);
    if (data.courses) {
        const sel = document.getElementById('filterCourse');
        data.courses.forEach(c => {
            sel.innerHTML += `<option value="${c.id}">[${c.type}] ${c.description}</option>`;
        });
    }

    const setDownloadButtons = (enabled) => {
        ['btnCsv', 'btnPrint'].forEach(id => {
            document.getElementById(id).classList.toggle('disabled', !enabled);
        });
    };

    // Generar reporte
    document.getElementById('btnGenerate').addEventListener('click', async () => {
        const from      = document.getElementById('filterFrom').value;
        const to        = document.getElementById('filterTo').value;
        const course_id = document.getElementById('filterCourse').value;
        const search    = document.getElementById('filterSearch').value.trim();

        let params = `?action=generate`;
        if (from)      params += `&date_from=${from}`;
        if (to)        params += `&date_to=${to}`;
        if (course_id && course_id !== '0') params += `&course_id=${course_id}`;
        if (search)    params += `&search=${encodeURIComponent(search)}`;

        document.getElementById('reportStatus').innerHTML =
            '<div class="alert alert-info py-2">Generando reporte...</div>';
        document.getElementById('reportContainer').innerHTML = '';
        setDownloadButtons(false);

        const data = await api.get(ctrl + params);

        if (data.error) {
            document.getElementById('reportStatus').innerHTML =
                `<div class="alert alert-danger py-2">${data.msg}</div>`;
            return;
        }

        reportData = data.results || [];

        if (!reportData.length) {
            document.getElementById('reportStatus').innerHTML =
                '<div class="alert alert-warning py-2">No se encontraron resultados.</div>';
            return;
        }

        document.getElementById('reportStatus').innerHTML =
            `<div class="alert alert-success py-2">Se encontraron <strong>${data.total}</strong> registro(s).</div>`;

        let table = `
            <div class="table-responsive" id="reportTable">
              <table class="table table-bordered table-striped table-sm">
                <thead class="table-dark">
                  <tr>
                    <th>#</th>
                    <th>DNI</th>
                    <th>Apellido</th>
                    <th>Nombre</th>
                    <th>Curso / Carrera</th>
                    <th>Tipo</th>
                    <th>Fecha</th>
                    <th>QR</th>
                  </tr>
                </thead>
                <tbody>`;

        reportData.forEach((r, i) => {
            const qr = r.has_qr === 'Sí'
                ? '<span class="badge bg-success">Sí</span>'
                : '<span class="badge bg-secondary">No</span>';
            table += `<tr>
                <td>${i + 1}</td>
                <td>${r.dni}</td>
                <td>${r.last_name}</td>
                <td>${r.first_name}</td>
                <td>${r.course}</td>
                <td><span class="badge bg-secondary">${r.course_type}</span></td>
                <td>${r.certification_date}</td>
                <td>${qr}</td>
            </tr>`;
        });

        table += `</tbody>
            <tfoot class="table-secondary">
              <tr><td colspan="8" class="text-end fw-bold">Total: ${data.total} registro(s)</td></tr>
            </tfoot>
          </table>
        </div>`;

        document.getElementById('reportContainer').innerHTML = table;
        setDownloadButtons(true);
    });

    // Limpiar filtros
    document.getElementById('btnClear').addEventListener('click', () => {
        ['filterFrom','filterTo','filterSearch'].forEach(id => {
            document.getElementById(id).value = '';
        });
        document.getElementById('filterCourse').value = '0';
        document.getElementById('reportStatus').innerHTML   = '';
        document.getElementById('reportContainer').innerHTML = '';
        setDownloadButtons(false);
        reportData = [];
    });

    // Descargar CSV
    document.getElementById('btnCsv').addEventListener('click', () => {
        if (!reportData.length) return;

        const headers = ['#','DNI','Apellido','Nombre','Curso/Carrera','Tipo','Fecha','QR'];
        const rows    = reportData.map((r, i) => [
            i + 1, r.dni, r.last_name, r.first_name,
            `"${r.course.replace(/"/g, '""')}"`,
            r.course_type, r.certification_date, r.has_qr
        ]);

        const csv  = [headers, ...rows].map(r => r.join(',')).join('\n');
        const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
        const url  = URL.createObjectURL(blob);
        const a    = document.createElement('a');
        a.href     = url;
        a.download = `reporte_${new Date().toISOString().slice(0,10)}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    });

    // Imprimir
    document.getElementById('btnPrint').addEventListener('click', () => {
        if (reportData.length) window.print();
    });
});