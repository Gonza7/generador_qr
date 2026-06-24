document.addEventListener('pageloaded', () => {
    const ctrl = 'ctrl/ctrl-graduates.php';

    // ── Registro de persona ───────────────────────────────────

    const initRegister = () => {

        const showForm = (dni = '') => {
            document.getElementById('regDni').value = dni;
            document.getElementById('personForm').classList.remove('d-none');
        };

        const hideForm = () => {
            document.getElementById('personForm').classList.add('d-none');
            ['regFirstName','regLastName','regDni','regBirthday'].forEach(id => {
                document.getElementById(id).value = '';
            });
            document.querySelectorAll('input[name=regSex]').forEach(r => r.checked = false);
            document.getElementById('registerAlert').innerHTML = '';
        };

        // Buscar por DNI
        document.getElementById('btnSearchDni')?.addEventListener('click', async () => {
            const dni    = document.getElementById('searchDni').value.trim();
            const result = document.getElementById('searchResult');

            if (!dni) {
                result.innerHTML = '<div class="alert alert-warning py-2">Ingresá un DNI.</div>';
                return;
            }

            const data = await api.get(`${ctrl}?action=find_person&dni=${encodeURIComponent(dni)}`);

            if (data.found) {
                result.innerHTML = `
                    <div class="alert alert-warning py-2">
                        <strong>${data.person.last_name}, ${data.person.first_name}</strong>
                        — DNI: ${data.person.dni} ya está registrado.
                    </div>`;
                hideForm();
            } else {
                result.innerHTML = `
                    <div class="alert alert-success py-2">
                        DNI no encontrado. Completá los datos para registrarlo.
                    </div>`;
                showForm(dni);
            }
        });

        document.getElementById('searchDni')?.addEventListener('keydown', e => {
            if (e.key === 'Enter') document.getElementById('btnSearchDni').click();
        });

        document.getElementById('btnCancelRegister')?.addEventListener('click', () => {
            hideForm();
            document.getElementById('searchDni').value       = '';
            document.getElementById('searchResult').innerHTML = '';
        });

        // Registrar persona
        document.getElementById('btnRegisterPerson')?.addEventListener('click', async () => {
            const body = {
                first_name: document.getElementById('regFirstName').value.trim(),
                last_name:  document.getElementById('regLastName').value.trim(),
                dni:        document.getElementById('regDni').value.trim(),
                birthday:   document.getElementById('regBirthday').value,
                sex_id:     parseInt(document.querySelector('input[name=regSex]:checked')?.value || 0)
            };

            const data = await api.post(`${ctrl}?action=create_person`, body);
            showAlert('registerAlert', data.error, data.msg);

            if (!data.error) {
                setTimeout(() => {
                    document.getElementById('btnCancelRegister').click();
                }, 1500);
            }
        });
    };

    // ── Listado ───────────────────────────────────────────────

    const initList = () => {
        const certsModal      = new bootstrap.Modal(document.getElementById('certsModal'));
        const qrModal         = new bootstrap.Modal(document.getElementById('qrModal'));
        const deleteModal     = new bootstrap.Modal(document.getElementById('deletePersonModal'));
        let currentPage       = 0;
        let searchTerm        = '';
        let selectedPersonId  = null;

        const loadPeople = async (page = 0) => {
            currentPage = page;
            const data  = await api.get(`${ctrl}?action=list&page=${page}&s=${encodeURIComponent(searchTerm)}`);
            const tbody = document.getElementById('graduatesTableBody');

            if (!data.people?.length) {
                tbody.innerHTML = '<tr><td colspan="4" class="text-center py-3 text-muted">Sin resultados.</td></tr>';
                document.getElementById('graduatesPagination').innerHTML = '';
                return;
            }

            tbody.innerHTML = data.people.map(p => `
                <tr>
                    <td>${p.last_name}, ${p.first_name}</td>
                    <td>${p.dni}</td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-outline-primary btnViewCerts"
                                data-id="${p.person_id}">
                            <i class="bi bi-award me-1"></i>${p.cert_count}
                        </button>
                    </td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-outline-danger btnDeletePerson"
                                data-id="${p.person_id}">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>`).join('');

            const pages = Math.ceil(data.total / 10);
            const pag   = document.getElementById('graduatesPagination');
            pag.innerHTML = '';
            for (let i = 0; i < pages; i++) {
                const btn = document.createElement('button');
                btn.className   = `btn btn-sm ${i === page ? 'btn-dark' : 'btn-outline-dark'}`;
                btn.textContent = i + 1;
                btn.addEventListener('click', () => loadPeople(i));
                pag.appendChild(btn);
            }
        };

        const loadCerts = async (person_id) => {
            const data  = await api.get(`${ctrl}?action=person_certs&person_id=${person_id}`);
            const tbody = document.getElementById('certsTableBody');

            if (!data.certs?.length) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center py-2 text-muted">Sin certificaciones.</td></tr>';
                return;
            }

            tbody.innerHTML = data.certs.map(c => {
                const hasQr = c.qr_path && c.qr_code;
                const qrBtn = hasQr
                    ? `<button class="btn btn-sm btn-outline-success btnViewQr"
                               data-path="${c.qr_path}" data-code="${c.qr_code}">
                           <i class="bi bi-qr-code"></i>
                       </button>`
                    : '—';
                return `<tr>
                    <td>${c.course}</td>
                    <td><span class="badge bg-secondary">${c.course_type}</span></td>
                    <td>${c.certification_date}</td>
                    <td>${qrBtn}</td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-outline-danger btnDeleteCert"
                                data-id="${c.cert_id}">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>`;
            }).join('');
        };

        // Cargar cursos en el select del modal
        const loadCoursesSelect = async () => {
            const data = await api.get(`${ctrl}?action=select_courses`);
            const sel  = document.getElementById('certCourse');
            sel.innerHTML = '<option value="">— Seleccioná un curso —</option>';
            data.courses?.forEach(c => {
                sel.innerHTML += `<option value="${c.id}">[${c.type}] ${c.description}</option>`;
            });
        };

        // Abrir modal certificaciones
        document.getElementById('graduatesTableBody')?.addEventListener('click', async (e) => {
            const btnCerts = e.target.closest('.btnViewCerts');
            if (btnCerts) {
                selectedPersonId = btnCerts.dataset.id;
                const data = await api.get(`${ctrl}?action=single_person&id=${selectedPersonId}`);
                if (data.error) return;
                document.getElementById('certsModalTitle').textContent =
                    `Certificaciones — ${data.person.last_name}, ${data.person.first_name}`;
                document.getElementById('certsAlert').innerHTML = '';
                document.getElementById('certDate').value = '';
                await loadCoursesSelect();
                await loadCerts(selectedPersonId);
                certsModal.show();
            }

            // Eliminar persona
            const btnDel = e.target.closest('.btnDeletePerson');
            if (btnDel) {
                const data = await api.get(`${ctrl}?action=single_person&id=${btnDel.dataset.id}`);
                if (data.error) return;
                const p = data.person;
                document.getElementById('deletePersonBody').innerHTML = `
                    <p>¿Estás seguro que querés eliminar a esta persona?</p>
                    <p class="fw-bold">${p.last_name}, ${p.first_name} — DNI: ${p.dni}</p>
                    <p class="text-muted small">También se eliminarán todas sus certificaciones.</p>
                    <input type="hidden" id="deletePersonId" value="${p.id}">`;
                document.getElementById('deletePersonAlert').innerHTML = '';
                deleteModal.show();
            }
        });

        // Agregar certificación
        document.getElementById('btnAddCert')?.addEventListener('click', async () => {
            const body = {
                person_id:          parseInt(selectedPersonId),
                course_id:          parseInt(document.getElementById('certCourse').value || 0),
                certification_date: document.getElementById('certDate').value
            };

            const data = await api.post(`${ctrl}?action=create_cert`, body);
            showAlert('certsAlert', data.error, data.msg);
            if (!data.error) {
                document.getElementById('certCourse').value = '';
                document.getElementById('certDate').value   = '';
                await loadCerts(selectedPersonId);
                loadPeople(currentPage);
            }
        });

        // Eventos dentro del modal de certificaciones
        document.getElementById('certsTableBody')?.addEventListener('click', async (e) => {
            // Ver QR
            const btnQr = e.target.closest('.btnViewQr');
            if (btnQr) {
                document.getElementById('qrModalBody').innerHTML =
                    `<img src="${btnQr.dataset.path}" class="img-fluid" alt="QR">`;
                document.getElementById('btnDownloadQr').href     = btnQr.dataset.path;
                document.getElementById('btnDownloadQr').download = `QR_${btnQr.dataset.code}.png`;
                qrModal.show();
            }

            // Eliminar certificación
            const btnDelCert = e.target.closest('.btnDeleteCert');
            if (btnDelCert) {
                if (!confirm('¿Eliminar esta certificación?')) return;
                const data = await api.put(`${ctrl}?action=delete_cert`, { id: parseInt(btnDelCert.dataset.id) });
                showAlert('certsAlert', data.error, data.msg);
                if (!data.error) {
                    await loadCerts(selectedPersonId);
                    loadPeople(currentPage);
                }
            }
        });

        // Confirmar eliminar persona
        document.getElementById('btnConfirmDeletePerson')?.addEventListener('click', async () => {
            const id   = document.getElementById('deletePersonId').value;
            const data = await api.put(`${ctrl}?action=delete_person`, { id: parseInt(id) });
            showAlert('deletePersonAlert', data.error, data.msg);
            if (!data.error) {
                setTimeout(() => { deleteModal.hide(); loadPeople(currentPage); }, 1000);
            }
        });

        // Búsqueda
        document.getElementById('btnGraduateSearch')?.addEventListener('click', () => {
            searchTerm = document.getElementById('graduateSearch').value.trim();
            loadPeople(0);
        });
        document.getElementById('btnGraduateReset')?.addEventListener('click', () => {
            searchTerm = '';
            document.getElementById('graduateSearch').value = '';
            loadPeople(0);
        });
        document.getElementById('graduateSearch')?.addEventListener('keydown', e => {
            if (e.key === 'Enter') document.getElementById('btnGraduateSearch').click();
        });

        loadPeople(0);
    };

    // ── Inicialización ────────────────────────────────────────
    if (document.getElementById('btnSearchDni'))       initRegister();
    if (document.getElementById('graduatesTableBody')) initList();
});