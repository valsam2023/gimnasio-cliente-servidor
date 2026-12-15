/* ROBLE — interacciones del cliente. La validación real se hace en el servidor. */
document.addEventListener('DOMContentLoaded', function () {
    var menuBtn = document.querySelector('.menu-btn');
    if (menuBtn) {
        menuBtn.addEventListener('click', function () {
            var open = document.body.classList.toggle('nav-open');
            menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }
    var themeBtn = document.querySelector('.theme-btn');
    if (themeBtn && window.robleTheme) {
        themeBtn.addEventListener('click', function () { window.robleTheme.cycle(); });
    }

    // Mostrar / ocultar contraseña
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-toggle-password'));
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Ocultar' : 'Mostrar';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
        });
    });

    // Pagos: sugerir el monto según el tipo de membresía
    var type = document.getElementById('membership_type_id');
    var amount = document.getElementById('amount');
    if (type && amount) {
        type.addEventListener('change', function () {
            var price = type.options[type.selectedIndex].getAttribute('data-price');
            if (price && !amount.value) { amount.value = parseFloat(price).toFixed(2); }
        });
    }

    // Alertas de éxito: se ocultan solas (las de error permanecen)
    document.querySelectorAll('.alert-success').forEach(function (a) {
        setTimeout(function () { a.style.transition = 'opacity .5s'; a.style.opacity = '0'; setTimeout(function () { a.remove(); }, 500); }, 5000);
    });

    // Formularios: marca campos obligatorios vacíos y evita doble envío
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var firstBad = null;
            form.querySelectorAll('[required]').forEach(function (f) {
                var bad = !String(f.value || '').trim();
                f.classList.toggle('error', bad);
                if (bad && !firstBad) { firstBad = f; }
            });
            if (firstBad) { e.preventDefault(); firstBad.focus(); return; }
            var submit = form.querySelector('button[type="submit"]');
            if (submit && !form.classList.contains('inline-form')) { submit.classList.add('loading'); submit.setAttribute('aria-busy', 'true'); }
        });
    });
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('.btn.loading').forEach(function (b) { b.classList.remove('loading'); b.removeAttribute('aria-busy'); });
    });
});
