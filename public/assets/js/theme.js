/* Tema ROBLE: claro / oscuro / sistema, persistente. Se carga en <head> para evitar parpadeo. */
(function () {
    var KEY = 'roble-theme';
    function resolve(pref) {
        if (pref === 'light' || pref === 'dark') { return pref; }
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }
    function apply(pref) {
        document.documentElement.setAttribute('data-theme', resolve(pref));
        document.documentElement.setAttribute('data-theme-pref', pref);
    }
    var saved = 'system';
    try { saved = localStorage.getItem(KEY) || 'system'; } catch (e) { /* almacenamiento bloqueado */ }
    apply(saved);
    window.robleTheme = {
        cycle: function () {
            var order = ['light', 'dark', 'system'];
            var cur = document.documentElement.getAttribute('data-theme-pref') || 'system';
            var next = order[(order.indexOf(cur) + 1) % order.length];
            try { localStorage.setItem(KEY, next); } catch (e) { /* ignorar */ }
            apply(next);
            return next;
        }
    };
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () {
        if ((document.documentElement.getAttribute('data-theme-pref') || 'system') === 'system') { apply('system'); }
    });
})();
