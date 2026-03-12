/* ============================================================
   GESFINCO — main.js
   ============================================================ */

// ── Tema oscuro/claro ───────────────────────────────────────
(function () {
    const toggle = document.getElementById('themeToggle');
    const icon   = document.getElementById('themeIcon');
    const label  = document.getElementById('themeLabel');
    const root   = document.documentElement;

    function aplicarTema(tema) {
        root.setAttribute('data-bs-theme', tema);
        localStorage.setItem('gesfinco-theme', tema);
        if (tema === 'dark') {
            icon.className    = 'bi bi-sun';
            label.textContent = 'Claro';
        } else {
            icon.className    = 'bi bi-moon-stars';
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

// ── Formulario Web3Forms ────────────────────────────────────
(function () {
    const form      = document.getElementById('contactForm');
    const msgBox    = document.getElementById('formMessage');
    const submitBtn = document.getElementById('submitBtn');

    if (!form) return;

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        e.stopPropagation();

        if (!form.checkValidity()) {
            form.classList.add('was-validated');
            return;
        }

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Enviando...';
        msgBox.innerHTML = '';

        // ✅ Convierte FormData a objeto JSON para Web3Forms
        const data = Object.fromEntries(new FormData(form));

        try {
            const resp = await fetch('https://api.web3forms.com/submit', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(data)
            });

            const json = await resp.json();

            if (json.success) {
                msgBox.innerHTML = `
                    <div class="alert alert-success d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-check-circle-fill"></i>
                        <span>¡Mensaje enviado! Te contactaremos a la brevedad.</span>
                    </div>`;
                form.reset();
                form.classList.remove('was-validated');
            } else {
                throw new Error(json.message);
            }

        } catch (err) {
            msgBox.innerHTML = `
                <div class="alert alert-danger d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <span>No se pudo enviar. Contáctanos por 
                        <a href="https://wa.me/56998643970">WhatsApp</a>.
                    </span>
                </div>`;
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="bi bi-send me-2"></i>Enviar consulta';
            msgBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    });
})();