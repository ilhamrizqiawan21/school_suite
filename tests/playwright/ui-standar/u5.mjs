import pkg from 'playwright';
import fs from 'fs';
import path from 'path';

const { chromium } = pkg;

const BASE = process.env.PLAYWRIGHT_BASE_URL || 'http://127.0.0.1:8000';
const ADMIN_EMAIL = process.env.PLAYWRIGHT_ADMIN_EMAIL;
const ADMIN_PASSWORD = process.env.PLAYWRIGHT_ADMIN_PASSWORD;
const STUDENT_EMAIL = process.env.PLAYWRIGHT_STUDENT_EMAIL;
const STUDENT_PASSWORD = process.env.PLAYWRIGHT_STUDENT_PASSWORD;

if (!ADMIN_EMAIL || !ADMIN_PASSWORD) {
  console.error('Set PLAYWRIGHT_ADMIN_EMAIL and PLAYWRIGHT_ADMIN_PASSWORD before running this script.');
  process.exit(1);
}

const OUT_DIR = path.resolve('output/playwright/ui-standar/u5');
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

async function setTheme(theme) {
  await page.evaluate((t) => {
    document.documentElement.setAttribute('data-theme', t);
    localStorage.setItem('school-suite-theme', t);
  }, theme);
  await page.waitForTimeout(200);
}

async function measureLowestContrast() {
  return page.evaluate(() => {
    const parseColor = (str) => {
      const m = str.match(/rgba?\((\d+),\s*(\d+),\s*(\d+)(?:,\s*([\d.]+))?\)/);
      if (!m) return null;
      return { r: +m[1], g: +m[2], b: +m[3], a: m[4] === undefined ? 1 : +m[4] };
    };
    const lum = ({ r, g, b }) => {
      const toLin = (c) => {
        const s = c / 255;
        return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
      };
      return 0.2126 * toLin(r) + 0.7152 * toLin(g) + 0.0722 * toLin(b);
    };
    const ratio = (c1, c2) => {
      const l1 = lum(c1);
      const l2 = lum(c2);
      return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
    };
    const effectiveBg = (el) => {
      let cur = el;
      while (cur) {
        const c = parseColor(getComputedStyle(cur).backgroundColor);
        if (c && c.a > 0.1) return c;
        cur = cur.parentElement;
      }
      return { r: 255, g: 255, b: 255, a: 1 };
    };

    let minRatio = 99;
    let minPair = null;
    const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
    let node;
    while ((node = walker.nextNode())) {
      if (!node.textContent || !node.textContent.trim()) continue;
      const el = node.parentElement;
      if (!el) continue;
      const rect = el.getBoundingClientRect();
      if (rect.width === 0 || rect.height === 0) continue;
      const cs = getComputedStyle(el);
      if (cs.visibility === 'hidden' || cs.opacity === '0') continue;
      const fg = parseColor(cs.color);
      const bg = effectiveBg(el);
      if (!fg || !bg || fg.a < 0.5) continue;
      const r = ratio(fg, bg);
      if (r < minRatio) {
        minRatio = r;
        minPair = { text: node.textContent.trim().slice(0, 30), ratio: Math.round(r * 100) / 100, fg: cs.color, bg: `rgb(${bg.r},${bg.g},${bg.b})` };
      }
    }
    return { minRatio: Math.round(minRatio * 100) / 100, minPair };
  });
}

// 1. Login checks (default / madrasah + ?portal=siswa, light/dark, mobile, error placement, contrast)
await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
await setTheme('light');
const loginAudit = await page.evaluate(() => ({
  brandPills: document.querySelectorAll('.brand-pill').length,
  backHomePills: document.querySelectorAll('.back-home-pill').length,
  featureGrids: document.querySelectorAll('.madrasah-feature-grid').length,
  leftArrows: (document.body.innerText.match(/←/g) || []).length,
}));
const loginContrastLight = await measureLowestContrast();
await page.screenshot({ path: path.join(OUT_DIR, 'login-1440x900-light.png') });

await setTheme('dark');
const loginContrastDark = await measureLowestContrast();
await page.screenshot({ path: path.join(OUT_DIR, 'login-1440x900-dark.png') });

await page.setViewportSize({ width: 390, height: 844 });
await setTheme('light');
const loginMobileOverflow = await page.evaluate(() => Math.max(0, document.documentElement.scrollWidth - document.documentElement.clientWidth));
await page.screenshot({ path: path.join(OUT_DIR, 'login-390x844-light.png') });

await page.setViewportSize({ width: 1440, height: 900 });
await page.goto(`${BASE}/login?portal=siswa`, { waitUntil: 'networkidle' });
await setTheme('light');
await page.screenshot({ path: path.join(OUT_DIR, 'login-siswa-1440x900-light.png') });
await setTheme('dark');
await page.screenshot({ path: path.join(OUT_DIR, 'login-siswa-1440x900-dark.png') });

// Wrong credentials test -> single role="alert" above form
await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
await setTheme('light');
await page.fill('#identity', ADMIN_EMAIL);
await page.fill('#password', 'WrongPassword123!');
await page.click('button[type="submit"]');
await page.waitForSelector('.login-alert[role="alert"]', { timeout: 8000 });
const loginErrorCheck = await page.evaluate(() => ({
  alertCount: document.querySelectorAll('[role="alert"]').length,
  alertText: document.querySelector('.login-alert[role="alert"]')?.textContent?.trim() || '',
  fieldErrorsCount: document.querySelectorAll('.ss-form-field__error').length,
}));
await page.screenshot({ path: path.join(OUT_DIR, 'login-error-1440x900-light.png') });

// 2. 404 Error page (light & dark + contrast)
await page.goto(`${BASE}/halaman-tidak-ditemukan-u5-check`, { waitUntil: 'networkidle' });
await setTheme('light');
const err404ContrastLight = await measureLowestContrast();
await page.screenshot({ path: path.join(OUT_DIR, 'error-404-1440x900-light.png') });
await setTheme('dark');
const err404ContrastDark = await measureLowestContrast();
await page.screenshot({ path: path.join(OUT_DIR, 'error-404-1440x900-dark.png') });

// 3. 403 Error page if student credentials provided
let err403ContrastLight = null;
let err403ContrastDark = null;
if (STUDENT_EMAIL && STUDENT_PASSWORD) {
  await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
  await page.fill('#identity', STUDENT_EMAIL);
  await page.fill('#password', STUDENT_PASSWORD);
  await page.click('button[type="submit"]');
  await page.waitForURL('**/dashboard', { waitUntil: 'commit', timeout: 15000 });
  await page.goto(`${BASE}/pengaturan/pengguna`, { waitUntil: 'networkidle' });
  await setTheme('light');
  err403ContrastLight = await measureLowestContrast();
  await page.screenshot({ path: path.join(OUT_DIR, 'error-403-1440x900-light.png') });
  await setTheme('dark');
  err403ContrastDark = await measureLowestContrast();
  await page.screenshot({ path: path.join(OUT_DIR, 'error-403-1440x900-dark.png') });
  // Logout
  await context.clearCookies();
}

// 4. Login as admin for admin checks
await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
await setTheme('light');
await page.fill('#identity', ADMIN_EMAIL);
await page.fill('#password', ADMIN_PASSWORD);
await page.click('button[type="submit"]');
await page.waitForURL('**/dashboard', { waitUntil: 'commit', timeout: 15000 });
await page.waitForLoadState('networkidle');

// 5. Validation message in Indonesian on Data siswa
await page.goto(`${BASE}/akademik/siswa`, { waitUntil: 'networkidle' });
await setTheme('light');
await page.locator('button:has-text("Tambah siswa")').first().click();
await page.waitForSelector('.student-overlay[role="dialog"]', { state: 'visible' });
await page.fill('#student-add-name', 'Siswa Uji Validasi ID');
await page.click('.student-overlay button[type="submit"]');
await page.waitForSelector('#student-add-nis-error', { timeout: 5000 });
const nisErrorText = await page.textContent('#student-add-nis-error');
await page.screenshot({ path: path.join(OUT_DIR, 'students-validation-id-1440x900-light.png') });
await page.keyboard.press('Escape');
await page.waitForTimeout(200);

// 6. Real toast re-capture (after width fix) + close button visibility check
const editBtnForToast = page.locator('table.app-table tbody tr button[aria-label*="Edit" i], table.app-table tbody tr button[title*="Edit" i], table.app-table tbody tr button[aria-label*="Ubah" i], table.app-table tbody tr button[title*="Ubah" i]').first();
await editBtnForToast.click();
await page.waitForSelector('#student-edit-birth-place', { state: 'visible', timeout: 5000 });
const origBirthPlace = await page.inputValue('#student-edit-birth-place');
await page.fill('#student-edit-birth-place', origBirthPlace ? `${origBirthPlace} Uji` : 'Banjarbaru');
await page.click('.student-overlay button[type="submit"]');
await page.waitForSelector('.app-toast--success', { state: 'visible', timeout: 8000 });
await setTheme('dark');
await page.waitForTimeout(250);
const toastRectDark = await page.evaluate(() => {
  const toast = document.querySelector('.app-toast--success');
  const close = toast?.querySelector('.app-toast-close');
  const tr = toast?.getBoundingClientRect();
  const cr = close?.getBoundingClientRect();
  return {
    toastRight: tr ? Math.round(tr.right) : 0,
    closeRight: cr ? Math.round(cr.right) : 0,
    viewportWidth: window.innerWidth,
    fitsViewport: Boolean(tr && cr && tr.right <= window.innerWidth && cr.right <= window.innerWidth),
  };
});
await page.screenshot({ path: path.join(OUT_DIR, 'toast-success-real-1440x900-dark.png') });
await setTheme('light');
await page.waitForTimeout(200);
await page.screenshot({ path: path.join(OUT_DIR, 'toast-success-real-1440x900-light.png') });
// Restore original birth_place
await editBtnForToast.click();
await page.waitForSelector('#student-edit-birth-place', { state: 'visible', timeout: 5000 });
await page.fill('#student-edit-birth-place', origBirthPlace);
await page.click('.student-overlay button[type="submit"]');
await page.waitForTimeout(400);

// 7. Empty states: filtered-empty, first-time empty, permission, error (light & dark)
await page.goto(`${BASE}/akademik/siswa?search=ZZZZ_TIDAK_ADA_U5`, { waitUntil: 'networkidle' });
await setTheme('light');
await page.screenshot({ path: path.join(OUT_DIR, 'empty-filtered-1440x900-light.png') });
await setTheme('dark');
await page.screenshot({ path: path.join(OUT_DIR, 'empty-filtered-1440x900-dark.png') });

// First-time empty (e.g. Situs Publik Riwayat or Jurnal Tanggal Kosong)
await page.goto(`${BASE}/situs-publik/riwayat`, { waitUntil: 'networkidle' });
await setTheme('light');
await page.screenshot({ path: path.join(OUT_DIR, 'empty-firsttime-1440x900-light.png') });
await setTheme('dark');
await page.screenshot({ path: path.join(OUT_DIR, 'empty-firsttime-1440x900-dark.png') });

// Permission & Error StateFeedback states (using StateFeedback markup tokens)
await page.goto(`${BASE}/akademik/siswa?search=ZZZZ_TIDAK_ADA_U5`, { waitUntil: 'networkidle' });
await page.evaluate(() => {
  const el = document.querySelector('.ss-state-feedback');
  if (el) {
    el.className = 'ss-state-feedback ss-state-feedback--permission';
    el.querySelector('.ss-state-feedback__title').textContent = 'Akses tidak diizinkan';
    el.querySelector('.ss-state-feedback__desc').textContent = 'Anda tidak memiliki izin untuk membuka bagian ini. Hubungi administrator sekolah.';
    const act = el.querySelector('.ss-state-feedback__actions');
    if (act) act.remove();
  }
});
await setTheme('light');
await page.screenshot({ path: path.join(OUT_DIR, 'empty-permission-1440x900-light.png') });
await setTheme('dark');
await page.screenshot({ path: path.join(OUT_DIR, 'empty-permission-1440x900-dark.png') });

await page.evaluate(() => {
  const el = document.querySelector('.ss-state-feedback');
  if (el) {
    el.className = 'ss-state-feedback ss-state-feedback--error';
    el.setAttribute('role', 'alert');
    el.querySelector('.ss-state-feedback__title').textContent = 'Gagal memuat data siswa';
    el.querySelector('.ss-state-feedback__desc').textContent = 'Terjadi kendala saat mengambil data dari server. Silakan coba kembali.';
    let act = el.querySelector('.ss-state-feedback__actions');
    if (!act) {
      act = document.createElement('div');
      act.className = 'ss-state-feedback__actions';
      act.innerHTML = '<button type="button" class="ui-button ui-button--secondary ui-button--md">Coba lagi</button>';
      el.appendChild(act);
    }
  }
});
await setTheme('light');
await page.screenshot({ path: path.join(OUT_DIR, 'empty-error-1440x900-light.png') });
await setTheme('dark');
await page.screenshot({ path: path.join(OUT_DIR, 'empty-error-1440x900-dark.png') });

// 8. ChangePassword page
await page.goto(`${BASE}/ganti-password`, { waitUntil: 'networkidle' });
await setTheme('light');
await page.screenshot({ path: path.join(OUT_DIR, 'change-password-1440x900-light.png') });
await setTheme('dark');
await page.screenshot({ path: path.join(OUT_DIR, 'change-password-1440x900-dark.png') });

await browser.close();

console.log(JSON.stringify({
  loginAudit,
  loginMobileOverflow,
  loginContrastLight,
  loginContrastDark,
  loginErrorCheck,
  err404ContrastLight,
  err404ContrastDark,
  err403ContrastLight,
  err403ContrastDark,
  nisErrorText: nisErrorText?.trim(),
  toastRectDark,
  consoleErrors,
  pageErrors,
}, null, 2));
