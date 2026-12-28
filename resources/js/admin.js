import.meta.glob('../images/admin/*', { eager: true, query: '?url', import: 'default' });

const passwordToggle = document.querySelector('[data-password-toggle]');
if (passwordToggle) {
    const input = document.getElementById('password');
    passwordToggle.hidden = false;
    passwordToggle.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        passwordToggle.textContent = show ? 'Hide' : 'Show';
        passwordToggle.setAttribute('aria-pressed', String(show));
    });
}

const sidebar = document.querySelector('[data-sidebar]');
if (sidebar) {
    const toggle = document.querySelector('[data-sidebar-toggle]');
    const overlay = document.querySelector('[data-sidebar-overlay]');
    const close = document.querySelector('[data-sidebar-close]');
    const mobile = window.matchMedia('(max-width: 900px)');
    let open = false;
    const update = (value, restore = false) => {
        open = mobile.matches && value;
        document.body.toggleAttribute('data-sidebar-open', open);
        document.body.style.overflow = open ? 'hidden' : '';
        overlay.hidden = !open;
        sidebar.inert = mobile.matches && !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (open) close.focus();
        if (restore) toggle.focus();
    };
    toggle.addEventListener('click', () => update(!open));
    close.addEventListener('click', () => update(false, true));
    overlay.addEventListener('click', () => update(false, true));
    mobile.addEventListener('change', () => update(false));
    document.addEventListener('keydown', (event) => {
        if (!open) return;
        if (event.key === 'Escape') update(false, true);
        if (event.key === 'Tab') {
            const focusable = [...sidebar.querySelectorAll('a, button')].filter(el => el.getClientRects().length);
            const first = focusable[0];
            const last = focusable.at(-1);
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
    });
    update(false);
}
