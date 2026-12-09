import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright';

const phase = process.argv[2] ?? 'sesudah';
const base = process.env.PLAYWRIGHT_BASE_URL ?? 'http://127.0.0.1:8000';
const out = path.resolve('output/playwright/t3b', phase);
fs.mkdirSync(out, { recursive: true });

const routes = [
    ['/', 'beranda'],
    ['/layanan/ptsp', 'ptsp'],
    ['/perpustakaan', 'perpustakaan'],
    ['/alumni', 'data-alumni'],
    ['/layanan/legalisir', 'legalisir'],
    ['/layanan/mutasi', 'mutasi'],
];
const viewports = [
    { width: 1440, height: 900 },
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
            const evidence = await page.evaluate(() => ({
                overflow: document.documentElement.scrollWidth > innerWidth,
                fontLoaded: document.fonts.check('14px "Plus Jakarta Sans"'),
                gradients: [...document.querySelectorAll('*')].filter(element => getComputedStyle(element).backgroundImage.includes('gradient')).length,
                sopGradient: [...document.querySelectorAll('[class*="sop-"]')].filter(element => getComputedStyle(element).backgroundImage.includes('gradient')).length,
                title: document.querySelector('h1')?.textContent?.trim() ?? '',
            }));
            report.runs.push({ route, name, viewport: viewport.width, status: response?.status() ?? 200, ...evidence });
            await page.screenshot({ animations: 'disabled', path: path.join(out, `${name}-${viewport.width}.png`), fullPage: true });
        }
        await page.close();
    }
} finally {
    fs.writeFileSync(path.join(out, 'verification.json'), JSON.stringify(report, null, 2));
    await browser.close();
}

console.log(JSON.stringify({ phase, runs: report.runs.length, errors: report.errors.length }));
if (report.errors.length || report.runs.some(run => run.status !== 200 || run.overflow || !run.fontLoaded)) process.exitCode = 1;
