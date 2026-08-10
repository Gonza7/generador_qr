document.addEventListener('DOMContentLoaded', async () => {
    const ctrl        = 'ctrl/ctrl-enrollment.php';
    const ctrlStudent = 'ctrl/ctrl-student.php';

    let selectedCourse = null;
    let studentSession = null;

    // ── Tabs ──────────────────────────────────────────────────
    const tabEnroll = document.getElementById('tabEnroll');
    const tabLogin  = document.getElementById('tabLogin');
    const panelEnroll = document.getElementById('panelEnroll');
    const panelLogin  = document.getElementById('panelLogin');

    tabEnroll.addEventListener('click', () => {
        tabEnroll.classList.add('active');
        tabLogin.classList.remove('active');
        panelEnroll.classList.remove('d-none');
        panelLogin.classList.add('d-none');
    });

    tabLogin.addEventListener('click', () => {
        tabLogin.classList.add('active');
        tabEnroll.classList.remove('active');
        panelLogin.classList.remove('d-none');
        panelEnroll.classList.add('d-none');
    });

    // ── Preinscripción ────────────────────────────────────────
    const stepCourse = document.getElementById('stepCourse');
    const stepForm   = document.getElementById('stepForm');
    const stepDone   = document.getElementById('stepDone');

    const showStep = (step) => {
        [stepCourse, stepForm, stepDone].forEach(s => s.classList.add('d-none'));
        step.classList.remove('d-none');
    };

    const formatDate = (d) => d ? d.split('-').reverse().join('/') : '—';

    const loadCourses = async () => {
        const data = await api.get(`${ctrl}?action=open_courses`);
        const list = document.getElementById('courseList');

        if (!data.courses?.length) {
            list.innerHTML = `
                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i>
                    No hay cursos con inscripciones abiertas en este momento.
                </div>`;
            return;
        }

        list.innerHTML = data.courses.map(c => {
            const isFull = c.is_full;
            const spots  = c.enrollment_limit
                ? `${c.enrolled_count} / ${c.enrollment_limit} inscriptos`
                : `${c.enrolled_count} inscriptos`;
            const badge  = c.type === 'carrera' ? 'bg-primary' : 'bg-success';

            return `
                <div class="card mb-3 ${isFull ? 'border-secondary opacity-75' : 'border-0 shadow-sm'}">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <div>
                                <span class="badge ${badge} mb-1">${c.type}</span>
                                <h6 class="fw-semibold mb-1">${c.description}</h6>
                                ${c.duration ? `<small class="text-muted">Duración: ${c.duration}</small><br>` : ''}
                                <small class="text-muted">
                                    Inscripciones: ${formatDate(c.enrollment_start)} → ${formatDate(c.enrollment_end)}
                                </small>
                                ${c.class_start ? `<br><small class="text-muted">Inicio de clases: ${formatDate(c.class_start)}</small>` : ''}
                                ${c.notes ? `<p class="text-muted small mt-1 mb-0">${c.notes}</p>` : ''}
                            </div>
                            <div class="text-end flex-shrink-0">
                                <div class="text-muted small mb-2">${spots}</div>
                                <button class="btn btn-sm ${isFull ? 'btn-secondary disabled' : 'btn-success'} btnSelectCourse"
                                        data-id="${c.id}" data-name="${c.description}" ${isFull ? 'disabled' : ''}>
                                    ${isFull ? 'Cupo lleno' : 'Preinscribirme'}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>`;
        }).join('');

        document.querySelectorAll('.btnSelectCourse').forEach(btn => {
            btn.addEventListener('click', () => {
                selectedCourse = { id: parseInt(btn.dataset.id), name: btn.dataset.name };
                document.getElementById('selectedCourseTitle').textContent = selectedCourse.name;
                showStep(stepForm);
            });
        });
    };

    document.getElementById('btnBackToCourses').addEventListener('click', () => {
        showStep(stepCourse);
        document.getElementById('formAlert').innerHTML = '';
    });

    document.getElementById('btnSubmit').addEventListener('click', async () => {
        const body = {
            first_name: document.getElementById('fFirstName').value.trim(),
            last_name:  document.getElementById('fLastName').value.trim(),
            dni:        document.getElementById('fDni').value.trim(),
            birthday:   document.getElementById('fBirthday').value,
            sex_id:     parseInt(document.getElementById('fSex').value || 0),
            email:      document.getElementById('fEmail').value.trim(),
            phone:      document.getElementById('fPhone').value.trim(),
            address:    document.getElementById('fAddress').value.trim(),
            course_id:  selectedCourse.id
        };

        const btn = document.getElementById('btnSubmit');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Enviando...';

        const data = await api.post(`${ctrl}?action=preinscribir`, body);

        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Enviar preinscripción';

        if (data.error) { showAlert('formAlert', true, data.msg); return; }

        document.getElementById('doneMsg').textContent =
            `${data.name}, tu preinscripción al curso "${data.course}" fue recibida correctamente.`;
        showStep(stepDone);
    });

    document.getElementById('btnNewEnrollment').addEventListener('click', () => {
        selectedCourse = null;
        ['fFirstName','fLastName','fDni','fBirthday','fEmail','fPhone','fAddress'].forEach(id => {
            document.getElementById(id).value = '';
        });
        document.getElementById('fSex').value = '';
        document.getElementById('formAlert').innerHTML = '';
        showStep(stepCourse);
    });

    // ── Login alumno ──────────────────────────────────────────
    const studentLoginForm = document.getElementById('studentLoginForm');
    const studentPortal    = document.getElementById('studentPortal');
    const changePassPanel  = document.getElementById('changePassPanel');
    const myCoursesPanel   = document.getElementById('myCoursesPanel');

    const showStudentPortal = (mustChange) => {
        studentLoginForm.classList.add('d-none');
        studentPortal.classList.remove('d-none');
        document.getElementById('navStudentUser').classList.remove('d-none');
        document.getElementById('navStudentName').textContent = studentSession.name;

        if (mustChange) {
            changePassPanel.classList.remove('d-none');
            myCoursesPanel.classList.add('d-none');
        } else {
            changePassPanel.classList.add('d-none');
            myCoursesPanel.classList.remove('d-none');
            loadMyCourses();
        }
    };

    document.getElementById('btnStudentLogin').addEventListener('click', async () => {
        const data = await api.post(`${ctrlStudent}?action=login`, {
            dni:      document.getElementById('loginDni').value.trim(),
            password: document.getElementById('loginPass').value
        });
        if (data.error) { showAlert('loginAlert', true, data.msg); return; }
        studentSession = { name: data.name };
        showStudentPortal(data.must_change);
    });

    document.getElementById('loginPass').addEventListener('keydown', e => {
        if (e.key === 'Enter') document.getElementById('btnStudentLogin').click();
    });

    // ── Cambiar contraseña ────────────────────────────────────
    document.getElementById('btnChangePass').addEventListener('click', async () => {
        const p1 = document.getElementById('newPass1').value;
        const p2 = document.getElementById('newPass2').value;

        if (p1.length < 6) {
            showAlert('changePassAlert', true, 'La contraseña debe tener al menos 6 caracteres.');
            return;
        }
        if (p1 !== p2) {
            showAlert('changePassAlert', true, 'Las contraseñas no coinciden.');
            return;
        }

        const data = await api.put(`${ctrlStudent}?action=change_pass`, { password: p1 });
        showAlert('changePassAlert', data.error, data.msg);

        if (!data.error) {
            setTimeout(() => {
                changePassPanel.classList.add('d-none');
                myCoursesPanel.classList.remove('d-none');
                loadMyCourses();
            }, 1000);
        }
    });

    // ── Mis cursos ────────────────────────────────────────────
    const statusBadge = (s) => {
        const map = {
            preinscripto:  ['bg-secondary', 'Preinscripto'],
            pago_pendiente:['bg-warning text-dark', 'Pago pendiente'],
            regular:       ['bg-success', 'Regular'],
            abandono:      ['bg-danger', 'Abandono'],
            finalizado:    ['bg-primary', 'Finalizado']
        };
        const subMap = {
            activo:    ['bg-primary', 'Activo'],
            aprobado:  ['bg-success', 'Aprobado'],
            reprobado: ['bg-danger', 'Reprobado'],
            abandonado:['bg-secondary', 'Abandonado']
        };
        const m = map[s] || subMap[s] || ['bg-secondary', s];
        return `<span class="badge ${m[0]}">${m[1]}</span>`;
    };

    const loadMyCourses = async () => {
        const data    = await api.get(`${ctrlStudent}?action=my_courses`);
        const content = document.getElementById('myCoursesContent');

        if (!data.enrollments?.length) {
            content.innerHTML = `
                <div class="alert alert-info">
                    No tenés inscripciones registradas.
                </div>`;
            return;
        }

        content.innerHTML = data.enrollments.map(e => {
            const canEnroll = ['regular','pago_pendiente'].includes(e.status);

            const subjectsHtml = e.subjects.length
                ? `<table class="table table-sm table-bordered mt-2 mb-0">
                    <thead class="table-secondary">
                        <tr>
                            <th>Materia</th>
                            <th>Año</th>
                            <th>Cuatrimestre</th>
                            <th>Estado</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        ${e.subjects.map(s => `
                            <tr>
                                <td>${s.name}</td>
                                <td>${s.year || '—'}</td>
                                <td>${s.semester ? s.semester + '°' : '—'}</td>
                                <td>
                                    ${s.subject_enrollment_id
                                        ? statusBadge(s.subject_status) +
                                          (s.grade ? ` <small class="text-muted">(${s.grade})</small>` : '')
                                        : '<span class="text-muted small">No inscripto</span>'}
                                </td>
                                <td>
                                    ${!s.subject_enrollment_id && canEnroll
                                        ? `<button class="btn btn-xs btn-outline-success btnEnrollSubject p-1"
                                                   data-id="${s.id}" style="font-size:11px;">
                                               <i class="bi bi-plus-lg"></i> Inscribirme
                                           </button>`
                                        : ''}
                                </td>
                            </tr>`).join('')}
                    </tbody>
                   </table>`
                : '<p class="text-muted small mt-2 mb-0">Este curso no tiene materias cargadas.</p>';

            return `
                <div class="card shadow-sm mb-3">
                    <div class="card-header d-flex align-items-center gap-2">
                        <span class="fw-semibold">${e.course}</span>
                        <span class="badge bg-secondary">${e.course_type}</span>
                        <span class="ms-auto">${statusBadge(e.status)}</span>
                    </div>
                    <div class="card-body py-2">
                        <small class="text-muted">Inscripto el ${e.enrollment_date}</small>
                        ${subjectsHtml}
                    </div>
                </div>`;
        }).join('');

        document.querySelectorAll('.btnEnrollSubject').forEach(btn => {
            btn.addEventListener('click', async () => {
                btn.disabled = true;
                const data = await api.post(`${ctrlStudent}?action=enroll_subject`,
                    { subject_id: parseInt(btn.dataset.id) });
                if (data.error) {
                    alert(data.msg);
                    btn.disabled = false;
                } else {
                    await loadMyCourses();
                }
            });
        });
    };

    // ── Logout ────────────────────────────────────────────────
    document.getElementById('btnStudentLogout').addEventListener('click', async () => {
        await api.post(`${ctrlStudent}?action=logout`, {});
        studentSession = null;
        studentPortal.classList.add('d-none');
        studentLoginForm.classList.remove('d-none');
        document.getElementById('navStudentUser').classList.add('d-none');
        document.getElementById('loginDni').value  = '';
        document.getElementById('loginPass').value = '';
        document.getElementById('loginAlert').innerHTML = '';
    });

    await loadCourses();
});