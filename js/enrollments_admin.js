document.addEventListener('pageloaded', () => {
    if (!document.getElementById('enrollTableBody')) return;

    const ctrl        = 'ctrl/ctrl-enrollment.php';
    const ctrlCourses = 'ctrl/ctrl-courses.php';
    const ctrlGrad    = 'ctrl/ctrl-graduates.php';
    const statusModal = new bootstrap.Modal(document.getElementById('statusModal'));
    const manualModal = new bootstrap.Modal(document.getElementById('manualEnrollModal'));
    const detailModal = new bootstrap.Modal(document.getElementById('detailModal'));

    let selectedCourseId = null;
    let currentPage      = 0;
    let searchTerm       = '';
    let statusFilter     = '';
    let rowsPerPage      = 10;

    const statusBadge = (s) => {
        const map = {
            preinscripto:  'bg-secondary',
            pago_pendiente:'bg-warning text-dark',
            regular:       'bg-success',
            abandono:      'bg-danger',
            finalizado:    'bg-primary'
        };
        const labels = {
            preinscripto:  'Preinscripto',
            pago_pendiente:'Pago pendiente',
            regular:       'Regular',
            abandono:      'Abandono',
            finalizado:    'Finalizado'
        };
        return `<span class="badge ${map[s] || 'bg-secondary'}">${labels[s] || s}</span>`;
    };

    // ── Cargar lista de cursos ────────────────────────────────
    const loadCourseList = async (filter = '') => {
        const data = await api.get(`${ctrlCourses}?action=list&page=0&limit=100&s=${encodeURIComponent(filter)}`);
        const list = document.getElementById('courseFilterList');

        if (!data.courses?.length) {
            list.innerHTML = '<div class="text-muted small text-center py-2">Sin resultados.</div>';
            return;
        }

        list.innerHTML = data.courses.map(c => `
            <div class="course-item p-2 rounded mb-1 cursor-pointer ${selectedCourseId == c.id ? 'bg-primary text-white' : ''}"
                 data-id="${c.id}" style="cursor:pointer;">
                <div class="fw-semibold small">${c.description}</div>
                <div class="small ${selectedCourseId == c.id ? 'text-white-50' : 'text-muted'}">
                    ${c.type}${c.duration ? ' · ' + c.duration : ''}
                </div>
            </div>`).join('');

        document.querySelectorAll('.course-item').forEach(item => {
            item.addEventListener('click', () => {
                selectedCourseId = parseInt(item.dataset.id);
                searchTerm       = '';
                statusFilter     = '';
                document.getElementById('enrollSearch').value       = '';
                document.getElementById('enrollStatusFilter').value = '';
                loadCourseList(document.getElementById('courseFilterSearch').value);
                loadEnrollments(0);
                document.getElementById('enrollPanelActions').style.display = '';
                document.getElementById('enrollFilters').style.display      = '';
            });
        });
    };

    document.getElementById('courseFilterSearch').addEventListener('input', function () {
        loadCourseList(this.value.trim());
    });

    // ── Paginación ────────────────────────────────────────────
    const renderPagination = (total) => {
        const pages = Math.ceil(total / rowsPerPage);
        const pag   = document.getElementById('enrollPagination');
        if (!pag) return;

        pag.innerHTML = `
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <select class="form-select form-select-sm" id="enrollRowsSelect" style="width:auto;">
                    <option value="10"  ${rowsPerPage===10  ?'selected':''}>10 filas</option>
                    <option value="20"  ${rowsPerPage===20  ?'selected':''}>20 filas</option>
                    <option value="50"  ${rowsPerPage===50  ?'selected':''}>50 filas</option>
                    <option value="100" ${rowsPerPage===100 ?'selected':''}>100 filas</option>
                </select>
                <button class="btn btn-sm btn-outline-dark" id="btnEnrollPrev" ${currentPage===0?'disabled':''}>
                    <i class="bi bi-chevron-left"></i> Anterior
                </button>
                <span class="text-muted small">Página ${currentPage+1} de ${pages||1}</span>
                <button class="btn btn-sm btn-outline-dark" id="btnEnrollNext" ${currentPage>=pages-1?'disabled':''}>
                    Siguiente <i class="bi bi-chevron-right"></i>
                </button>
                <span class="text-muted small ms-2">${total} inscripto(s)</span>
            </div>`;

        document.getElementById('btnEnrollPrev')?.addEventListener('click', () => loadEnrollments(currentPage - 1));
        document.getElementById('btnEnrollNext')?.addEventListener('click', () => loadEnrollments(currentPage + 1));
        document.getElementById('enrollRowsSelect')?.addEventListener('change', function () {
            rowsPerPage = parseInt(this.value);
            loadEnrollments(0);
        });
    };

    // ── Cargar inscriptos ─────────────────────────────────────
    const loadEnrollments = async (page = 0) => {
        if (!selectedCourseId) return;
        currentPage = page;

        const params = `?action=list&course_id=${selectedCourseId}&page=${page}&limit=${rowsPerPage}` +
                       `&s=${encodeURIComponent(searchTerm)}&status=${encodeURIComponent(statusFilter)}`;
        const data   = await api.get(ctrl + params);
        const tbody  = document.getElementById('enrollTableBody');

        const courseItem = document.querySelector(`.course-item[data-id="${selectedCourseId}"]`);
        if (courseItem) {
            document.getElementById('enrollPanelTitle').innerHTML =
                `<i class="bi bi-people me-1"></i>${courseItem.querySelector('.fw-semibold').textContent}`;
        }

        if (!data.enrollments?.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-3 text-muted">Sin inscriptos.</td></tr>';
            document.getElementById('enrollPagination').innerHTML = '';
            return;
        }

        tbody.innerHTML = data.enrollments.map(e => `
            <tr>
                <td>${e.last_name}, ${e.first_name}</td>
                <td>${e.dni}</td>
                <td><small>${e.email}</small></td>
                <td><small>${e.phone || '—'}</small></td>
                <td>${statusBadge(e.status)}</td>
                <td class="text-center">
                    <button class="btn btn-sm btn-outline-secondary me-1 btnDetail"
                            data-e='${JSON.stringify(e)}' title="Ver detalle">
                        <i class="bi bi-eye"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-warning me-1 btnChangeStatus"
                            data-id="${e.enrollment_id}"
                            data-name="${e.last_name}, ${e.first_name}"
                            data-status="${e.status}" title="Cambiar estado">
                        <i class="bi bi-arrow-repeat"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-info me-1 btnResetStudentPass"
                            data-person="${e.person_id}"
                            data-name="${e.last_name}, ${e.first_name}"
                            title="Resetear contraseña del portal">
                        <i class="bi bi-key"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger btnDeleteEnroll"
                            data-id="${e.enrollment_id}" title="Eliminar">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            </tr>`).join('');

        renderPagination(data.total);
    };

    // ── Eventos tabla ─────────────────────────────────────────
    document.getElementById('enrollTableBody').addEventListener('click', async (e) => {

        const btnDetail = e.target.closest('.btnDetail');
        if (btnDetail) {
            const en = JSON.parse(btnDetail.dataset.e);
            document.getElementById('detailBody').innerHTML = `
                <table class="table table-bordered table-sm mb-0">
                    <tr><th>Apellido y nombre</th><td>${en.last_name}, ${en.first_name}</td></tr>
                    <tr><th>DNI</th><td>${en.dni}</td></tr>
                    <tr><th>Email</th><td>${en.email}</td></tr>
                    <tr><th>Teléfono</th><td>${en.phone || '—'}</td></tr>
                    <tr><th>Domicilio</th><td>${en.address || '—'}</td></tr>
                    <tr><th>Estado</th><td>${statusBadge(en.status)}</td></tr>
                    <tr><th>Fecha inscripción</th><td>${en.enrollment_date}</td></tr>
                </table>`;
            detailModal.show();
        }

        const btnStatus = e.target.closest('.btnChangeStatus');
        if (btnStatus) {
            document.getElementById('statusEnrollId').value       = btnStatus.dataset.id;
            document.getElementById('statusPersonName').textContent = btnStatus.dataset.name;
            document.getElementById('statusSelect').value          = btnStatus.dataset.status;
            document.getElementById('statusAlert').innerHTML       = '';
            statusModal.show();
        }

        const btnReset = e.target.closest('.btnResetStudentPass');
        if (btnReset) {
            if (!confirm(`¿Resetear la contraseña de ${btnReset.dataset.name}?`)) return;
            const data = await api.put(`${ctrl}?action=reset_student_pass`,
                { person_id: parseInt(btnReset.dataset.person) });
            if (data.error) {
                showAlert('enrollAlert', true, data.msg);
            } else {
                showAlert('enrollAlert', false,
                    `Contraseña reseteada. Nueva contraseña temporal de <strong>${btnReset.dataset.name}</strong>: <strong>${data.temp_pass}</strong>
                     <br><small>Comunicásela al alumno para que pueda acceder al portal.</small>`,
                    true
                );
            }
        }

        const btnDel = e.target.closest('.btnDeleteEnroll');
        if (btnDel) {
            if (!confirm('¿Eliminar esta inscripción?')) return;
            const data = await api.put(`${ctrl}?action=delete`,
                { enrollment_id: parseInt(btnDel.dataset.id) });
            showAlert('enrollAlert', data.error, data.msg);
            if (!data.error) loadEnrollments(currentPage);
        }
    });

    // ── Guardar estado ────────────────────────────────────────
    document.getElementById('btnSaveStatus').addEventListener('click', async () => {
        const data = await api.put(`${ctrl}?action=update_status`, {
            enrollment_id: parseInt(document.getElementById('statusEnrollId').value),
            status:        document.getElementById('statusSelect').value
        });

        if (!data.error && data.temp_pass) {
            showAlert('statusAlert', false,
                `Estado actualizado. Contraseña temporal del alumno: <strong>${data.temp_pass}</strong>
                 <br><small>Comunicásela al alumno para que pueda acceder al portal.</small>`,
                true
            );
        } else {
            showAlert('statusAlert', data.error, data.msg);
        }

        if (!data.error) {
            if (!data.temp_pass) {
                setTimeout(() => { statusModal.hide(); loadEnrollments(currentPage); }, 800);
            } else {
                loadEnrollments(currentPage);
            }
        }
    });

    // ── Matricular manualmente (masivo) ───────────────────────
    let manualPeople = [];

    const loadManualPeople = async (search = '') => {
        const data = await api.get(
            `${ctrlGrad}?action=list&page=0&limit=500&s=${encodeURIComponent(search)}`
        );
        manualPeople = data.people || [];
        renderManualTable();
    };

    const renderManualTable = () => {
        const checked = getManualChecked();
        const tbody   = document.getElementById('manualTableBody');

        if (!manualPeople.length) {
            tbody.innerHTML = '<tr><td colspan="3" class="text-center py-3 text-muted">Sin resultados.</td></tr>';
            return;
        }

        tbody.innerHTML = manualPeople.map(p => `
            <tr>
                <td class="text-center">
                    <input type="checkbox" class="manualChk" value="${p.person_id}"
                           ${checked.has(String(p.person_id)) ? 'checked' : ''}>
                </td>
                <td>${p.last_name}, ${p.first_name}</td>
                <td>${p.dni}</td>
            </tr>`).join('');

        updateManualCount();
    };

    const getManualChecked = () => {
        const ids = new Set();
        document.querySelectorAll('.manualChk:checked').forEach(c => ids.add(c.value));
        return ids;
    };

    const updateManualCount = () => {
        const n = document.querySelectorAll('.manualChk:checked').length;
        document.getElementById('manualSelectedCount').textContent = `${n} seleccionada(s)`;
    };

    document.getElementById('btnManualEnroll')?.addEventListener('click', async () => {
        document.getElementById('manualEnrollAlert').innerHTML = '';
        document.getElementById('manualSearch').value          = '';
        document.getElementById('manualChkAll').checked        = false;
        await loadManualPeople();
        manualModal.show();
    });

    document.getElementById('manualTableBody')?.addEventListener('change', e => {
        if (e.target.classList.contains('manualChk')) updateManualCount();
    });

    document.getElementById('manualChkAll')?.addEventListener('change', function () {
        document.querySelectorAll('.manualChk').forEach(c => c.checked = this.checked);
        updateManualCount();
    });

    document.getElementById('btnManualSelectAll')?.addEventListener('click', () => {
        document.querySelectorAll('.manualChk').forEach(c => c.checked = true);
        document.getElementById('manualChkAll').checked = true;
        updateManualCount();
    });

    document.getElementById('btnManualDeselectAll')?.addEventListener('click', () => {
        document.querySelectorAll('.manualChk').forEach(c => c.checked = false);
        document.getElementById('manualChkAll').checked = false;
        updateManualCount();
    });

    document.getElementById('btnManualSearch')?.addEventListener('click', async () => {
        await loadManualPeople(document.getElementById('manualSearch').value.trim());
    });

    document.getElementById('btnManualSearchReset')?.addEventListener('click', async () => {
        document.getElementById('manualSearch').value = '';
        await loadManualPeople();
    });

    document.getElementById('manualSearch')?.addEventListener('keydown', e => {
        if (e.key === 'Enter') document.getElementById('btnManualSearch').click();
    });

    document.getElementById('btnConfirmManual')?.addEventListener('click', async () => {
        const person_ids = [...getManualChecked()].map(Number);
        if (!person_ids.length) {
            showAlert('manualEnrollAlert', true, 'Seleccioná al menos una persona.');
            return;
        }
        document.getElementById('btnConfirmManual').disabled = true;
        const data = await api.post(`${ctrl}?action=bulk_enroll`, {
            person_ids,
            course_id: selectedCourseId,
            role_id:   parseInt(document.getElementById('manualRole').value),
            status:    document.getElementById('manualStatus').value
        });
        showAlert('manualEnrollAlert', data.error, data.msg, true);
        document.getElementById('btnConfirmManual').disabled = false;
        if (!data.error) {
            setTimeout(() => { manualModal.hide(); loadEnrollments(currentPage); }, 1000);
        }
    });

    // ── Búsqueda ──────────────────────────────────────────────
    document.getElementById('btnEnrollSearch').addEventListener('click', () => {
        searchTerm   = document.getElementById('enrollSearch').value.trim();
        statusFilter = document.getElementById('enrollStatusFilter').value;
        loadEnrollments(0);
    });
    document.getElementById('btnEnrollReset').addEventListener('click', () => {
        searchTerm   = '';
        statusFilter = '';
        document.getElementById('enrollSearch').value       = '';
        document.getElementById('enrollStatusFilter').value = '';
        loadEnrollments(0);
    });
    document.getElementById('enrollSearch').addEventListener('keydown', e => {
        if (e.key === 'Enter') document.getElementById('btnEnrollSearch').click();
    });

    loadCourseList();
});