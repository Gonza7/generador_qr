// ── Registro ──────────────────────────────────────────────────

const initRegister = () => {
    const ctrl = 'ctrl/ctrl-users.php';

    api.get(`${ctrl}?action=roles`).then(data => {
        const sel = document.getElementById('regRole');
        if (!sel) return;
        sel.innerHTML = '<option value="">— Seleccioná —</option>';
        data.roles.forEach(r => {
            sel.innerHTML += `<option value="${r.id}">${r.name}</option>`;
        });
    });

    let aliasTimer;
    document.getElementById('regAlias')?.addEventListener('input', function () {
        clearTimeout(aliasTimer);
        const status = document.getElementById('aliasStatus');
        const val    = this.value.trim();
        if (!val) { status.textContent = ''; return; }

        aliasTimer = setTimeout(async () => {
            const data = await api.get(`${ctrl}?action=check_alias&alias=${encodeURIComponent(val)}`);
            status.textContent = data.taken ? '✗ Alias en uso' : '✓ Alias disponible';
            status.className   = data.taken ? 'form-text text-danger' : 'form-text text-success';
        }, 400);
    });

    document.getElementById('btnRegisterUser')?.addEventListener('click', async () => {
        const body = {
            alias:      document.getElementById('regAlias').value.trim(),
            first_name: document.getElementById('regFirstName').value.trim(),
            last_name:  document.getElementById('regLastName').value.trim(),
            dni:        document.getElementById('regDni').value.trim(),
            sex_id:     document.getElementById('regSex').value,
            role_id:    document.getElementById('regRole').value,
            password:   document.getElementById('regPassword').value.trim()
        };

        const data = await api.post(`${ctrl}?action=create`, body);
        showAlert('registerAlert', data.error, data.msg);

        if (!data.error) {
            ['regAlias','regFirstName','regLastName','regDni','regPassword'].forEach(id => {
                document.getElementById(id).value = '';
            });
            document.getElementById('regSex').value              = '';
            document.getElementById('regRole').value             = '';
            document.getElementById('aliasStatus').textContent   = '';
        }
    });
};

// ── Gestión ───────────────────────────────────────────────────

const initManagement = () => {
    const ctrl       = 'ctrl/ctrl-users.php';
    const user       = getUser();
    const isSuperAdmin = user.level >= 4;
    let currentPage  = 0;
    let searchTerm   = '';
    let selectedId   = null;
    let rowsPerPage  = 10;

    const userModal   = new bootstrap.Modal(document.getElementById('userModal'));
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteUserModal'));

    const roleBadge = (role) => {
        const colors = { usuario: 'secondary', secretario: 'info', admin: 'primary', superadmin: 'danger' };
        return `<span class="badge bg-${colors[role] || 'secondary'}">${role}</span>`;
    };

    const renderPagination = (total) => {
        const pages = Math.ceil(total / rowsPerPage);
        const pag   = document.getElementById('usersPagination');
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

        document.getElementById('btnPrevPage')?.addEventListener('click', () => loadUsers(currentPage - 1));
        document.getElementById('btnNextPage')?.addEventListener('click', () => loadUsers(currentPage + 1));
        document.getElementById('rowsPerPageSelect')?.addEventListener('change', function () {
            rowsPerPage = parseInt(this.value);
            loadUsers(0);
        });
    };

    document.getElementById('btnGoRegisterUser')?.addEventListener('click', () => {
        fetch('users_register.php')
            .then(r => r.text())
            .then(html => {
                document.getElementById('content').innerHTML = html;
                document.dispatchEvent(new CustomEvent('pageloaded'));
            });
    });

    const loadUsers = async (page = 0) => {
        currentPage  = page;
        const data   = await api.get(
            `${ctrl}?action=list&page=${page}&s=${encodeURIComponent(searchTerm)}&limit=${rowsPerPage}`
        );
        const tbody  = document.getElementById('usersTableBody');

        if (!data.users?.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-3 text-muted">Sin resultados.</td></tr>';
            document.getElementById('usersPagination').innerHTML = '';
            return;
        }

        tbody.innerHTML = data.users.map(u => `
            <tr>
              <td>${u.alias}</td>
              <td>${u.first_name}</td>
              <td>${u.last_name}</td>
              <td>${u.dni}</td>
              <td>${u.sex}</td>
              <td>${roleBadge(u.role)}</td>
              <td class="text-center">
                <button class="btn btn-sm btn-outline-primary me-1 btnEdit" data-id="${u.id}">
                  <i class="bi bi-pencil"></i>
                </button>
                <button class="btn btn-sm btn-outline-danger btnDelete" data-id="${u.id}">
                  <i class="bi bi-trash"></i>
                </button>
              </td>
            </tr>`).join('');

        renderPagination(data.total);
    };

    document.getElementById('usersTableBody')?.addEventListener('click', async (e) => {
        const btnEdit = e.target.closest('.btnEdit');
        if (btnEdit) {
            selectedId = btnEdit.dataset.id;
            const data = await api.get(`${ctrl}?action=single&id=${selectedId}`);
            if (data.error) return;

            const u  = data.user;
            const mF = u.sex_id == 1 ? 'checked' : '';
            const fF = u.sex_id == 2 ? 'checked' : '';

            let rolesHtml = '';
            if (isSuperAdmin) {
                const rolesData = await api.get(`${ctrl}?action=roles`);
                rolesHtml = `
                    <div class="mb-3">
                      <label class="form-label fw-semibold">Rol</label>
                      <select class="form-select" id="editRole">
                        ${rolesData.roles.map(r =>
                            `<option value="${r.id}" ${r.id == u.role_id ? 'selected' : ''}>${r.name}</option>`
                        ).join('')}
                      </select>
                      <button class="btn btn-warning btn-sm mt-2" id="btnSaveRole">Cambiar rol</button>
                    </div>
                    <div class="mb-3">
                      <label class="form-label fw-semibold">Nueva contraseña</label>
                      <input type="password" class="form-control" id="editPassword"
                             placeholder="Dejar vacío para no cambiar">
                      <button class="btn btn-info btn-sm mt-2 text-white" id="btnSavePass">Resetear contraseña</button>
                    </div>`;
            }

            document.getElementById('userModalBody').innerHTML = `
                <div class="mb-2 text-muted small">Alias: <strong>${u.alias}</strong> (no modificable)</div>
                <div class="row mb-3">
                  <div class="col">
                    <label class="form-label fw-semibold">Nombre</label>
                    <input type="text" class="form-control" id="editFirstName" value="${u.first_name}">
                  </div>
                  <div class="col">
                    <label class="form-label fw-semibold">Apellido</label>
                    <input type="text" class="form-control" id="editLastName" value="${u.last_name}">
                  </div>
                </div>
                <div class="row mb-3">
                  <div class="col">
                    <label class="form-label fw-semibold">DNI</label>
                    <input type="text" class="form-control" id="editDni" value="${u.dni}">
                  </div>
                  <div class="col">
                    <label class="form-label fw-semibold">Sexo</label>
                    <div class="d-flex gap-3 mt-2">
                      <div class="form-check">
                        <input class="form-check-input" type="radio" name="editSex" value="1" ${mF}>
                        <label class="form-check-label">Masculino</label>
                      </div>
                      <div class="form-check">
                        <input class="form-check-input" type="radio" name="editSex" value="2" ${fF}>
                        <label class="form-check-label">Femenino</label>
                      </div>
                    </div>
                  </div>
                </div>
                ${isSuperAdmin ? '<hr>' + rolesHtml : ''}`;

            document.getElementById('userModalAlert').innerHTML = '';
            userModal.show();

            document.getElementById('btnSaveRole')?.addEventListener('click', async () => {
                const res = await api.put(`${ctrl}?action=update_role`,
                    { id: parseInt(selectedId), role_id: parseInt(document.getElementById('editRole').value) });
                showAlert('userModalAlert', res.error, res.msg);
                if (!res.error) loadUsers(currentPage);
            });

            document.getElementById('btnSavePass')?.addEventListener('click', async () => {
                const pass = document.getElementById('editPassword').value.trim();
                const res  = await api.put(`${ctrl}?action=reset_pass`,
                    { id: parseInt(selectedId), password: pass });
                showAlert('userModalAlert', res.error, res.msg);
                if (!res.error) document.getElementById('editPassword').value = '';
            });
        }

        const btnDelete = e.target.closest('.btnDelete');
        if (btnDelete) {
            selectedId = btnDelete.dataset.id;
            const data = await api.get(`${ctrl}?action=single&id=${selectedId}`);
            if (data.error) return;
            const u = data.user;
            document.getElementById('deleteUserBody').innerHTML = `
                <p>¿Estás seguro que querés eliminar al siguiente usuario?</p>
                <p class="fw-bold">${u.first_name} ${u.last_name} — DNI: ${u.dni}</p>`;
            document.getElementById('deleteUserAlert').innerHTML = '';
            deleteModal.show();
        }
    });

    document.getElementById('btnSaveData')?.addEventListener('click', async () => {
        const res = await api.put(`${ctrl}?action=update_data`, {
            id:         parseInt(selectedId),
            first_name: document.getElementById('editFirstName').value.trim(),
            last_name:  document.getElementById('editLastName').value.trim(),
            dni:        document.getElementById('editDni').value.trim(),
            sex_id:     parseInt(document.querySelector('input[name=editSex]:checked')?.value || 0)
        });
        showAlert('userModalAlert', res.error, res.msg);
        if (!res.error) loadUsers(currentPage);
    });

    document.getElementById('btnConfirmDelete')?.addEventListener('click', async () => {
        const res = await api.put(`${ctrl}?action=delete`, { id: parseInt(selectedId) });
        showAlert('deleteUserAlert', res.error, res.msg);
        if (!res.error) {
            setTimeout(() => { deleteModal.hide(); loadUsers(currentPage); }, 1000);
        }
    });

    document.getElementById('btnUserSearch')?.addEventListener('click', () => {
        searchTerm = document.getElementById('userSearch').value.trim();
        loadUsers(0);
    });
    document.getElementById('btnUserReset')?.addEventListener('click', () => {
        searchTerm = '';
        document.getElementById('userSearch').value = '';
        loadUsers(0);
    });
    document.getElementById('userSearch')?.addEventListener('keydown', e => {
        if (e.key === 'Enter') document.getElementById('btnUserSearch').click();
    });

    loadUsers(0);
};

// ── Inicialización ────────────────────────────────────────────

document.addEventListener('pageloaded', () => {
    if (document.getElementById('btnRegisterUser'))  initRegister();
    if (document.getElementById('usersTableBody'))   initManagement();
});