// Menu ponsel dan penanda menu aktif untuk kerangka tema publik `portal`.
const toggle = document.querySelector<HTMLButtonElement>('[data-pt-menu-toggle]');
const menu = document.getElementById('pt-mobile-menu');

if (toggle && menu) {
    const setOpen = (open: boolean) => {
        menu.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
    };

    toggle.addEventListener('click', () => setOpen(menu.hidden));
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || menu.hidden) return;
        setOpen(false);
        toggle.focus();
    });

    // Halaman Vue berpindah tanpa memuat ulang dokumen, jadi kerangka harus menyesuaikan diri.
    document.addEventListener('inertia:navigate', () => {
        setOpen(false);
        const base = document.querySelector<HTMLMetaElement>('meta[name="app-base-path"]')?.content ?? '';
        const path = window.location.pathname.slice(base.length).replace(/^\/|\/$/g, '') || '/';

        document.querySelectorAll<HTMLAnchorElement>('[data-pt-match]').forEach((link) => {
            const current = (link.dataset.ptMatch ?? '').split(' ').some((match) => path === match || path.startsWith(`${match}/`));
            if (current) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        });
    });
}
