document.addEventListener('DOMContentLoaded', () => {
    const btnLogin  = document.getElementById('btnLogin');
    const inputAlias = document.getElementById('alias');
    const inputPass  = document.getElementById('password');
    const alert      = document.getElementById('loginAlert');

    const showError = (msg) => {
        alert.textContent = msg;
        alert.classList.remove('d-none');
    };

    const hideError = () => alert.classList.add('d-none');

    const doLogin = async () => {
        hideError();

        const alias    = inputAlias.value.trim();
        const password = inputPass.value.trim();

        if (!alias || !password) {
            showError('Completá todos los campos.');
            return;
        }

        btnLogin.disabled = true;
        btnLogin.textContent = 'Ingresando...';

        try {
            const res  = await fetch('ctrl/ctrl-auth.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ alias, password })
            });
            const data = await res.json();

            if (data.error) {
                showError(data.msg);
            } else {
                // Guardar datos del usuario en sessionStorage para el menú
                sessionStorage.setItem('user', JSON.stringify(data.user));
                window.location.href = 'home.php';
            }
        } catch (e) {
            showError('Error de conexión. Intentá de nuevo.');
        } finally {
            btnLogin.disabled = false;
            btnLogin.textContent = 'Iniciar sesión';
        }
    };

    btnLogin.addEventListener('click', doLogin);

    // Permitir login con Enter
    [inputAlias, inputPass].forEach(el =>
        el.addEventListener('keydown', e => { if (e.key === 'Enter') doLogin(); })
    );
});