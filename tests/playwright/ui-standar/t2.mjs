import { chromium } from 'playwright';
import fs from 'node:fs';
import path from 'node:path';

// Supply authorized pilot accounts and their password through hidden stdin only.
if (process.stdin.isTTY) process.stdin.setRawMode(true);
process.stdin.resume();
const credentials = await new Promise(resolve => process.stdin.once('data', data => resolve(JSON.parse(data.toString()))));
if (process.stdin.isTTY) process.stdin.setRawMode(false);
process.stdin.pause();
const base = process.env.PLAYWRIGHT_BASE_URL ?? 'http://127.0.0.1:8080';
const out = path.resolve('output/playwright/t2');
const colors = ['#3157a4', '#047857', '#7255ae'];
const viewports = [{ width: 1440, height: 900 }, { width: 390, height: 844 }];
const report = { stage: 'C', runs: [], errors: [], blockedRoles: [], originalRestored: false };
const browser = await chromium.launch({ headless: true, channel: 'chrome' });
const sessions = [];
let original;
let admin;

function observe(page, role) {
    page.on('pageerror', error => report.errors.push({ role, type: 'pageerror', message: error.message }));
    page.on('console', message => {
        if (message.type() === 'error') report.errors.push({ role, type: 'console', message: message.text() });
    });
}

async function setColor(hex) {
    await admin.goto(`${base}/pengaturan/sekolah`, { waitUntil: 'networkidle' });
    const picker = admin.locator('input[aria-label="Pilih warna dasar sekolah"]');
    if ((await picker.inputValue()).toLowerCase() === hex.toLowerCase()) return;
    await picker.fill(hex);
    await picker.dispatchEvent('input');
    await Promise.all([
        admin.waitForResponse(response => response.url().includes('/pengaturan/sekolah') && response.request().method() === 'POST'),
        admin.locator('button[type="submit"].primary-button').click(),
    ]);
    await admin.reload({ waitUntil: 'networkidle' });
    if ((await picker.inputValue()).toLowerCase() !== hex.toLowerCase()) throw new Error('Warna sekolah tidak tersimpan.');
}

try {
    for (const account of credentials.accounts) {
        const context = await browser.newContext({ viewport: viewports[0], reducedMotion: 'reduce' });
        const page = await context.newPage();
        observe(page, account.role);
        await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
        await page.locator('#identity').fill(account.identity);
        await page.locator('#password').fill(account.password ?? credentials.password);
        await page.locator('button[type="submit"]').click();
        await page.waitForURL(url => ['/dashboard', '/ganti-password'].includes(url.pathname), { timeout: 15000 });
        if (new URL(page.url()).pathname === '/ganti-password') {
            report.blockedRoles.push({ role: account.role, reason: 'Rotasi kata sandi wajib; tidak diubah oleh verifikasi.' });
            await context.close();
            continue;
        }
        // Check the rendered role-specific workspace, without depending on Inertia's transport format.
        const workspace = { admin: '.is-admin-dashboard', principal: '.principal-lead', teacher: '.teacher-overview', student: '.is-student-dashboard' }[account.role];
        if (!workspace) throw new Error('Peran verifikasi tidak didukung.');
        await page.locator(workspace).waitFor({ state: 'visible' });
        sessions.push({ role: account.role, page, context });
        if (account.role === 'admin') admin = page;
    }
    credentials.password = '';
    if (!admin) throw new Error('Akun admin diperlukan untuk pengujian tema.');
    await admin.goto(`${base}/pengaturan/sekolah`, { waitUntil: 'networkidle' });
    original = await admin.locator('input[aria-label="Pilih warna dasar sekolah"]').inputValue();

    for (const color of colors) {
        await setColor(color);
        const dir = path.join(out, color.slice(1));
        fs.mkdirSync(dir, { recursive: true });
        for (const { role, page } of sessions) {
            for (const viewport of viewports) {
                await page.setViewportSize(viewport);
                for (const mode of ['light', 'dark']) {
                    await page.evaluate(mode => localStorage.setItem('school-suite-theme', mode), mode);
                    const response = await page.goto(`${base}/dashboard`, { waitUntil: 'networkidle' });
                    if (!response?.ok()) throw new Error(`Dashboard ${role}: HTTP ${response?.status()}`);
                    await page.evaluate(() => document.fonts.ready);
                    const evidence = await page.evaluate(() => {
                        const root = document.documentElement;
                        const intro = document.querySelector('.dashboard-intro');
                        const heading = intro.querySelector('h1');
                        const style = getComputedStyle(intro);
                        const icons = [...document.querySelectorAll('.dashboard-view .ui-button-icon')];
                        return {
                            primary: getComputedStyle(root).getPropertyValue('--school-primary').trim(),
                            mode: root.dataset.theme,
                            overflow: root.scrollWidth > innerWidth,
                            fontLoaded: document.fonts.check('14px "Plus Jakarta Sans"'),
                            intro: { backgroundImage: style.backgroundImage, backgroundColor: style.backgroundColor, boxShadow: style.boxShadow, padding: style.padding },
                            heading: { fontSize: getComputedStyle(heading).fontSize, fontWeight: getComputedStyle(heading).fontWeight },
                            arrowGlyphs: [...document.querySelectorAll('.dashboard-view *')].some(node => [...node.childNodes].some(child => child.nodeType === Node.TEXT_NODE && /[\u2197\u2192]/.test(child.textContent))),
                            icons: { count: icons.length, allHidden: icons.every(icon => icon.getAttribute('aria-hidden') === 'true'), all16px: icons.every(icon => getComputedStyle(icon).width === '16px') },
                            lead: document.querySelector('.principal-lead') ? {
                                backgroundImage: getComputedStyle(document.querySelector('.principal-lead')).backgroundImage,
                                numberColor: getComputedStyle(document.querySelector('.principal-lead-number')).color,
                                ink: getComputedStyle(root).getPropertyValue('--ink').trim(),
                                sharedButton: Boolean(document.querySelector('.principal-lead .ui-button--primary')),
                            } : null,
                        };
                    });
                    report.runs.push({ color, role, viewport, mode, ...evidence });
                    if (evidence.mode !== mode || evidence.primary !== color || evidence.overflow || evidence.arrowGlyphs || !evidence.fontLoaded || !evidence.icons.allHidden || !evidence.icons.all16px || evidence.intro.backgroundImage !== 'none') throw new Error(`Verifikasi dashboard gagal: ${role}/${mode}/${viewport.width}`);
                    await page.screenshot({ animations: 'disabled', path: path.join(dir, `dashboard-${role}-${mode}-${viewport.width}.png`) });
                }
            }
        }
    }
} finally {
    try {
        if (original) {
            await setColor(original);
            report.originalRestored = true;
        }
    } finally {
        fs.mkdirSync(out, { recursive: true });
        fs.writeFileSync(path.join(out, 'stage-c-verification.json'), JSON.stringify(report, null, 2));
        await browser.close();
    }
}
console.log(JSON.stringify({ dashboards: report.runs.length, errors: report.errors.length, blockedRoles: report.blockedRoles, originalRestored: report.originalRestored }));
if (report.errors.length || report.blockedRoles.length) process.exitCode = 1;
