document.addEventListener('pageloaded', () => {
    if (!document.getElementById('coursesTableBody')) return;
    const ctrl        = 'ctrl/ctrl-courses.php';
    const courseModal  = new bootstrap.Modal(document.getElementById('courseModal'));
    const deleteModal  = new bootstrap.Modal(document.getElementById('deleteCourseModal'));
    let currentPage   = 0;
    let searchTerm    = '';
    let typeFilter    = '';
    let editId        = null;

    const typeBadge = (type) => {
        const cls = type === 'carrera' ? 'bg-primary' : 'bg-success';
        return `<span class="badge ${cls}">${type}</span>`;
    };

    const loadCourses = async (page = 0) => {
        currentPage = page;
        const params = `?action=list&page=${page}&s=${encodeURIComponent(searchTerm)}&type=${typeFilter}`;
        const data   = await api.get(ctrl + params);
        const tbody  = document.getElementById('coursesTableBody');

        if (!data.courses?.length) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center py-3 text-muted">Sin resultados.</td></tr>';
            document.getElementById('coursesPagination').innerHTML = '';
            return;
        }

        tbody.innerHTML = data.courses.map(c => `
            <tr>
                <td>${c.description}</td>
                <td>${typeBadge(c.type)}</td>
                <td>${c.duration || '<span class="text-muted">—</span>'}</td>
                <td class="text-center">
                    <button class="btn btn-sm btn-outline-primary me-1 btnEditCourse"
                            data-id="${c.id}">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger btnDeleteCourse"
                            data-id="${c.id}">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            </tr>`).join('');

        const pages = Math.ceil(data.total / 10);
        const pag   = document.getElementById('coursesPagination');
        pag.innerHTML = '';
        for (let i = 0; i < pages; i++) {
            const btn = document.createElement('button');
            btn.className   = `btn btn-sm ${i === page ? 'btn-dark' : 'btn-outline-dark'}`;
            btn.textContent = i + 1;
            btn.addEventListener('click', () => loadCourses(i));
            pag.appendChild(btn);
        }
    };

    const clearForm = () => {
        document.getElementById('courseDescription').value = '';
        document.getElementById('courseType').value        = '';
        document.getElementById('courseDuration').value    = '';
        document.getElementById('courseNotes').value       = '';
        document.getElementById('courseModalAlert').innerHTML = '';
    };

    // Nuevo curso
    document.getElementById('btnNewCourse').addEventListener('click', () => {
        editId = null;
        document.getElementById('courseModalTitle').textContent = 'Nuevo curso';
        document.getElementById('btnSaveCourse').textContent    = 'Guardar';
        clearForm();
        courseModal.show();
    });

    // Editar curso
    document.getElementById('coursesTableBody').addEventListener('click', async (e) => {
        const btnEdit = e.target.closest('.btnEditCourse');
        if (btnEdit) {
            const data = await api.get(`${ctrl}?action=single&id=${btnEdit.dataset.id}`);
            if (data.error) return;
            editId = data.course.id;
            document.getElementById('courseModalTitle').textContent = 'Editar curso';
            document.getElementById('btnSaveCourse').textContent    = 'Actualizar';
            document.getElementById('courseDescription').value = data.course.description;
            document.getElementById('courseType').value        = data.course.type;
            document.getElementById('courseDuration').value    = data.course.duration || '';
            document.getElementById('courseNotes').value       = data.course.notes    || '';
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

    // Guardar (crear o editar)
    document.getElementById('btnSaveCourse').addEventListener('click', async () => {
        const body = {
            description: document.getElementById('courseDescription').value.trim(),
            type:        document.getElementById('courseType').value,
            duration:    document.getElementById('courseDuration').value.trim(),
            notes:       document.getElementById('courseNotes').value.trim()
        };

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

    // Confirmar eliminación
    document.getElementById('btnConfirmDeleteCourse').addEventListener('click', async () => {
        const id   = document.getElementById('deleteCourseId').value;
        const data = await api.put(`${ctrl}?action=delete`, { id: parseInt(id) });
        showAlert('deleteCourseAlert', data.error, data.msg);
        if (!data.error) {
            setTimeout(() => { deleteModal.hide(); loadCourses(currentPage); }, 1000);
        }
    });

    // Búsqueda y filtros
    document.getElementById('btnCourseSearch').addEventListener('click', () => {
        searchTerm = document.getElementById('courseSearch').value.trim();
        typeFilter = document.getElementById('courseTypeFilter').value;
        loadCourses(0);
    });
    document.getElementById('btnCourseReset').addEventListener('click', () => {
        searchTerm = '';
        typeFilter = '';
        document.getElementById('courseSearch').value      = '';
        document.getElementById('courseTypeFilter').value  = '';
        loadCourses(0);
    });
    document.getElementById('courseSearch').addEventListener('keydown', e => {
        if (e.key === 'Enter') document.getElementById('btnCourseSearch').click();
    });

    loadCourses(0);
});