// ─── Peticiones HTTP ─────────────────────────────────────────

const api = {

    get: async (url) => {
        const res = await fetch(url);
        return res.json();
    },

    post: async (url, body) => {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body)
        });
        return res.json();
    },

    put: async (url, body) => {
        const res = await fetch(url, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body)
        });
        return res.json();
    },

    delete: async (url, body) => {
        const res = await fetch(url, {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body)
        });
        return res.json();
    },

    load: async (url, targetId) => {
        // Carga HTML de una página parcial en un contenedor
        const res  = await fetch(url);
        const html = await res.text();
        document.getElementById(targetId).innerHTML = html;
    }
};

// ─── Alertas ─────────────────────────────────────────────────

const showAlert = (containerId, error, msg, persist = false) => {
    const el  = document.getElementById(containerId);
    if (!el) return;
    const cls = error ? 'alert-danger' : 'alert-success';
    el.innerHTML = `<div class="alert ${cls} py-2 mb-0">${msg}</div>`;
    if (!persist) {
        setTimeout(() => el.innerHTML = '', 2500);
    }
};

// ─── Sesión ───────────────────────────────────────────────────

const getUser = () => JSON.parse(sessionStorage.getItem('user') || '{}');