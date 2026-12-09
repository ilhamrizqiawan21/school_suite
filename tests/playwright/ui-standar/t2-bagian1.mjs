import { chromium } from 'playwright';
import fs from 'node:fs';
import path from 'node:path';

// Credentials are supplied through stdin and are never written to artifacts.
if (process.stdin.isTTY) process.stdin.setRawMode(true);
process.stdin.resume();
const credentials = await new Promise(resolve => process.stdin.once('data', data => resolve(JSON.parse(data.toString()))));
if (process.stdin.isTTY) process.stdin.setRawMode(false);
process.stdin.pause();
const base = process.env.PLAYWRIGHT_BASE_URL ?? 'http://127.0.0.1:8080';
const out = path.resolve('output/playwright/t2/bagian1');
fs.mkdirSync(out, { recursive: true });
const browser = await chromium.launch({ headless: true, channel: 'chrome' });
const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const page = await context.newPage();
const errors = [];
page.on('pageerror', error => errors.push(error.message));
page.on('console', message => { if (message.type() === 'error') errors.push(message.text()); });
let original;
const results = [];
async function color(hex) {
    await page.goto(`${base}/pengaturan/sekolah`, { waitUntil: 'networkidle' });
    const picker = page.locator('input[aria-label="Pilih warna dasar sekolah"]');
    if ((await picker.inputValue()).toLowerCase() === hex.toLowerCase()) return;
    await picker.fill(hex);
    await picker.dispatchEvent('input');
    await Promise.all([
        page.waitForResponse(response => response.url().includes('/pengaturan/sekolah') && response.request().method() === 'POST'),
        page.locator('button[type="submit"].primary-button').click(),
    ]);
    await page.waitForLoadState('networkidle');
    await page.reload({ waitUntil: 'networkidle' });
    if ((await picker.inputValue()).toLowerCase() !== hex.toLowerCase()) throw new Error('Warna tidak tersimpan.');
}
try {
    await page.goto(`${base}/login`, { waitUntil: 'networkidle' });
    await page.locator('#identity').fill(credentials.identity);
    await page.locator('#password').fill(credentials.password);
    credentials.password = '';
    await page.locator('button[type="submit"]').click();
    await page.waitForURL('**/dashboard', { timeout: 15000 });
    await page.goto(`${base}/pengaturan/sekolah`, { waitUntil: 'networkidle' });
    original = await page.locator('input[aria-label="Pilih warna dasar sekolah"]').inputValue();
    for (const hex of ['#3157a4', '#047857']) {
        await color(hex);
        for (const [label, url, mode] of [
            ['dashboard-light', '/dashboard', 'light'],
            ['dashboard-dark', '/dashboard', 'dark'],
            ['siswa', '/akademik/siswa', 'light'],
            ['tabel-publik', '/data-siswa', 'light'],
        ]) {
            await page.evaluate(mode => localStorage.setItem('school-suite-theme', mode), mode);
            const response = await page.goto(`${base}${url}`, { waitUntil: 'networkidle' });
            if (!response?.ok()) throw new Error(`Halaman ${url}: HTTP ${response?.status()}`);
            if (await page.locator('html').getAttribute('data-theme') !== mode) throw new Error(`Tema tidak sesuai: ${mode}`);
            await page.evaluate(() => document.fonts.ready);
            const evidence = await page.evaluate(() => ({
                primary: getComputedStyle(document.documentElement).getPropertyValue('--school-primary').trim(),
                overflow: document.documentElement.scrollWidth > innerWidth,
                fontLoaded: document.fonts.check('14px "Plus Jakarta Sans"'),
                tables: document.querySelectorAll('table').length,
            }));
            if (label === 'siswa' || label === 'tabel-publik') {
                if (!evidence.tables) throw new Error(`Tabel tidak tersedia: ${url}`);
            }
            await page.screenshot({ animations: 'disabled', path: path.join(out, `${hex.slice(1)}-${label}.png`) });
            results.push({ hex, label, url, mode, ...evidence });
        }
    }
} finally {
    try {
        if (original) {
            await color(original);
            console.log('Warna dasar dikembalikan:', original);
        }
    } finally {
        fs.writeFileSync(path.join(out, 'verification.json'), JSON.stringify({ results, errors }, null, 2));
        await browser.close();
    }
}
console.log(JSON.stringify({ screenshots: results.length, errors }));
if (errors.length) process.exitCode = 1;
