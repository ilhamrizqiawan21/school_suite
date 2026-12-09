import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright';

if (process.stdin.isTTY) process.stdin.setRawMode(true);
process.stdin.resume();
const credentials = await new Promise(resolve => process.stdin.once('data', data => resolve(JSON.parse(data.toString()))));
if (process.stdin.isTTY) process.stdin.setRawMode(false);
process.stdin.pause();

const base = process.env.PLAYWRIGHT_BASE_URL ?? 'http://127.0.0.1:8000';
const out = path.resolve('output/playwright/t2/stage-f');
fs.mkdirSync(out, { recursive: true });
const report = {
    stage: 'F',
    base,
    runs: [],
    errors: [],
    blockedRoles: [],
    pager: null,
    dashboardChecks: [],
    restorationEvidence: credentials.restorationEvidence ?? null,
};

const browser = await chromium.launch({ headless: true, channel: 'chrome' });
const sessions = {};

function observe(page, role) {
    page.on('pageerror', error => report.errors.push({ role, type: 'pageerror', message: error.message }));
    page.on('console', message => {
        if (message.type() === 'error') report.errors.push({ role, type: 'console', message: message.text() });
    });
    page.on('response', response => {
        if (response.status() >= 500) report.errors.push({ role, type: 'http', status: response.status(), url: response.url() });
    });
}

async function login(role, account) {
    if (!account) return null;
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
    const page = await context.newPage();
    observe(page, role);
    await page.goto(base + '/login', { waitUntil: 'networkidle' });
    await page.locator('#identity').fill(account.identity);
    await page.locator('#password').fill(account.password);
    await page.locator('button[type="submit"]').click();
    try {
        await page.waitForURL(url => ['/dashboard', '/ganti-password'].includes(url.pathname), { timeout: 15000 });
    } catch (error) {
        report.blockedRoles.push({ role, reason: 'Login tidak berhasil; kredensial pilot tidak valid atau layanan autentikasi belum siap.' });
        await context.close();
        return null;
    }
    if (new URL(page.url()).pathname === '/ganti-password') {
        report.blockedRoles.push({ role, reason: 'Rotasi kata sandi wajib masih aktif.' });
        await context.close();
        return null;
    }
    sessions[role] = { context, page };
    return page;
}

async function setTheme(page, mode) {
    await page.evaluate(value => localStorage.setItem('school-suite-theme', value), mode);
    await page.evaluate(value => { document.documentElement.dataset.theme = value; }, mode);
}

async function visit(role, route, name, options = {}) {
    const session = sessions[role];
    if (!session) {
        report.runs.push({ role, route, name, skipped: true, reason: 'Sesi tidak tersedia.' });
        return null;
    }
    const { page } = session;
    const viewport = options.viewport ?? { width: 1440, height: 900 };
    await page.setViewportSize(viewport);
    await page.goto(base + route, { waitUntil: 'networkidle' });
    if (new URL(page.url()).pathname === '/ganti-password') {
        report.blockedRoles.push({ role, route, reason: 'Dialihkan ke rotasi kata sandi.' });
        return null;
    }
    assert.equal(new URL(page.url()).pathname, new URL(route, base).pathname);
    await page.evaluate(() => document.fonts.ready);
    const evidence = await page.evaluate(() => ({
        overflow: document.documentElement.scrollWidth > innerWidth,
        fontLoaded: document.fonts.check('14px "Plus Jakarta Sans"'),
        heading: document.querySelector('h1,h2')?.textContent?.trim() ?? '',
        mode: document.documentElement.dataset.theme ?? 'light',
    }));
    const record = { role, route, name, viewport: viewport.width, ...evidence };
    report.runs.push(record);
    assert.equal(evidence.overflow, false);
    assert.equal(evidence.fontLoaded, true);
    await page.screenshot({ animations: 'disabled', path: path.join(out, name + '-' + viewport.width + '.png'), fullPage: true });
    return page;
}

try {
    await login('admin', credentials.admin);
    await login('teacher', credentials.teacher);
    await login('principal', credentials.principal);
    await login('student', credentials.student);

    const adminRoutes = [
        ['/administrasi/ptsp', 'ptsp-admin'],
        ['/perpustakaan/kelola', 'perpustakaan-admin'],
        ['/spmb/seleksi', 'spmb'],
        ['/akademik/siswa', 'data-siswa'],
    ];
    for (const [route, name] of adminRoutes) {
        await visit('admin', route, name, { viewport: { width: 1440, height: 900 } });
        await visit('admin', route, name, { viewport: { width: 390, height: 844 } });
    }
    await visit('teacher', '/akademik/jurnal', 'jurnal', { viewport: { width: 1440, height: 900 } });
    await visit('teacher', '/akademik/jurnal', 'jurnal', { viewport: { width: 390, height: 844 } });

    if (sessions.admin) {
        const page = sessions.admin.page;
        for (const mode of ['light', 'dark']) {
            await setTheme(page, mode);
            await page.goto(base + '/dashboard', { waitUntil: 'networkidle' });
            await page.evaluate(() => document.fonts.ready);
            const evidence = await page.evaluate(() => {
                const date = document.querySelector('.date-stamp');
                const link = document.querySelector('.admin-card-link');
                const dashboard = document.querySelector('.is-admin-dashboard');
                return {
                    mode: document.documentElement.dataset.theme,
                    overflow: document.documentElement.scrollWidth > innerWidth,
                    dateBackground: date ? getComputedStyle(date).backgroundColor : null,
                    dateBorder: date ? getComputedStyle(date).borderTopWidth : null,
                    cardLinkDisplay: link ? getComputedStyle(link).display : null,
                    cardLinkWhiteSpace: link ? getComputedStyle(link).whiteSpace : null,
                    dashboard: Boolean(dashboard),
                };
            });
            report.dashboardChecks.push({ mode, viewport: 1440, ...evidence });
            assert.equal(evidence.dashboard, true);
            assert.equal(evidence.overflow, false);
            assert.equal(evidence.dateBackground, 'rgba(0, 0, 0, 0)');
            assert.equal(evidence.cardLinkDisplay, 'inline-flex');
            assert.equal(evidence.cardLinkWhiteSpace, 'nowrap');
            await page.screenshot({ animations: 'disabled', path: path.join(out, 'dashboard-admin-' + mode + '-1440.png'), fullPage: true });
        }
        await page.setViewportSize({ width: 390, height: 844 });
        await setTheme(page, 'light');
        await page.goto(base + '/dashboard', { waitUntil: 'networkidle' });
        const mobile = await page.evaluate(() => ({ overflow: document.documentElement.scrollWidth > innerWidth }));
        report.dashboardChecks.push({ mode: 'light', viewport: 390, ...mobile });
        assert.equal(mobile.overflow, false);
        await page.screenshot({ animations: 'disabled', path: path.join(out, 'dashboard-admin-light-390.png'), fullPage: true });
    }

    if (sessions.admin) {
        const page = sessions.admin.page;
        await page.goto(base + '/spmb/seleksi', { waitUntil: 'networkidle' });
        const before = await page.locator('.app-table tbody tr, .selection-applicant-card, .selection-result-row').allTextContents();
        const next = page.getByRole('button', { name: 'Berikutnya', exact: true });
        if (await next.count() && await next.isEnabled()) {
            await next.click();
            await page.waitForTimeout(150);
            const after = await page.locator('.app-table tbody tr, .selection-applicant-card, .selection-result-row').allTextContents();
            report.pager = { route: '/spmb/seleksi', found: true, changed: JSON.stringify(before) !== JSON.stringify(after) };
            assert.notDeepEqual(after, before);
        } else {
            report.pager = { route: '/spmb/seleksi', found: false, reason: 'Data seleksi tidak memiliki halaman berikutnya.' };
        }
    } else {
        report.pager = { route: '/spmb/seleksi', found: false, reason: 'Sesi admin tidak tersedia.' };
    }
} finally {
    fs.writeFileSync(path.join(out, 'verification.json'), JSON.stringify(report, null, 2));
    for (const session of Object.values(sessions)) await session.context.close();
    await browser.close();
}

console.log(JSON.stringify({
    stage: report.stage,
    runs: report.runs.length,
    errors: report.errors.length,
    blockedRoles: report.blockedRoles,
    pager: report.pager,
    dashboardChecks: report.dashboardChecks.length,
}));
if (report.errors.length || report.blockedRoles.length) process.exitCode = 1;
