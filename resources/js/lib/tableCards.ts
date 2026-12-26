import type { Directive } from 'vue';

const PAGE_SIZE = 10;
const limits = new WeakMap<HTMLTableElement, number>();
const moreButtons = new WeakMap<HTMLTableElement, HTMLButtonElement>();

const bodyRows = (table: HTMLTableElement) => Array.from(table.tBodies).flatMap((body) => Array.from(body.rows));

/** Menandai baris di luar batas; gaya .table-cards hanya menyembunyikannya di ponsel. */
const limitRows = (table: HTMLTableElement) => {
    const limit = limits.get(table) ?? PAGE_SIZE;
    const rows = bodyRows(table);
    rows.forEach((row, index) => row.toggleAttribute('data-card-overflow', index >= limit));

    const remaining = rows.length - limit;
    const button = moreButtons.get(table);
    if (!button) return;
    button.hidden = remaining <= 0;
    button.textContent = `Tampilkan lagi (${remaining} baris)`;
};

const showMore = (table: HTMLTableElement) => {
    const limit = limits.get(table) ?? PAGE_SIZE;
    limits.set(table, limit + PAGE_SIZE);
    limitRows(table);
    bodyRows(table)[limit]?.querySelector<HTMLElement>('a[href], button, input, select')?.focus();
};

/** Label kolom dan peran ARIA agar baris tetap terbaca saat tampil sebagai kartu. */
const describeCells = (table: HTMLTableElement) => {
    const labels = Array.from(table.tHead?.rows[0]?.cells ?? []).map((cell) => cell.textContent?.trim() ?? '');
    table.classList.add('table-cards');
    table.setAttribute('role', 'table');
    table.querySelectorAll('thead, tbody').forEach((group) => group.setAttribute('role', 'rowgroup'));
    table.querySelectorAll('tr').forEach((row) => row.setAttribute('role', 'row'));
    table.querySelectorAll('thead th').forEach((cell) => cell.setAttribute('role', 'columnheader'));
    for (const row of bodyRows(table)) {
        Array.from(row.cells).forEach((cell, index) => {
            cell.setAttribute('role', 'cell');
            if (cell.colSpan === 1) cell.dataset.label ||= labels[index] ?? '';
        });
    }
};

const apply = (table: HTMLTableElement) => {
    describeCells(table);
    limitRows(table);
};

/** Di ponsel, baris tabel catatan menjadi kartu dan tampil sepuluh-sepuluh. Di layar lebar tetap tabel utuh. */
export const vTableCards: Directive<HTMLTableElement> = {
    mounted(table) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'show-more ui-button ui-button--secondary ui-button--md';
        button.addEventListener('click', () => showMore(table));
        table.after(button);
        moreButtons.set(table, button);
        apply(table);
    },
    updated: apply,
    beforeUnmount: (table) => moreButtons.get(table)?.remove(),
};
