import { after, test } from 'node:test';
import assert from 'node:assert/strict';
import { createServer } from 'vite';
import vue from '@vitejs/plugin-vue';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';

// Use the installed Vue/Vite toolchain, without adding a component test dependency.
const server = await createServer({ configFile: false, envDir: false, plugins: [vue()], server: { middlewareMode: true, watch: null, hmr: false, ws: false }, optimizeDeps: { noDiscovery: true }, appType: 'custom' });
const { default: Pagination } = await server.ssrLoadModule('/resources/js/components/TablePagination.vue');
after(() => server.close());
const render = props => renderToString(createSSRApp({ render: () => h(Pagination, props) }));

test('Laravel links retain destinations, custom summary and current-page semantics', async () => {
    const html = await render({ links: [
        { url: null, label: '&laquo; Previous', active: false },
        { url: '/siswa?page=1', label: '1', active: true },
        { url: '/siswa?page=2', label: '2', active: false },
        { url: '/siswa?page=2', label: 'Next &raquo;', active: false },
    ], summary: 'Total 30 siswa' });
    assert.match(html, /Total 30 siswa/);
    assert.match(html, /href="\/siswa\?page=2"/);
    assert.match(html, /aria-current="page"/);
    assert.match(html, /Sebelumnya/);
    assert.match(html, /Berikutnya/);
    assert.doesNotMatch(html, /&amp;laquo;/);
});

test('compact server pagination shows exact totals and disables unavailable navigation', async () => {
    const html = await render({ pagination: { current: 1, last: 3, total: 42, previous: null, next: '/siswa?page=2' } });
    assert.match(html, /Halaman 1 dari 3 \(42 data\)/);
    assert.match(html, /aria-disabled="true"/);
    assert.match(html, /href="\/siswa\?page=2"/);
});

test('client mode bounds its controls for large collections', async () => {
    const html = await render({ page: 5000, total: 100000, perPage: 10 });
    assert.match(html, /Halaman 5000 dari 10000 \(100000 data\)/);
    assert.equal((html.match(/<button/g) ?? []).length, 7);
    assert.doesNotMatch(html, /href=/);
});

test('empty client collection and invalid per-page size stay on page one', async () => {
    const html = await render({ page: 0, total: 0, perPage: 0 });
    assert.match(html, /Halaman 1 dari 1 \(0 data\)/);
    // Satu halaman: ringkasan tetap tampil, navigasi disembunyikan (tidak ada tombol mati yang tak berguna).
    assert.doesNotMatch(html, /Sebelumnya|Berikutnya|<nav/);
});

test('client navigation emits v-model updates and guards the collection boundaries', async () => {
    const emitted = [];
    const Probe = {
        setup() {
            const state = Pagination.setup({ links: [], page: 1, total: 30, perPage: 10 }, {
                emit: (...args) => emitted.push(args), expose() {},
            });
            state.selectPage(0);
            state.selectPage(1);
            state.selectPage(2);
            state.selectPage(4);
            return () => h('div');
        },
    };
    await renderToString(createSSRApp(Probe));
    assert.deepEqual(emitted, [['update:page', 2]]);
});
