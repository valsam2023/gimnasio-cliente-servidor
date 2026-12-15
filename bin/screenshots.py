"""Capturas de la aplicación (claro/oscuro, 375 y 1440 px) para revisión visual y evidencias.
Uso: python bin/screenshots.py URL_BASE USUARIO CLAVE DIRECTORIO_SALIDA [paginas...]"""
import sys
from playwright.sync_api import sync_playwright

base, user, pw, out = sys.argv[1:5]
only = set(sys.argv[5:])
PAGES = {
    'home': ('', False), 'login': ('?controller=auth&action=login', False),
    'dashboard': ('?controller=dashboard&action=index', True), 'members': ('?controller=member&action=index', True),
    'services': ('?controller=service&action=index', True), 'lockers': ('?controller=locker&action=index', True),
    'routine': ('?controller=routine&action=index', 'Abrir plan'), 'nutrition': ('?controller=nutrition&action=index', 'Abrir semana'),
    'access': ('?controller=access&action=index&q=a', True), 'products': ('?controller=product&action=index', True),
    'form': ('?controller=service&action=create', True),
}
SIZES = {'m': (375, 812), 'd': (1440, 900)}
with sync_playwright() as p:
    browser = p.chromium.launch()
    for theme in ('light', 'dark'):
        for sname, (w, h) in SIZES.items():
            ctx = browser.new_context(viewport={'width': w, 'height': h})
            ctx.add_init_script(f"localStorage.setItem('roble-theme','{theme}')")
            page = ctx.new_page()
            logged = False
            for name, (qs, auth) in PAGES.items():
                if only and name not in only:
                    continue
                if auth and not logged:
                    page.goto(f'{base}/index.php?controller=auth&action=login')
                    page.fill('#username', user)
                    page.fill('#password', pw)
                    page.click('button[type=submit].btn-primary')
                    page.wait_for_load_state()
                    logged = True
                if not auth and logged:
                    page.context.clear_cookies()
                    logged = False
                page.goto(f'{base}/index.php{qs}')
                if isinstance(auth, str):  # abre el primer elemento de la lista
                    page.click(f'a:has-text("{auth}")')
                page.wait_for_load_state('networkidle')
                page.screenshot(path=f'{out}/{name}-{sname}-{theme}.png', full_page=True)
            ctx.close()
    browser.close()
print('ok')
