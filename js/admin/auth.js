// Admin authentication

async function checkAuth() {
    try {
        const res = await fetch('/api/auth/status');
        if (!res.ok) {
            window.location.href = '/admin/login.html';
        }
    } catch {
        window.location.href = '/admin/login.html';
    }
}

// Login form handler (only on login page)
const loginForm = document.getElementById('loginForm');
if (loginForm) {
    loginForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        const errorEl = document.getElementById('loginError');
        errorEl.classList.remove('show');

        const usuario = document.getElementById('usuario').value;
        const password = document.getElementById('password').value;

        try {
            const res = await fetch('/api/auth/login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ usuario, password })
            });

            if (res.ok) {
                window.location.href = '/admin/index.html';
            } else {
                const data = await res.json();
                errorEl.textContent = data.error || 'Error de autenticación';
                errorEl.classList.add('show');
            }
        } catch {
            errorEl.textContent = 'Error de conexión';
            errorEl.classList.add('show');
        }
    });

    // If already logged in, redirect to admin
    fetch('/api/auth/status').then(res => {
        if (res.ok) window.location.href = '/admin/index.html';
    }).catch(() => {});
}

// Logout handler
const logoutBtn = document.getElementById('logoutBtn');
if (logoutBtn) {
    logoutBtn.addEventListener('click', async (e) => {
        e.preventDefault();
        await fetch('/api/auth/logout', { method: 'POST' });
        window.location.href = '/admin/login.html';
    });
}
