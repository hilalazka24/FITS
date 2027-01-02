(() => {
    'use strict';

    const password = document.getElementById('password');
    const passwordToggle = document.getElementById('password-toggle');
    const status = document.getElementById('login-status');

    function showStatus(message) {
        status.textContent = message;
        status.hidden = false;
    }

    passwordToggle.addEventListener('click', () => {
        const visible = password.type === 'password';
        password.type = visible ? 'text' : 'password';
        passwordToggle.setAttribute('aria-pressed', String(visible));
        passwordToggle.setAttribute('aria-label', visible ? 'Sembunyikan password' : 'Tampilkan password');
    });

    // Form login dikirim ke server (LoginController), jadi tidak dicegat di sini.

    document.getElementById('forgot-password').addEventListener('click', () => {
        showStatus('Lupa password diurus lewat MyITS (my.its.ac.id), bukan lewat FITS.');
    });

    document.getElementById('login-back').addEventListener('click', () => {
        const previous = document.referrer ? new URL(document.referrer) : null;
        if (previous && previous.origin === window.location.origin && previous.pathname !== window.location.pathname) {
            window.history.back();
            return;
        }

        showStatus('Silakan login untuk membuka FITS.');
    });
})();
