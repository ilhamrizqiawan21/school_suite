import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright';

const phase = process.argv[2] ?? 'sesudah';
const base = process.env.PLAYWRIGHT_BASE_URL ?? 'http://127.0.0.1:8000';
const out = path.resolve('output/playwright/t3', phase);
fs.mkdirSync(out, { recursive: true });

const routes = [
    ['/data-siswa', 'data-siswa'],
    ['/alumni', 'data-alumni'],
    ['/alumni/direktori', 'data-alumni-direktori'],
    ['/layanan/legalisir', 'legalisir'],
    ['/layanan/izin-siswa', 'surat-izin'],
    ['/layanan/mutasi', 'mutasi'],
    ['/layanan/lapor', 'pengaduan'],
    ['/lapor/transparansi', 'pengaduan-transparansi'],
    ['/layanan/kelulusan', 'cek-kelulusan'],
    ['/lacak', 'tracking'],
    ['/verifikasi', 'verifikasi'],
    ['/layanan/surat-kuasa', 'surat-kuasa'],
    ['/perpustakaan/portal', 'perpustakaan-portal'],
];
const viewports = [
    { width: 1440, height: 900 },
    { width: 768, height: 900 },
    { width: 390, height: 844 },
];
const report = { phase, base, runs: [], errors: [] };
const browser = await chromium.launch({ headless: true, channel: 'chrome' });

try {
    for (const [route, name] of routes) {
        const page = await browser.newPage({ reducedMotion: 'reduce' });
        page.on('pageerror', error => report.errors.push({ route, type: 'pageerror', message: error.message }));
        page.on('console', message => {
            if (message.type() === 'error') report.errors.push({ route, type: 'console', message: message.text() });
        });
        for (const viewport of viewports) {
            await page.setViewportSize(viewport);
            const response = await page.goto(base + route, { waitUntil: 'networkidle' });
            await page.evaluate(() => document.fonts.ready);
            let keyboard = null;
            if (route === '/data-siswa') {
                const firstControl = page.locator('input, select, textarea').first();
                await firstControl.focus();
                await page.keyboard.press('Tab');
                keyboard = await page.evaluate(() => ({
                    tag: document.activeElement?.tagName ?? null,
                    name: document.activeElement?.getAttribute('aria-label') ?? document.activeElement?.getAttribute('name') ?? null,
                }));
            }
            const evidence = await page.evaluate(() => ({
                status: document.body.dataset.status ?? null,
                overflow: document.documentElement.scrollWidth > innerWidth,
                fontLoaded: document.fonts.check('14px "Plus Jakarta Sans"'),
                title: document.querySelector('h1')?.textContent?.trim() ?? '',
                gradients: [...document.querySelectorAll('*')].filter(element => {
                    const style = getComputedStyle(element);
                    return style.backgroundImage.includes('gradient');
                }).length,
                headingSize: document.querySelector('h1') ? getComputedStyle(document.querySelector('h1')).fontSize : null,
            }));
            const record = { route, name, viewport: viewport.width, ...evidence, status: response?.status() ?? 200, keyboard };
            report.runs.push(record);
            await page.screenshot({ animations: 'disabled', path: path.join(out, name + '-' + viewport.width + '.png'), fullPage: true });
        }
        await page.close();
    }
} finally {
    fs.writeFileSync(path.join(out, 'verification.json'), JSON.stringify(report, null, 2));
    await browser.close();
}

console.log(JSON.stringify({ phase, runs: report.runs.length, errors: report.errors.length }));
if (report.errors.length || report.runs.some(run => run.status !== 200 || run.overflow || !run.fontLoaded)) process.exitCode = 1;
