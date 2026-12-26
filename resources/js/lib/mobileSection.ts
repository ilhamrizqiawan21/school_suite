import type { Directive } from 'vue';

const PHONE = '(max-width: 640px)';
const FIELD_ERROR = '[aria-invalid="true"], em';
const cleanups = new WeakMap<HTMLElement, () => void>();
const sync = new WeakMap<HTMLElement, () => void>();
let sequence = 0;

/**
 * Menjadikan sebuah bagian berjudul bisa dibuka-tutup di ponsel; di layar lebar tampil utuh.
 * Bagian terbuka sendiri bila berisi kolom yang ditolak peramban atau server.
 */
export const vMobileSection: Directive<HTMLElement> = {
    mounted(section) {
        const heading = section.querySelector<HTMLElement>('h2');
        if (!heading) return;
        const title = heading.textContent ?? '';
        const phone = window.matchMedia(PHONE);
        section.id ||= `bagian-${++sequence}`;
        let headingBlock = heading;
        while (headingBlock.parentElement && headingBlock.parentElement !== section) headingBlock = headingBlock.parentElement;
        headingBlock.classList.add('mobile-section-heading');
        section.classList.add('mobile-section');

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'mobile-section-toggle';
        button.textContent = title;
        button.setAttribute('aria-controls', section.id);

        const setOpen = (open: boolean) => {
            section.classList.toggle('is-open', open);
            button.setAttribute('aria-expanded', String(open));
        };
        const render = () => heading.replaceChildren(phone.matches ? button : title);
        const openOnInvalid = () => setOpen(true);
        let hadError = false;
        const checkErrors = () => {
            const hasError = section.querySelector(FIELD_ERROR) !== null;
            if (hasError && !hadError) setOpen(true);
            hadError = hasError;
        };

        button.addEventListener('click', () => setOpen(!section.classList.contains('is-open')));
        section.addEventListener('invalid', openOnInvalid, true);
        phone.addEventListener('change', render);
        setOpen(false);
        render();
        checkErrors();
        sync.set(section, checkErrors);
        cleanups.set(section, () => phone.removeEventListener('change', render));
    },
    updated: (section) => sync.get(section)?.(),
    unmounted: (section) => cleanups.get(section)?.(),
};
