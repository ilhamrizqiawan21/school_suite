import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { createServer } from 'vite';
import vue from '@vitejs/plugin-vue';
import { chromium } from 'playwright';

// Component interaction QA with synthetic data; this does not replace Stage F's authenticated pages.
const out = 'output/playwright/t2/stage-d';
fs.mkdirSync(out, { recursive: true });
function serveFixture(req, res, next) {
    if (!req.url?.startsWith('/__t2-d')) return next();
    const page = { component: 'Fixture', props: { schoolTimezone: 'Asia/Jakarta', visited: req.url.includes('/next') }, url: req.url, version: null, clearHistory: false, encryptHistory: false };
    if (req.headers['x-inertia']) {
        res.setHeader('X-Inertia', 'true');
        res.setHeader('Content-Type', 'application/json');
        return res.end(JSON.stringify(page));
    }
    res.setHeader('Content-Type', 'text/html');
    res.end(`<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"></head><body><div id="app"></div><script id="fixture-page" type="application/json">${JSON.stringify(page).replace(/</g, '\\u003c')}</script><script type="module" src="/tests/playwright/ui-standar/fixtures/t2-stage-d-entry.mjs"></script></body></html>`);
}
const server = await createServer({ configFile: false, envDir: false, plugins: [vue(), { name: 'stage-d-fixture', configureServer(server) { server.middlewares.use(serveFixture); } }], resolve: { alias: { '@': path.resolve('resources/js') } }, server: { host: '127.0.0.1', port: 0, watch: null, hmr: false }, optimizeDeps: { include: ['vue', '@inertiajs/vue3'] } });
await server.listen();
const base = server.resolvedUrls.local[0].replace(/\/$/, '');
const browser = await chromium.launch({ headless: true, channel: 'chrome' });
const report = { scope: 'Synthetic shared components only; authenticated page QA remains Stage F', errors: [], checks: [] };
try {
    const page = await browser.newPage();
    page.on('pageerror', error => report.errors.push(error.message));
    page.on('console', message => { if (message.type() === 'error') report.errors.push(message.text()); });
    for (const width of [1440, 390]) {
        await page.setViewportSize({ width, height: width === 1440 ? 900 : 844 });
        for (const mode of ['light', 'dark']) {
            await page.goto(`${base}/__t2-d`, { waitUntil: 'networkidle' });
            await page.locator('.app-table tbody tr').first().waitFor();
            await page.evaluate(mode => { document.documentElement.dataset.theme = mode; }, mode);
            await page.evaluate(() => document.fonts.ready);
            const metrics = await page.evaluate(() => ({
                overflow: document.documentElement.scrollWidth > innerWidth,
                font: document.fonts.check('14px "Plus Jakarta Sans"'),
                rowHeight: document.querySelector('.app-table tbody tr').getBoundingClientRect().height,
                actionSize: document.querySelector('.row-action-button').getBoundingClientRect().width,
                date: document.querySelector('.app-table tbody tr td:nth-child(4)').textContent,
                headerBackground: getComputedStyle(document.querySelector('th')).backgroundColor,
            }));
            report.checks.push({ width, mode, ...metrics, passed: false });
            await page.screenshot({ path: `${out}/components-${width}-${mode}.png`, fullPage: true });
            assert.equal(metrics.overflow, false);
            assert.equal(metrics.font, true);
            assert.equal(metrics.actionSize, 32);
            assert.equal(metrics.rowHeight, 40);
            assert.match(metrics.date, /9 Des 2026/);
            assert.equal(await page.locator('[data-date-range]').innerText(), '9 Des 2026 – 10 Des 2026');
            assert.match(await page.locator('[data-weekday]').innerText(), /Rabu.*9 Des 2026/);
            assert.equal(await page.locator('[data-empty-range]').innerText(), 'Tanggal belum diatur');
            assert.equal(await page.locator('[data-end-only]').innerText(), '10 Des 2026');
            assert.equal(await page.locator('.app-table tbody tr').count(), 15);
            await page.getByRole('button', { name: 'Berikutnya', exact: true }).click();
            assert.match(await page.locator('tbody tr').first().innerText(), /Aisyah Rahma 16/);
            await page.getByRole('button', { name: 'Halaman 3', exact: true }).click();
            assert.equal(await page.locator('tbody tr').count(), 1);
            await page.getByRole('button', { name: 'Halaman 1', exact: true }).click();
            const trigger = page.getByRole('button', { name: 'Hapus Aisyah Rahma 1', exact: true });
            await trigger.focus();
            await page.keyboard.press('Enter');
            await page.getByRole('alertdialog').waitFor();
            assert.equal(await page.getByRole('button', { name: 'Batal', exact: true }).evaluate(el => el === document.activeElement), true);
            await page.keyboard.press('Shift+Tab');
            assert.equal(await page.getByRole('button', { name: 'Ya, lanjutkan' }).evaluate(el => el === document.activeElement), true);
            await page.keyboard.press('Escape');
            await page.getByRole('alertdialog').waitFor({ state: 'hidden' });
            assert.equal(await trigger.evaluate(el => el === document.activeElement), true);
            const outline = await trigger.evaluate(el => getComputedStyle(el).outlineStyle);
            assert.notEqual(outline, 'none');
            await page.keyboard.press('Enter');
            await page.getByRole('button', { name: 'Ya, lanjutkan' }).click();
            assert.match(await page.locator('.ss-pagination-summary').innerText(), /30 data/);
            const marker = await page.evaluate(() => window.__t2Document);
            await page.getByRole('link', { name: 'Lihat Aisyah Rahma 2', exact: true }).click();
            await page.getByText('Profil siswa dibuka melalui Inertia.').waitFor();
            assert.equal(await page.evaluate(() => window.__t2Document), marker);
            await page.screenshot({ path: `${out}/components-${width}-${mode}.png`, fullPage: true });
            Object.assign(report.checks.at(-1), { passed: true, keyboard: true, confirmation: true, clientPagination: true, inertiaWithoutReload: true });
        }
    }
    assert.deepEqual(report.errors, []);
} finally {
    fs.writeFileSync(`${out}/verification.json`, JSON.stringify(report, null, 2));
    await browser.close();
    await server.close();
}
console.log(JSON.stringify(report, null, 2));
