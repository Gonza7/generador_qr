document.addEventListener('pageloaded', () => {
    if (!document.getElementById('subjectCourseList')) return;

    const ctrl = 'ctrl/ctrl-subjects.php';
    const ctrlCourses = 'ctrl/ctrl-courses.php';

    const subjectModal = new bootstrap.Modal(document.getElementById('subjectModal'));
    const enrollModal = new bootstrap.Modal(document.getElementById('enrollSubjectModal'));
    const statusModal = new bootstrap.Modal(document.getElementById('subjectStatusModal'));

    let selectedCourseId = null;
    let selectedSubjectId = null;
    let editSubjectId = null;
    let availablePeople = [];

    const statusBadge = (s) => {
        const map = {
            activo: 'bg-primary',
            aprobado: 'bg-success',
            reprobado: 'bg-danger',
            abandonado: 'bg-secondary'
        };
        const labels = {
            activo: 'Activo',
            aprobado: 'Aprobado',
            reprobado: 'Reprobado',
            abandonado: 'Abandonado'
        };
        return `<span class="badge ${map[s] || 'bg-secondary'}">${labels[s] || s}</span>`;
    };

    // ── Cursos ────────────────────────────────────────────────
    const loadCourses = async (filter = '') => {
        const data = await api.get(
            `${ctrlCourses}?action=list&page=0&limit=100&s=${encodeURIComponent(filter)}`
        );
        const list = document.getElementById('subjectCourseList');

        if (!data.courses?.length) {
            list.innerHTML = '<div class="text-muted small text-center py-2">Sin resultados.</div>';
            return;
        }

        list.innerHTML = data.courses.map(c => `
            <div class="course-item p-2 rounded mb-1 ${selectedCourseId == c.id ? 'bg-primary text-white' : ''}"
                 data-id="${c.id}" style="cursor:pointer;">
                <div class="fw-semibold small">${c.description}</div>
                <div class="small ${selectedCourseId == c.id ? 'text-white-50' : 'text-muted'}">${c.type}</div>
            </div>`).join('');

        document.querySelectorAll('.course-item').forEach(item => {
            item.addEventListener('click', () => {
                selectedCourseId = parseInt(item.dataset.id);
                selectedSubjectId = null;
                loadCourses(document.getElementById('subjectCourseSearch').value);
                loadSubjects();
                document.getElementById('btnNewSubject').classList.remove('d-none');
                document.getElementById('subjectEnrollBody').innerHTML =
                    '<tr><td colspan="4" class="text-center py-4 text-muted small">Seleccioná una materia.</td></tr>';
                document.getElementById('btnEnrollSubject').classList.add('d-none');
                document.getElementById('subjectEnrollTitle').innerHTML =
                    '<i class="bi bi-people me-1"></i>Seleccioná una materia';
            });
        });
    };

    document.getElementById('subjectCourseSearch').addEventListener('input', function () {
        loadCourses(this.value.trim());
    });

    // ── Materias ──────────────────────────────────────────────
    const loadSubjects = async () => {
        if (!selectedCourseId) return;
        const data = await api.get(`${ctrl}?action=list&course_id=${selectedCourseId}`);
        const list = document.getElementById('subjectList');

        const courseItem = document.querySelector(`.course-item[data-id="${selectedCourseId}"]`);
        document.getElementById('subjectPanelTitle').innerHTML =
            `<i class="bi bi-journal me-1"></i>${courseItem?.querySelector('.fw-semibold')?.textContent || 'Materias'}`;

        if (!data.subjects?.length) {
            list.innerHTML = '<div class="text-muted small text-center py-3">Sin materias registradas.</div>';
            return;
        }

        list.innerHTML = data.subjects.map(s => `
            <div class="subject-item d-flex align-items-center gap-2 p-2 rounded mb-1
                        ${selectedSubjectId == s.id ? 'bg-success text-white' : ''}"
                 data-id="${s.id}" style="cursor:pointer;">
                <div class="flex-grow-1">
                    <div class="fw-semibold small">${s.name}</div>
                    <div class="small ${selectedSubjectId == s.id ? 'text-white-50' : 'text-muted'}">
                        ${s.year ? 'Año ' + s.year : ''}
                        ${s.semester ? '· ' + s.semester + '° cuatrimestre' : ''}
                    </div>
                </div>
                <div class="d-flex gap-1">
                    <button class="btn btn-xs btn-outline-${selectedSubjectId == s.id ? 'light' : 'warning'} btnEditSubject p-1"
                            data-id="${s.id}" style="font-size:11px;">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button class="btn btn-xs btn-outline-${selectedSubjectId == s.id ? 'light' : 'danger'} btnDeleteSubject p-1"
                            data-id="${s.id}" style="font-size:11px;">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>`).join('');

        document.querySelectorAll('.subject-item').forEach(item => {
            item.addEventListener('click', (e) => {
                if (e.target.closest('.btnEditSubject') || e.target.closest('.btnDeleteSubject')) return;
                selectedSubjectId = parseInt(item.dataset.id);
                loadSubjects();
                loadSubjectEnrollments();
                document.getElementById('btnEnrollSubject').classList.remove('d-none');
                const name = item.querySelector('.fw-semibold').textContent;
                document.getElementById('subjectEnrollTitle').innerHTML =
                    `<i class="bi bi-people me-1"></i>${name}`;
            });
        });

        document.querySelectorAll('.btnEditSubject').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                e.stopPropagation();
                const data = await api.get(`${ctrl}?action=single&id=${btn.dataset.id}`);
                if (data.error) return;
                editSubjectId = data.subject.id;
                document.getElementById('subjectModalTitle').textContent = 'Editar materia';
                document.getElementById('btnSaveSubject').textContent = 'Actualizar';
                document.getElementById('subjectName').value = data.subject.name;
                document.getElementById('subjectYear').value = data.subject.year || '';
                document.getElementById('subjectSemester').value = data.subject.semester || '';
                document.getElementById('subjectDesc').value = data.subject.description || '';
                document.getElementById('subjectModalAlert').innerHTML = '';
                subjectModal.show();
            });
        });

        document.querySelectorAll('.btnDeleteSubject').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                e.stopPropagation();
                if (!confirm('¿Eliminar esta materia?')) return;
                const data = await api.put(`${ctrl}?action=delete`, { id: parseInt(btn.dataset.id) });
                showAlert('subjectAlert', data.error, data.msg);
                if (!data.error) loadSubjects();
            });
        });
    };

    // ── Nueva materia ─────────────────────────────────────────
    document.getElementById('btnNewSubject').addEventListener('click', () => {
        editSubjectId = null;
        document.getElementById('subjectModalTitle').textContent = 'Nueva materia';
        document.getElementById('btnSaveSubject').textContent = 'Guardar';
        ['subjectName', 'subjectYear', 'subjectDesc'].forEach(id => {
            document.getElementById(id).value = '';
        });
        document.getElementById('subjectSemester').value = '';
        document.getElementById('subjectModalAlert').innerHTML = '';
        subjectModal.show();
    });

    document.getElementById('btnSaveSubject').addEventListener('click', async () => {
        const body = {
            course_id: selectedCourseId,
            name: document.getElementById('subjectName').value.trim(),
            description: document.getElementById('subjectDesc').value.trim(),
            year: parseInt(document.getElementById('subjectYear').value || 0),
            semester: parseInt(document.getElementById('subjectSemester').value || 0)
        };

        let data;
        if (editSubjectId) {
            body.id = editSubjectId;
            data = await api.put(`${ctrl}?action=update`, body);
        } else {
            data = await api.post(`${ctrl}?action=create`, body);
        }

        showAlert('subjectModalAlert', data.error, data.msg);
        if (!data.error) {
            setTimeout(() => { subjectModal.hide(); loadSubjects(); }, 800);
        }
    });

    // ── Inscriptos en materia ─────────────────────────────────
    const loadSubjectEnrollments = async () => {
        if (!selectedSubjectId) return;
        const data = await api.get(`${ctrl}?action=enrollments&subject_id=${selectedSubjectId}`);
        const tbody = document.getElementById('subjectEnrollBody');

        if (!data.enrollments?.length) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center py-3 text-muted">Sin inscriptos.</td></tr>';
            return;
        }

        tbody.innerHTML = data.enrollments.map(e => `
            <tr>
                <td>${e.last_name}, ${e.first_name}</td>
                <td>${e.dni}</td>
                <td>${statusBadge(e.status)}${e.grade ? ` <small class="text-muted">(${e.grade})</small>` : ''}</td>
                <td class="text-center">
                    <button class="btn btn-sm btn-outline-warning me-1 btnSubjectStatus"
                        data-id="${e.enrollment_id}"
                        data-name="${e.last_name}, ${e.first_name}"
                        data-status="${e.status}"
                        data-grade="${e.grade || ''}">
                    <i class="bi bi-arrow-repeat"></i>
                </button>
                <button class="btn btn-sm btn-outline-danger btnDeleteSubjectEnroll"
                        data-id="${e.enrollment_id}">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
            </tr>`).join('');

        document.querySelectorAll('.btnSubjectStatus').forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('subjectEnrollId').value = btn.dataset.id;
                document.getElementById('subjectStatusName').textContent = btn.dataset.name;
                document.getElementById('subjectStatusSelect').value = btn.dataset.status;
                document.getElementById('subjectGrade').value = btn.dataset.grade;
                document.getElementById('subjectStatusAlert').innerHTML = '';
                statusModal.show();
            });
        });

        document.querySelectorAll('.btnDeleteSubjectEnroll').forEach(btn => {
            btn.addEventListener('click', async () => {
                if (!confirm('¿Eliminar esta inscripción en la materia?')) return;
                const data = await api.put(`${ctrl}?action=delete_enrollment`,
                    { enrollment_id: parseInt(btn.dataset.id) });
                showAlert('subjectEnrollAlert', data.error, data.msg);
                if (!data.error) loadSubjectEnrollments();
            });
        });
    };

    document.getElementById('btnSaveSubjectStatus').addEventListener('click', async () => {
        const data = await api.put(`${ctrl}?action=update_enrollment`, {
            enrollment_id: parseInt(document.getElementById('subjectEnrollId').value),
            status: document.getElementById('subjectStatusSelect').value,
            grade: document.getElementById('subjectGrade').value
        });
        showAlert('subjectStatusAlert', data.error, data.msg);
        if (!data.error) {
            setTimeout(() => { statusModal.hide(); loadSubjectEnrollments(); }, 800);
        }
    });

    // ── Inscribir en materia ──────────────────────────────────
    const getSubjectChecked = () => {
        const ids = new Set();
        document.querySelectorAll('.subjectChk:checked').forEach(c => ids.add(c.value));
        return ids;
    };

    const updateSubjectCount = () => {
        const n = document.querySelectorAll('.subjectChk:checked').length;
        document.getElementById('subjectSelectedCount').textContent = `${n} seleccionado(s)`;
    };

    document.getElementById('btnEnrollSubject').addEventListener('click', async () => {
        const data = await api.get(
            `${ctrl}?action=available&subject_id=${selectedSubjectId}&course_id=${selectedCourseId}`
        );
        const tbody = document.getElementById('availableSubjectBody');
        availablePeople = data.people || [];

        if (!availablePeople.length) {
            tbody.innerHTML = '<tr><td colspan="3" class="text-center py-3 text-muted">No hay alumnos disponibles para inscribir.</td></tr>';
        } else {
            tbody.innerHTML = availablePeople.map(p => `
                <tr>
                    <td class="text-center">
                        <input type="checkbox" class="subjectChk" value="${p.person_id}">
                    </td>
                    <td>${p.last_name}, ${p.first_name}</td>
                    <td>${p.dni}</td>
                </tr>`).join('');
        }

        document.getElementById('subjectSelectedCount').textContent = '0 seleccionados';
        document.getElementById('subjectChkAll').checked = false;
        document.getElementById('enrollSubjectAlert').innerHTML = '';

        const subjectItem = document.querySelector(`.subject-item[data-id="${selectedSubjectId}"]`);
        document.getElementById('enrollSubjectTitle').innerHTML =
            `Inscribir en: ${subjectItem?.querySelector('.fw-semibold')?.textContent || ''}`;

        enrollModal.show();

        document.querySelectorAll('.subjectChk').forEach(c => {
            c.addEventListener('change', updateSubjectCount);
        });
    });

    document.getElementById('subjectChkAll').addEventListener('change', function () {
        document.querySelectorAll('.subjectChk').forEach(c => c.checked = this.checked);
        updateSubjectCount();
    });

    document.getElementById('btnSubjectSelectAll').addEventListener('click', () => {
        document.querySelectorAll('.subjectChk').forEach(c => c.checked = true);
        document.getElementById('subjectChkAll').checked = true;
        updateSubjectCount();
    });

    document.getElementById('btnSubjectDeselectAll').addEventListener('click', () => {
        document.querySelectorAll('.subjectChk').forEach(c => c.checked = false);
        document.getElementById('subjectChkAll').checked = false;
        updateSubjectCount();
    });

    document.getElementById('btnConfirmSubjectEnroll').addEventListener('click', async () => {
        const person_ids = [...getSubjectChecked()].map(Number);
        if (!person_ids.length) {
            showAlert('enrollSubjectAlert', true, 'Seleccioná al menos un alumno.');
            return;
        }
        const data = await api.post(`${ctrl}?action=enroll`, {
            subject_id: selectedSubjectId,
            person_ids,
            role_id: 1
        });
        showAlert('enrollSubjectAlert', data.error, data.msg, true);
        if (!data.error) {
            setTimeout(() => { enrollModal.hide(); loadSubjectEnrollments(); }, 800);
        }
    });

    loadCourses();
});