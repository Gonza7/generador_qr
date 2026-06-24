document.addEventListener('DOMContentLoaded', () => {

    const user    = getUser();
    const pages   = user.pages  || [];
    const navMenu = document.getElementById('navMenu');
    const navUser = document.getElementById('navUser');
    const content = document.getElementById('content');

    // Mostrar nombre del usuario en la navbar
    navUser.textContent = `${user.first_name} ${user.last_name}`;

    // ── Construir menú agrupado por sección ──────────────────
    const sections = {};
    pages.forEach(p => {
        if (!sections[p.menu_section]) sections[p.menu_section] = [];
        sections[p.menu_section].push(p);
    });

    Object.entries(sections).forEach(([section, items]) => {
        if (items.length === 1) {
            // Una sola página en la sección: enlace directo sin dropdown
            navMenu.innerHTML += `
                <li class="nav-item">
                  <a class="nav-link text-white nav-page" href="#" data-slug="${items[0].slug}">
                    ${items[0].label}
                  </a>
                </li>`;
        } else {
            // Varias páginas: dropdown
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

    // ── Cargar sección al hacer click ────────────────────────
    navMenu.addEventListener('click', async (e) => {
        const link = e.target.closest('.nav-page');
        if (!link) return;
        e.preventDefault();

        // Marcar activo
        document.querySelectorAll('.nav-page').forEach(l => l.classList.remove('active'));
        link.classList.add('active');

        // Cerrar dropdown en mobile
        const dropdown = link.closest('.dropdown-menu');
        if (dropdown) bootstrap.Dropdown.getOrCreateInstance(
            dropdown.previousElementSibling
        ).hide();

        // Cargar contenido
        content.innerHTML = `
            <div class="d-flex justify-content-center mt-5">
              <div class="spinner-border text-secondary"></div>
            </div>`;

        try {
            const res  = await fetch(link.dataset.slug);
            const html = await res.text();
            content.innerHTML = html;
            document.dispatchEvent(new CustomEvent('pageloaded'));
        } catch {
            content.innerHTML = `
                <div class="alert alert-danger">
                  Error al cargar la sección. Intentá de nuevo.
                </div>`;
        }
    });

    // ── Pantalla de bienvenida ───────────────────────────────
    content.innerHTML = `
        <div class="mt-5 text-center text-muted">
          <i class="bi bi-qr-code display-1"></i>
          <h4 class="mt-3">Bienvenido, ${user.first_name}</h4>
          <p>Seleccioná una opción del menú para comenzar.</p>
        </div>`;
});