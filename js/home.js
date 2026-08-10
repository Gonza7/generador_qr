document.addEventListener('DOMContentLoaded', () => {

    const user    = getUser();

    if (!user || !user.pages) {
        window.location.href = 'index.php';
        return;
    }

    const pages   = user.pages  || [];
    const navMenu = document.getElementById('navMenu');
    const navUser = document.getElementById('navUser');
    const content = document.getElementById('content');

    navUser.textContent = `${user.first_name} ${user.last_name}`;

    // ── Construir menú agrupado por sección ──────────────────
    const sections = {};
    pages.forEach(p => {
        if (!sections[p.menu_section]) sections[p.menu_section] = [];
        sections[p.menu_section].push(p);
    });

    Object.entries(sections).forEach(([section, items]) => {
        if (items.length === 1) {
            navMenu.innerHTML += `
                <li class="nav-item">
                  <a class="nav-link text-white nav-page" href="#" data-slug="${items[0].slug}">
                    ${items[0].label}
                  </a>
                </li>`;
        } else {
            const dropItems = items.map(p =>
                `<li>
                   <a class="dropdown-item nav-page" href="#" data-slug="${p.slug}">
                     ${p.label}
                   </a>
                 </li>`
            ).join('');

            navMenu.innerHTML += `
                <li class="nav-item dropdown">
                  <a class="nav-link dropdown-toggle text-white" href="#"
                     data-bs-toggle="dropdown">${section}</a>
                  <ul class="dropdown-menu">${dropItems}</ul>
                </li>`;
        }
    });

    // ── Cargar sección al hacer click en navbar ───────────────
    navMenu.addEventListener('click', async (e) => {
        const link = e.target.closest('.nav-page');
        if (!link) return;
        e.preventDefault();

        document.querySelectorAll('.nav-page').forEach(l => l.classList.remove('active'));
        link.classList.add('active');

        const dropdown = link.closest('.dropdown-menu');
        if (dropdown) bootstrap.Dropdown.getOrCreateInstance(
            dropdown.previousElementSibling
        ).hide();

        await loadPage(link.dataset.slug);
    });

    // ── Función para cargar una página en el content ──────────
    const loadPage = async (slug) => {
        content.innerHTML = `
            <div class="d-flex justify-content-center mt-5">
              <div class="spinner-border text-secondary"></div>
            </div>`;
        try {
            const res  = await fetch(slug);
            const html = await res.text();
            content.innerHTML = html;
            document.dispatchEvent(new CustomEvent('pageloaded'));
        } catch {
            content.innerHTML = `
                <div class="alert alert-danger">
                  Error al cargar la sección. Intentá de nuevo.
                </div>`;
        }
    };

    // ── Accesos rápidos ───────────────────────────────────────
    const iconMap = {
        'graduates_register.php': { icon: 'bi-person-plus',  bg: '#e6f1fb', color: '#185fa5', desc: 'Agregar una persona al sistema' },
        'graduates_list.php':     { icon: 'bi-people',        bg: '#eaf3de', color: '#3b6d11', desc: 'Ver y gestionar egresados' },
        'titles_list.php':        { icon: 'bi-book',          bg: '#faeeda', color: '#854f0b', desc: 'Administrar cursos y carreras' },
        'users_register.php':     { icon: 'bi-person-check',  bg: '#eeedfe', color: '#3c3489', desc: 'Registrar un nuevo usuario' },
        'users_management.php':   { icon: 'bi-gear',          bg: '#f1efe8', color: '#444441', desc: 'Gestionar usuarios del sistema' },
        'reports.php':            { icon: 'bi-bar-chart',     bg: '#fbeaf0', color: '#72243e', desc: 'Ver y exportar certificaciones' },
        'scan_redirect.php':      { icon: 'bi-qr-code-scan',  bg: '#e1f5ee', color: '#0f6e56', desc: 'Verificar un título escaneado' },
        'enrollments_admin.php': { icon: 'bi-person-lines-fill', bg: '#e1f5ee', color: '#0f6e56', desc: 'Gestionar inscripciones a cursos' },
        'subjects_admin.php': { icon: 'bi-journal-text', bg: '#eeedfe', color: '#3c3489', desc: 'Gestionar materias de los cursos' },
    };

    const showHome = () => {
        document.querySelectorAll('.nav-page').forEach(l => l.classList.remove('active'));

        const cards = pages.map(p => {
            const meta = iconMap[p.slug] || { icon: 'bi-file', bg: '#f1efe8', color: '#444441', desc: '' };
            return `
                <div class="quick-card" data-slug="${p.slug}" style="
                    background: var(--bs-body-bg, #fff);
                    border: 1px solid #dee2e6;
                    border-radius: 12px;
                    padding: 20px 16px;
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    gap: 8px;
                    text-align: center;
                    cursor: pointer;
                    transition: border-color .15s, box-shadow .15s;
                ">
                    <div style="
                        width: 52px; height: 52px; border-radius: 12px;
                        background: ${meta.bg};
                        display: flex; align-items: center; justify-content: center;
                    ">
                        <i class="bi ${meta.icon}" style="font-size: 24px; color: ${meta.color};"></i>
                    </div>
                    <div style="font-size: 13px; font-weight: 600; color: #212529;">${p.label}</div>
                    <div style="font-size: 11px; color: #6c757d;">${meta.desc}</div>
                </div>`;
        }).join('');

        content.innerHTML = `
            <p style="font-size: 13px; color: #6c757d; margin: 0 0 16px;">
                Bienvenido, <strong>${user.first_name}</strong>. ¿Qué querés hacer?
            </p>
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px;">
                ${cards}
            </div>`;

        content.querySelectorAll('.quick-card').forEach(card => {
            card.addEventListener('mouseenter', () => {
                card.style.borderColor = '#adb5bd';
                card.style.boxShadow   = '0 2px 8px rgba(0,0,0,.08)';
            });
            card.addEventListener('mouseleave', () => {
                card.style.borderColor = '#dee2e6';
                card.style.boxShadow   = 'none';
            });
            card.addEventListener('click', async () => {
                document.querySelectorAll('.nav-page').forEach(l => l.classList.remove('active'));
                const slug = card.dataset.slug;
                document.querySelectorAll(`.nav-page[data-slug="${slug}"]`)
                    .forEach(l => l.classList.add('active'));
                await loadPage(slug);
            });
        });
    };

    // Mostrar home al cargar
    showHome();

    // Volver al home desde el logo
    document.getElementById('btnHome').addEventListener('click', (e) => {
        e.preventDefault();
        showHome();
    });
});