document.addEventListener('pageloaded', () => {
    if (!document.getElementById('coursesTableBody')) return;
    const ctrl        = 'ctrl/ctrl-courses.php';
    const courseModal  = new bootstrap.Modal(document.getElementById('courseModal'));
    const deleteModal  = new bootstrap.Modal(document.getElementById('deleteCourseModal'));
    let currentPage   = 0;
    let searchTerm    = '';
    let typeFilter    = '';
    let editId        = null;
    let rowsPerPage   = 10;

    const typeBadge = (type) => {
        const cls = type === 'carrera' ? 'bg-primary' : 'bg-success';
        return `<span class="badge ${cls}">${type}</span>`;
    };

    const formatDate = (d) => d ? d.split('-').reverse().join('/') : '—';

    const renderPagination = (total) => {
        const pages = Math.ceil(total / rowsPerPage);
        const pag   = document.getElementById('coursesPagination');
        if (!pag) return;

        pag.innerHTML = `
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <select class="form-select form-select-sm" id="rowsPerPageSelect" style="width:auto;">
                    <option value="10"  ${rowsPerPage === 10  ? 'selected' : ''}>10 filas</option>
                    <option value="20"  ${rowsPerPage === 20  ? 'selected' : ''}>20 filas</option>
                    <option value="50"  ${rowsPerPage === 50  ? 'selected' : ''}>50 filas</option>
                    <option value="100" ${rowsPerPage === 100 ? 'selected' : ''}>100 filas</option>
                </select>
                <button class="btn btn-sm btn-outline-dark" id="btnPrevPage" ${currentPage === 0 ? 'disabled' : ''}>
                    <i class="bi bi-chevron-left"></i> Anterior
                </button>
                <span class="text-muted small">Página ${currentPage + 1} de ${pages || 1}</span>
                <button class="btn btn-sm btn-outline-dark" id="btnNextPage" ${currentPage >= pages - 1 ? 'disabled' : ''}>
                    Siguiente <i class="bi bi-chevron-right"></i>
                </button>
                <span class="text-muted small ms-2">${total} registro(s)</span>
            </div>`;

        document.getElementById('btnPrevPage')?.addEventListener('click', () => loadCourses(currentPage - 1));
        document.getElementById('btnNextPage')?.addEventListener('click', () => loadCourses(currentPage + 1));
        document.getElementById('rowsPerPageSelect')?.addEventListener('change', function () {
            rowsPerPage = parseInt(this.value);
            loadCourses(0);
        });
    };

    const loadCourses = async (page = 0) => {
        currentPage = page;
        const params = `?action=list&page=${page}&s=${encodeURIComponent(searchTerm)}&type=${typeFilter}&limit=${rowsPerPage}`;
        const data   = await api.get(ctrl + params);
        const tbody  = document.getElementById('coursesTableBody');

        if (!data.courses?.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-3 text-muted">Sin resultados.</td></tr>';
            document.getElementById('coursesPagination').innerHTML = '';
            return;
        }

        tbody.innerHTML = data.courses.map(c => `
            <tr>
                <td>${c.description}</td>
                <td>${typeBadge(c.type)}</td>
                <td>${c.duration || '<span class="text-muted">—</span>'}</td>
                <td>
                    <span class="text-muted small">
                        ${formatDate(c.enrollment_start)} → ${formatDate(c.enrollment_end)}
                    </span>
                </td>
                <td>
                    <span class="text-muted small">
                        ${formatDate(c.class_start)} → ${formatDate(c.class_end)}
                    </span>
                </td>
                <td>${c.enrollment_limit ? c.enrollment_limit : '<span class="text-muted">Sin límite</span>'}</td>
                <td class="text-center">
                    <button class="btn btn-sm btn-outline-primary me-1 btnEditCourse" data-id="${c.id}">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger btnDeleteCourse" data-id="${c.id}">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            </tr>`).join('');

        renderPagination(data.total);
    };

    const clearForm = () => {
        ['courseDescription','courseDuration','courseNotes',
         'courseEnrollStart','courseEnrollEnd','courseClassStart',
         'courseClassEnd'].forEach(id => {
            document.getElementById(id).value = '';
        });
        document.getElementById('courseType').value         = '';
        document.getElementById('courseLimit').value        = '';
        document.getElementById('courseModalAlert').innerHTML = '';
    };

    const fillForm = (c) => {
        document.getElementById('courseDescription').value  = c.description    || '';
        document.getElementById('courseType').value         = c.type           || '';
        document.getElementById('courseDuration').value     = c.duration       || '';
        document.getElementById('courseNotes').value        = c.notes          || '';
        document.getElementById('courseEnrollStart').value  = c.enrollment_start || '';
        document.getElementById('courseEnrollEnd').value    = c.enrollment_end   || '';
        document.getElementById('courseClassStart').value   = c.class_start      || '';
        document.getElementById('courseClassEnd').value     = c.class_end        || '';
        document.getElementById('courseLimit').value        = c.enrollment_limit || '';
    };

    const getFormBody = () => ({
        description:      document.getElementById('courseDescription').value.trim(),
        type:             document.getElementById('courseType').value,
        duration:         document.getElementById('courseDuration').value.trim(),
        notes:            document.getElementById('courseNotes').value.trim(),
        enrollment_start: document.getElementById('courseEnrollStart').value,
        enrollment_end:   document.getElementById('courseEnrollEnd').value,
        class_start:      document.getElementById('courseClassStart').value,
        class_end:        document.getElementById('courseClassEnd').value,
        enrollment_limit: parseInt(document.getElementById('courseLimit').value || 0)
    });

    document.getElementById('btnNewCourse').addEventListener('click', () => {
        editId = null;
        document.getElementById('courseModalTitle').textContent = 'Nuevo curso';
        document.getElementById('btnSaveCourse').textContent    = 'Guardar';
        clearForm();
        courseModal.show();
    });

    document.getElementById('coursesTableBody').addEventListener('click', async (e) => {
        const btnEdit = e.target.closest('.btnEditCourse');
        if (btnEdit) {
            const data = await api.get(`${ctrl}?action=single&id=${btnEdit.dataset.id}`);
            if (data.error) return;
            editId = data.course.id;
            document.getElementById('courseModalTitle').textContent = 'Editar curso';
            document.getElementById('btnSaveCourse').textContent    = 'Actualizar';
            fillForm(data.course);
            document.getElementById('courseModalAlert').innerHTML = '';
            courseModal.show();
        }

        const btnDelete = e.target.closest('.btnDeleteCourse');
        if (btnDelete) {
            const data = await api.get(`${ctrl}?action=single&id=${btnDelete.dataset.id}`);
            if (data.error) return;
            document.getElementById('deleteCourseBody').innerHTML = `
                <p>¿Estás seguro que querés eliminar el siguiente curso?</p>
                <p class="fw-bold">${data.course.description}</p>
                <input type="hidden" id="deleteCourseId" value="${data.course.id}">`;
            document.getElementById('deleteCourseAlert').innerHTML = '';
            deleteModal.show();
        }
    });

    document.getElementById('btnSaveCourse').addEventListener('click', async () => {
        const body = getFormBody();
        let data;
        if (editId) {
            body.id = editId;
            data    = await api.put(`${ctrl}?action=update`, body);
        } else {
            data = await api.post(`${ctrl}?action=create`, body);
        }
        showAlert('courseModalAlert', data.error, data.msg);
        if (!data.error) {
            setTimeout(() => { courseModal.hide(); loadCourses(currentPage); }, 1000);
        }
    });

    document.getElementById('btnConfirmDeleteCourse').addEventListener('click', async () => {
        const id   = document.getElementById('deleteCourseId').value;
        const data = await api.put(`${ctrl}?action=delete`, { id: parseInt(id) });
        showAlert('deleteCourseAlert', data.error, data.msg);
        if (!data.error) {
            setTimeout(() => { deleteModal.hide(); loadCourses(currentPage); }, 1000);
        }
    });

    document.getElementById('btnCourseSearch').addEventListener('click', () => {
        searchTerm = document.getElementById('courseSearch').value.trim();
        typeFilter = document.getElementById('courseTypeFilter').value;
        loadCourses(0);
    });
    document.getElementById('btnCourseReset').addEventListener('click', () => {
        searchTerm = '';
        typeFilter = '';
        document.getElementById('courseSearch').value     = '';
        document.getElementById('courseTypeFilter').value = '';
        loadCourses(0);
    });
    document.getElementById('courseSearch').addEventListener('keydown', e => {
        if (e.key === 'Enter') document.getElementById('btnCourseSearch').click();
    });

    loadCourses(0);
});