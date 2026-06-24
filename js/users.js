// ── Registro ──────────────────────────────────────────────────

const initRegister = () => {
    const ctrl = 'ctrl/ctrl-users.php';

    // Cargar roles en el select
    api.get(`${ctrl}?action=roles`).then(data => {
        const sel = document.getElementById('regRole');
        if (!sel) return;
        sel.innerHTML = '<option value="">— Seleccioná —</option>';
        data.roles.forEach(r => {
            sel.innerHTML += `<option value="${r.id}">${r.name}</option>`;
        });
    });

    // Verificar alias en tiempo real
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

    // Registrar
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
            document.getElementById('regSex').value  = '';
            document.getElementById('regRole').value = '';
            document.getElementById('aliasStatus').textContent = '';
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

    const userModal   = new bootstrap.Modal(document.getElementById('userModal'));
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteUserModal'));

    const roleBadge = (role) => {
        const colors = { usuario: 'secondary', secretario: 'info',
                         admin: 'primary', superadmin: 'danger' };
        return `<span class="badge bg-${colors[role] || 'secondary'}">${role}</span>`;
    };

    const loadUsers = async (page = 0) => {
        currentPage = page;
        const params = `?action=list&page=${page}&s=${encodeURIComponent(searchTerm)}`;
        const data   = await api.get(ctrl + params);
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

        // Paginación
        const pages = Math.ceil(data.total / 10);
        const pag   = document.getElementById('usersPagination');
        pag.innerHTML = '';
        for (let i = 0; i < pages; i++) {
            const btn = document.createElement('button');
            btn.className = `btn btn-sm ${i === page ? 'btn-dark' : 'btn-outline-dark'}`;
            btn.textContent = i + 1;
            btn.addEventListener('click', () => loadUsers(i));
            pag.appendChild(btn);
        }
    };

    // Abrir modal editar
    document.getElementById('usersTableBody')?.addEventListener('click', async (e) => {
        const btnEdit = e.target.closest('.btnEdit');
        if (btnEdit) {
            selectedId = btnEdit.dataset.id;
            const data = await api.get(`${ctrl}?action=single&id=${selectedId}`);
            if (data.error) return;

            const u   = data.user;
            const mF  = u.sex_id == 1 ? 'checked' : '';
            const fF  = u.sex_id == 2 ? 'checked' : '';

            // Cargar roles si es superadmin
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
                      <button class="btn btn-warning btn-sm mt-2" id="btnSaveRole">
                        Cambiar rol
                      </button>
                    </div>
                    <div class="mb-3">
                      <label class="form-label fw-semibold">Nueva contraseña</label>
                      <input type="password" class="form-control" id="editPassword"
                             placeholder="Dejar vacío para no cambiar">
                      <button class="btn btn-info btn-sm mt-2 text-white" id="btnSavePass">
                        Resetear contraseña
                      </button>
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

            // Cambiar rol
            document.getElementById('btnSaveRole')?.addEventListener('click', async () => {
                const res = await api.put(`${ctrl}?action=update_role`,
                    { id: parseInt(selectedId), role_id: parseInt(document.getElementById('editRole').value) });
                showAlert('userModalAlert', res.error, res.msg);
                if (!res.error) loadUsers(currentPage);
            });

            // Resetear contraseña
            document.getElementById('btnSavePass')?.addEventListener('click', async () => {
                const pass = document.getElementById('editPassword').value.trim();
                const res  = await api.put(`${ctrl}?action=reset_pass`,
                    { id: parseInt(selectedId), password: pass });
                showAlert('userModalAlert', res.error, res.msg);
                if (!res.error) document.getElementById('editPassword').value = '';
            });
        }

        // Abrir modal eliminar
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

    // Guardar datos personales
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

    // Confirmar eliminación
    document.getElementById('btnConfirmDelete')?.addEventListener('click', async () => {
        const res = await api.put(`${ctrl}?action=delete`, { id: parseInt(selectedId) });
        showAlert('deleteUserAlert', res.error, res.msg);
        if (!res.error) {
            setTimeout(() => { deleteModal.hide(); loadUsers(currentPage); }, 1000);
        }
    });

    // Búsqueda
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