/* ============================================================
   GESFINCO — main.js
   ============================================================ */

// ── Tema oscuro/claro ───────────────────────────────────────
(function () {
    const toggle    = document.getElementById('themeToggle');
    const icon      = document.getElementById('themeIcon');
    const label     = document.getElementById('themeLabel');
    const root      = document.documentElement;

    function aplicarTema(tema) {
        root.setAttribute('data-bs-theme', tema);
        localStorage.setItem('gesfinco-theme', tema);
        if (tema === 'dark') {
            icon.className  = 'bi bi-sun';
            label.textContent = 'Claro';
        } else {
            icon.className  = 'bi bi-moon-stars';
            label.textContent = 'Oscuro';
        }
    }

    if (toggle) {
        const guardado = localStorage.getItem('gesfinco-theme')
            || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        aplicarTema(guardado);
        toggle.addEventListener('click', () => {
            aplicarTema(root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark');
        });
    }
})();

// ── Año actual en footer ────────────────────────────────────
const yearEl = document.getElementById('current-year');
if (yearEl) yearEl.textContent = new Date().getFullYear();

// ── Formulario de contacto AJAX ─────────────────────────────
(function () {
    const form      = document.getElementById('contactForm');
    const msgBox    = document.getElementById('formMessage');
    const submitBtn = document.getElementById('submitBtn');

    if (!form) return;

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        e.stopPropagation();

        // Validación Bootstrap
        if (!form.checkValidity()) {
            form.classList.add('was-validated');
            return;
        }

        // Estado cargando
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Enviando...';
        msgBox.innerHTML = '';

        // ── Recoger FormData incluyendo checkbox ──────────────
        const data = new FormData(form);

        // Asegurar que el checkbox se envía correctamente
        const checkbox = form.querySelector('#privacidad');
        if (checkbox && checkbox.checked) {
            data.set('privacidad', '1');
        } else {
            data.delete('privacidad');
        }

        try {
            const resp = await fetch('contacto.php', {
                method: 'POST',
                body: data,
            });

            const json = await resp.json();

            if (json.success) {
                // ✅ Éxito
                msgBox.innerHTML = `
                    <div class="alert-form alert-form-success">
                        <i class="bi bi-check-circle-fill"></i>
                        <span>${json.message}</span>
                    </div>`;
                form.reset();
                form.classList.remove('was-validated');
            } else {
                // ❌ Error del servidor
                msgBox.innerHTML = `
                    <div class="alert-form alert-form-error">
                        <i class="bi bi-exclamation-circle-fill"></i>
                        <span>${json.message}</span>
                    </div>`;
            }

        } catch (err) {
            msgBox.innerHTML = `
                <div class="alert-form alert-form-error">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <span>Error de conexión. Por favor intenta nuevamente o contáctanos por WhatsApp.</span>
                </div>`;
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="bi bi-send me-2"></i>Enviar mensaje';
            msgBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    });
})();
