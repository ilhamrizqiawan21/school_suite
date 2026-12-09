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

const OUT_ROOT = path.resolve('output/playwright/tema-sinkron');
fs.mkdirSync(OUT_ROOT, { recursive: true });

const THEMES = [
  { color: '#3157a4', folder: 'biru-3157a4' },
  { color: '#047857', folder: 'hijau-047857' },
  { color: '#7255ae', folder: 'ungu-7255ae' },
];

const consoleErrors = [];
const expected404Logs = [];
const pageErrors = [];

const browser = await chromium.launch({ headless: true, channel: process.env.PLAYWRIGHT_CHANNEL || 'chrome' });
const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const page = await context.newPage();

page.on('console', (msg) => {
  if (msg.type() === 'error') {
    const entry = `${page.url()} :: ${msg.text()}`;
    if (page.url().includes('/halaman-tidak-ada-404') && msg.text().includes('404')) {
      expected404Logs.push(entry);
    } else {
      consoleErrors.push(entry);
    }
  }
});
page.on('pageerror', (err) => {
  pageErrors.push(`${page.url()} :: ${err.message}`);
});

async function setThemeMode(mode) {
  await page.evaluate((m) => {
    document.documentElement.setAttribute('data-theme', m);
    document.documentElement.style.colorScheme = m;
    localStorage.setItem('school-suite-theme', m);
  }, mode);
  await page.waitForTimeout(150);
}

async function applyBaseColor(hex) {
  await page.goto(`${BASE}/pengaturan/sekolah`, { waitUntil: 'networkidle' });
  const colorInput = page.locator('input[aria-label="Pilih warna dasar sekolah"]');
  const currentHex = (await colorInput.inputValue()).toLowerCase();
  if (currentHex !== hex.toLowerCase()) {
    await colorInput.fill(hex);
    await colorInput.dispatchEvent('input');
    const saveBtn = page.locator('button[type="submit"].primary-button');
    await Promise.all([
      page.waitForResponse((res) => res.url().includes('/pengaturan/sekolah') && res.request().method() === 'POST'),
      saveBtn.click(),
    ]);
    await page.waitForLoadState('networkidle');
  }
}

async function collectTokensAndShot(folder, label, url, options = {}) {
  const { width = 1440, height = 900, mode = 'light', selectorCheck = null, checkTab = false } = options;
  await page.setViewportSize({ width, height });
  await page.goto(`${BASE}${url}`, { waitUntil: 'networkidle' });
  await setThemeMode(mode);

  let focusInfo = null;
  if (checkTab) {
    await page.keyboard.press('Tab');
    focusInfo = await page.evaluate(() => {
      const el = document.activeElement;
      if (!el) return null;
      const cs = getComputedStyle(el);
      return { tag: el.tagName, outline: cs.outline, boxShadow: cs.boxShadow };
    });
  }

  const tokens = await page.evaluate((sel) => {
    const cs = getComputedStyle(document.documentElement);
    const extra = {};
    if (sel) {
      const node = document.querySelector(sel);
      if (node) {
        const ncs = getComputedStyle(node);
        extra.selector = sel;
        extra.backgroundColor = ncs.backgroundColor;
        extra.color = ncs.color;
      }
    }
    return {
      schoolPrimary: cs.getPropertyValue('--school-primary').trim(),
      publicPrimary: cs.getPropertyValue('--public-primary').trim(),
      portalPrimary: cs.getPropertyValue('--portal-primary').trim(),
      portalIdentity: cs.getPropertyValue('--portal-identity').trim(),
      primaryAction: cs.getPropertyValue('--primary-action').trim(),
      ...extra,
    };
  }, selectorCheck);

  const dir = path.join(OUT_ROOT, folder);
  fs.mkdirSync(dir, { recursive: true });
  await page.screenshot({ path: path.join(dir, `${label}.png`) });
  return { label, tokens, focusInfo };
}

let originalColor = '#277450';
const runs = [];

try {
  // Login as admin
  await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
  await page.fill('#identity', ADMIN_EMAIL);
  await page.fill('#password', ADMIN_PASSWORD);
  await page.click('button[type="submit"]');
  await page.waitForURL('**/dashboard', { waitUntil: 'commit', timeout: 15000 });
  await page.waitForLoadState('networkidle');

  // Read original color
  await page.goto(`${BASE}/pengaturan/sekolah`, { waitUntil: 'networkidle' });
  originalColor = await page.locator('input[aria-label="Pilih warna dasar sekolah"]').inputValue();

  for (const theme of THEMES) {
    await applyBaseColor(theme.color);
    const pages = [];
    pages.push(await collectTokensAndShot(theme.folder, 'dashboard-light-1440', '/dashboard', { width: 1440, height: 900, mode: 'light', checkTab: true }));
    pages.push(await collectTokensAndShot(theme.folder, 'dashboard-dark-1440', '/dashboard', { width: 1440, height: 900, mode: 'dark', checkTab: true }));
    pages.push(await collectTokensAndShot(theme.folder, 'dashboard-light-390', '/dashboard', { width: 390, height: 844, mode: 'light' }));
    pages.push(await collectTokensAndShot(theme.folder, 'home-1440', '/', { width: 1440, height: 900, mode: 'light', checkTab: true }));
    pages.push(await collectTokensAndShot(theme.folder, 'home-390', '/', { width: 390, height: 844, mode: 'light' }));
    pages.push(await collectTokensAndShot(theme.folder, 'ptsp-1440', '/layanan/ptsp', { width: 1440, height: 900, mode: 'light', selectorCheck: '.ptsp-topbar' }));
    pages.push(await collectTokensAndShot(theme.folder, 'ptsp-390', '/layanan/ptsp', { width: 390, height: 844, mode: 'light' }));
    pages.push(await collectTokensAndShot(theme.folder, 'form-legalisir-1440', '/layanan/legalisir', { width: 1440, height: 900, mode: 'light' }));
    pages.push(await collectTokensAndShot(theme.folder, 'form-legalisir-390', '/layanan/legalisir', { width: 390, height: 844, mode: 'light' }));
    pages.push(await collectTokensAndShot(theme.folder, 'tabel-siswa-1440', '/data-siswa', { width: 1440, height: 900, mode: 'light' }));
    pages.push(await collectTokensAndShot(theme.folder, 'tabel-siswa-390', '/data-siswa', { width: 390, height: 844, mode: 'light' }));
    pages.push(await collectTokensAndShot(theme.folder, 'error-404-1440', '/halaman-tidak-ada-404', { width: 1440, height: 900, mode: 'light', selectorCheck: '.error-action--primary' }));
    pages.push(await collectTokensAndShot(theme.folder, 'error-404-390', '/halaman-tidak-ada-404', { width: 390, height: 844, mode: 'light' }));

    // Public anonymous context for /login
    const anonCtx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const anonPage = await anonCtx.newPage();
    await anonPage.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
    await anonPage.waitForTimeout(200);
    const loginTokens = await anonPage.evaluate(() => {
      const cs = getComputedStyle(document.documentElement);
      const btn = document.querySelector('button[type="submit"]');
      return {
        schoolPrimary: cs.getPropertyValue('--school-primary').trim(),
        primaryAction: cs.getPropertyValue('--primary-action').trim(),
        submitBg: btn ? getComputedStyle(btn).backgroundColor : '',
      };
    });
    await anonPage.screenshot({ path: path.join(OUT_ROOT, theme.folder, 'login-1440.png') });
    await anonPage.goto(`${BASE}/login?portal=siswa`, { waitUntil: 'networkidle' });
    await anonPage.waitForTimeout(150);
    await anonPage.screenshot({ path: path.join(OUT_ROOT, theme.folder, 'login-siswa-1440.png') });
    await anonPage.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
    await anonPage.setViewportSize({ width: 390, height: 844 });
    await anonPage.screenshot({ path: path.join(OUT_ROOT, theme.folder, 'login-390.png') });
    await anonCtx.close();

    pages.push({ label: 'login-1440', tokens: loginTokens, focusInfo: null });
    runs.push({ color: theme.color, folder: theme.folder, pages });
  }
} finally {
  try {
    await applyBaseColor(originalColor);
  } catch (e) {
    console.error('Failed to restore original color:', e);
  }
  await browser.close();
}

const logPath = path.join(OUT_ROOT, 'verify-log.json');
fs.writeFileSync(logPath, JSON.stringify({ originalColor, runs, consoleErrors, expected404Logs, pageErrors }, null, 2));
console.log(JSON.stringify({ originalColor, consoleErrorCount: consoleErrors.length, expected404Count: expected404Logs.length, pageErrorCount: pageErrors.length, logPath }, null, 2));
if (consoleErrors.length || pageErrors.length) process.exit(1);
