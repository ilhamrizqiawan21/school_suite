import { after, test } from 'node:test';
import assert from 'node:assert/strict';
import { createServer } from 'vite';
import vue from '@vitejs/plugin-vue';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';

const server = await createServer({ configFile: false, envDir: false, plugins: [vue()], server: { middlewareMode: true, watch: null, hmr: false, ws: false }, optimizeDeps: { noDiscovery: true }, appType: 'custom' });
const { default: RowAction } = await server.ssrLoadModule('/resources/js/components/RowActionButton.vue');
const { default: Button } = await server.ssrLoadModule('/resources/js/components/AppButton.vue');
const { default: Badge } = await server.ssrLoadModule('/resources/js/components/StatusBadge.vue');
after(() => server.close());
const render = (component, props) => renderToString(createSSRApp({ render: () => h(component, props) }));

test('row navigation renders an Inertia link with an accessible action label', async () => {
    const html = await render(RowAction, { action: 'view', label: 'Lihat profil Aisyah', href: '/akademik/buku-induk/42' });
    assert.match(html, /<a\b/);
    assert.match(html, /href="\/akademik\/buku-induk\/42"/);
    assert.match(html, /title="Lihat profil Aisyah"/);
    assert.match(html, /aria-label="Lihat profil Aisyah"/);
    assert.match(html, /ui-button--secondary/);
    assert.doesNotMatch(html, /<button/);
});

test('disabled row links cannot expose a navigable destination', async () => {
    const html = await render(RowAction, { action: 'view', label: 'Lihat profil', href: '/akademik/buku-induk/42', disabled: true });
    assert.match(html, /aria-disabled="true"/);
    assert.match(html, /tabindex="-1"/);
    assert.doesNotMatch(html, /href="\/akademik/);
});

test('row mutation buttons preserve server form semantics and action tones', async () => {
    const destructive = await render(RowAction, { action: 'delete', label: 'Hapus dokumen' });
    assert.match(destructive, /<button[^>]+type="button"/);
    assert.match(destructive, /ui-button--danger/);
    const archive = await render(RowAction, { action: 'archive', label: 'Arsipkan' });
    assert.match(archive, /ui-button--warning/);
    const submit = await render(Button, { type: 'submit' });
    assert.match(submit, /type="submit"/);
    const rowSubmit = await render(RowAction, { action: 'edit', label: 'Terbitkan surat', type: 'submit' });
    assert.match(rowSubmit, /type="submit"/);
});

test('an active exit permit keeps its attention state while an active account remains successful', async () => {
    const permit = await render(Badge, { status: 'exit_active' });
    const account = await render(Badge, { status: 'active' });
    assert.match(permit, /ss-status-badge--warning/);
    assert.match(account, /ss-status-badge--success/);
    assert.match(permit, /Aktif/);
    assert.match(account, /Aktif/);
    const unknown = await render(Badge, { status: 'Status baru' });
    assert.match(unknown, /ss-status-badge--neutral/);
    assert.match(unknown, /Status baru/);
});
