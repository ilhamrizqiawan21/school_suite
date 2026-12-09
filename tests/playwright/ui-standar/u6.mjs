import pkg from 'playwright';
import fs from 'fs';
import path from 'path';

const { chromium } = pkg;

const BASE = process.env.PLAYWRIGHT_BASE_URL || 'http://127.0.0.1:8000';
const ADMIN_EMAIL = process.env.PLAYWRIGHT_ADMIN_EMAIL;
const ADMIN_PASSWORD = process.env.PLAYWRIGHT_ADMIN_PASSWORD;

if (!ADMIN_EMAIL || !ADMIN_PASSWORD) {
  console.error('Set PLAYWRIGHT_ADMIN_EMAIL and PLAYWRIGHT_ADMIN_PASSWORD before running this script.');
  process.exit(1);
}

const OUT_DIR = path.resolve('output/playwright/ui-standar/u6');
fs.mkdirSync(OUT_DIR, { recursive: true });

const consoleErrors = [];
const pageErrors = [];

const browser = await chromium.launch({ headless: true, channel: process.env.PLAYWRIGHT_CHANNEL || 'chrome' });
const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const page = await context.newPage();

page.on('console', (msg) => {
  if (msg.type() === 'error') consoleErrors.push(`${page.url()} :: ${msg.text()}`);
});
page.on('pageerror', (err) => {
  pageErrors.push(`${page.url()} :: ${err.message}`);
});

async function setLight() {
  await page.evaluate(() => {
    document.documentElement.setAttribute('data-theme', 'light');
    localStorage.setItem('school-suite-theme', 'light');
  });
  await page.waitForTimeout(150);
}

const demoMatches = {};
async function checkAndShot(name, url) {
  await page.goto(`${BASE}${url}`, { waitUntil: 'networkidle' });
  await setLight();
  const hits = await page.evaluate(() => {
    const text = document.body.innerText || '';
    const m = text.match(/\[DEMO\]|DEMO-|DEMO\*/gi);
    return m ? m.length : 0;
  });
  demoMatches[name] = hits;
  await page.screenshot({ path: path.join(OUT_DIR, `${name}-1440x900-light.png`) });
}

// 1. Login page (verify logo fallback)
await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
await setLight();
const loginLogoInfo = await page.evaluate(() => {
  const img = document.querySelector('.school-brand img');
  return {
    hasImg: Boolean(img),
    src: img?.getAttribute('src') || '',
    naturalWidth: img ? img.naturalWidth : 0,
  };
});
await page.screenshot({ path: path.join(OUT_DIR, 'login-fallback-logo-1440x900-light.png') });

// 2. Public service pages
await checkAndShot('public-ptsp', '/layanan/ptsp');
await checkAndShot('public-complaint', '/layanan/lapor');

// 3. Login as admin
await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
await page.fill('#identity', ADMIN_EMAIL);
await page.fill('#password', ADMIN_PASSWORD);
await page.click('button[type="submit"]');
await page.waitForURL('**/dashboard', { waitUntil: 'commit', timeout: 15000 });
await page.waitForLoadState('networkidle');

// 4. Admin pages
await checkAndShot('dashboard', '/dashboard');
await checkAndShot('students', '/akademik/siswa');
await checkAndShot('spmb', '/spmb/pendaftar');
await checkAndShot('facilities', '/administrasi/sarpras');
await checkAndShot('proposals', '/administrasi/proposal');

await browser.close();

console.log(JSON.stringify({
  loginLogoInfo,
  demoMatches,
  consoleErrors,
  pageErrors,
}, null, 2));
