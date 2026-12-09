import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright';

const root = path.resolve('output/playwright/t3');
const out = path.join(root, 'perbandingan');
const pages = ['data-siswa', 'data-alumni', 'legalisir', 'surat-izin', 'mutasi', 'pengaduan', 'cek-kelulusan'];
fs.mkdirSync(out, { recursive: true });

const imageData = (file) => `data:image/png;base64,${fs.readFileSync(file).toString('base64')}`;
const browser = await chromium.launch({ headless: true, channel: 'chrome' });

try {
    for (const name of pages) {
        const before = imageData(path.join(root, 'sebelum', `${name}-1440.png`));
        const after = imageData(path.join(root, 'sesudah', `${name}-1440.png`));
        const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
        await page.setContent(`
            <style>
                * { box-sizing: border-box; }
                body { margin: 0; padding: 24px; background: #edf1f7; font-family: Arial, sans-serif; }
                main { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
                section { min-width: 0; }
                h1 { margin: 0 0 10px; color: #172033; font: 600 18px/1.3 Arial, sans-serif; }
                img { display: block; width: 100%; height: auto; border: 1px solid #c8d1df; background: white; }
            </style>
            <main>
                <section><h1>Sebelum</h1><img src="${before}" alt="${name} sebelum" /></section>
                <section><h1>Sesudah</h1><img src="${after}" alt="${name} sesudah" /></section>
            </main>
        `);
        await page.screenshot({ path: path.join(out, `${name}-1440.png`), fullPage: true });
        await page.close();
    }
} finally {
    await browser.close();
}

console.log(JSON.stringify({ pages: pages.length, output: out }));
