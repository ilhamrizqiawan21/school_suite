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
const OUT_DIR = path.resolve('output/playwright/ui-standar/u4');
fs.mkdirSync(OUT_DIR, { recursive: true });

const consoleErrors = [];
const pageErrors = [];

const browser = await chromium.launch({ headless: true, channel: 'chrome' });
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

// 1. Login
await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
await page.fill('#identity', ADMIN_EMAIL);
await page.fill('input[type="password"]', ADMIN_PASSWORD);
const [loginResp] = await Promise.all([
  page.waitForResponse((r) => r.url().includes('/login') && r.request().method() === 'POST', { timeout: 10000 }).catch(() => null),
  page.click('button[type="submit"]'),
]);
console.error('LOGIN POST STATUS:', loginResp?.status(), loginResp?.url());
try {
  await page.waitForURL('**/dashboard', { waitUntil: 'commit', timeout: 10000 });
} catch (e) {
  const errText = await page.evaluate(() => document.querySelector('.login-panel')?.innerText || document.body.innerText);
  console.error('LOGIN PANEL:', errText);
  throw e;
}
await page.waitForLoadState('networkidle');

// 2. Measure buttons & take 1440x900 light/dark + 390x844 light screenshots
const pages = [
  { name: 'students', url: '/akademik/siswa' },
  { name: 'users', url: '/pengaturan/pengguna' },
  { name: 'spmb', url: '/spmb/pendaftar' },
  { name: 'public-pages', url: '/situs-publik/halaman' },
];

const buttonMeasurements = {};
const overflowChecks = {};

for (const p of pages) {
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.goto(`${BASE}${p.url}`, { waitUntil: 'networkidle' });
  await setTheme('light');
  await page.screenshot({ path: path.join(OUT_DIR, `${p.name}-1440x900-light.png`), fullPage: false });

  const metrics = await page.evaluate(() => {
    const btns = Array.from(document.querySelectorAll('.ui-button')).filter((el) => {
      const r = el.getBoundingClientRect();
      return r.width > 0 && r.height > 0;
    });
    const sample = btns.slice(0, 12).map((el) => {
      const r = el.getBoundingClientRect();
      const cs = getComputedStyle(el);
      return {
        text: (el.textContent || el.getAttribute('aria-label') || '').trim().slice(0, 24),
        isSm: el.classList.contains('ui-button--sm'),
        isMd: el.classList.contains('ui-button--md'),
        height: Math.round(r.height * 10) / 10,
        radius: cs.borderRadius,
        fontSize: cs.fontSize,
        fontWeight: cs.fontWeight,
      };
    });
    const overflowX = Math.max(0, document.documentElement.scrollWidth - document.documentElement.clientWidth);
    return { sample, overflowX };
  });
  buttonMeasurements[p.name] = metrics.sample;
  overflowChecks[`${p.name}-1440-light`] = metrics.overflowX;

  await setTheme('dark');
  await page.screenshot({ path: path.join(OUT_DIR, `${p.name}-1440x900-dark.png`), fullPage: false });

  await page.setViewportSize({ width: 390, height: 844 });
  await setTheme('light');
  await page.waitForTimeout(200);
  const mobileOverflow = await page.evaluate(() => Math.max(0, document.documentElement.scrollWidth - document.documentElement.clientWidth));
  overflowChecks[`${p.name}-390-light`] = mobileOverflow;
  await page.screenshot({ path: path.join(OUT_DIR, `${p.name}-390x844-light.png`), fullPage: false });
}

await page.setViewportSize({ width: 1440, height: 900 });
await setTheme('light');

// Helper to test dialog keyboard trap + Esc + focus return
async function testDialogKeyboard(name, triggerLocator, dialogSelector) {
  await triggerLocator.focus();
  await triggerLocator.click();
  await page.waitForSelector(dialogSelector, { state: 'visible', timeout: 5000 });
  await page.waitForTimeout(250);

  // Check Tab stays inside dialog
  let stayedInside = true;
  for (let i = 0; i < 15; i++) {
    await page.keyboard.press('Tab');
    const inside = await page.evaluate((sel) => {
      const dlg = document.querySelector(sel);
      return Boolean(dlg && dlg.contains(document.activeElement));
    }, dialogSelector);
    if (!inside) { stayedInside = false; break; }
  }

  // Shift+Tab
  await page.keyboard.press('Shift+Tab');
  const shiftInside = await page.evaluate((sel) => {
    const dlg = document.querySelector(sel);
    return Boolean(dlg && dlg.contains(document.activeElement));
  }, dialogSelector);

  // Press Escape
  await page.keyboard.press('Escape');
  await page.waitForTimeout(250);
  const closed = await page.evaluate((sel) => !document.querySelector(sel), dialogSelector);
  const focusReturned = await triggerLocator.evaluate((el) => document.activeElement === el);
  return { name, stayedInside: stayedInside && shiftInside, closed, focusReturned };
}

const dialogResults = [];

// 3a. Data siswa: Add & Edit + Server validation error
await page.goto(`${BASE}/akademik/siswa`, { waitUntil: 'networkidle' });
const addStudentBtn = page.locator('button:has-text("Tambah siswa")').first();
dialogResults.push(await testDialogKeyboard('Students: Tambah siswa', addStudentBtn, '.student-overlay[role="dialog"]'));

// Server validation error on Tambah siswa (empty NIS)
await addStudentBtn.click();
await page.waitForSelector('.student-overlay[role="dialog"]', { state: 'visible' });
await page.fill('#student-add-name', 'Siswa Uji Validasi');
await page.click('.student-overlay button[type="submit"]');
await page.waitForSelector('.student-overlay .ss-form-field__error', { timeout: 5000 });
const validationCheck = await page.evaluate(() => {
  const errEl = document.querySelector('#student-add-nis-error, .student-overlay .ss-form-field__error');
  const nisInput = document.querySelector('#student-add-nis');
  const topBanner = document.querySelector('.student-overlay .wizard-error, .student-overlay .error-banner');
  return {
    errorText: errEl?.textContent?.trim() || '',
    ariaInvalid: nisInput?.getAttribute('aria-invalid'),
    ariaDescribedBy: nisInput?.getAttribute('aria-describedby'),
    hasTopBanner: Boolean(topBanner),
  };
});
await page.screenshot({ path: path.join(OUT_DIR, 'students-validation-error-1440x900-light.png') });
await page.keyboard.press('Escape');
await page.waitForTimeout(200);

// Edit student modal
const editStudentBtn = page.locator('table.app-table tbody tr button[aria-label*="Edit" i], table.app-table tbody tr button[title*="Edit" i], table.app-table tbody tr button[aria-label*="Ubah" i], table.app-table tbody tr button[title*="Ubah" i]').first();
if (await editStudentBtn.count()) {
  dialogResults.push(await testDialogKeyboard('Students: Edit siswa', editStudentBtn, '.student-overlay[role="dialog"]'));
}

// ConfirmDialog via Delete button on Data siswa
const deleteStudentBtn = page.locator('table.app-table tbody tr button[aria-label*="Hapus" i], table.app-table tbody tr button[title*="Hapus" i]').first();
if (await deleteStudentBtn.count()) {
  dialogResults.push(await testDialogKeyboard('ConfirmDialog (Students Delete)', deleteStudentBtn, '.ss-confirm-overlay'));
}

// 3b. Pengguna: Ubah pengguna
await page.goto(`${BASE}/pengaturan/pengguna`, { waitUntil: 'networkidle' });
const editUserBtn = page.locator('table.app-table tbody tr button[aria-label*="Ubah" i], table.app-table tbody tr button[title*="Ubah" i], table.app-table tbody tr button[aria-label*="Edit" i], table.app-table tbody tr button[title*="Edit" i]').first();
if (await editUserBtn.count()) {
  dialogResults.push(await testDialogKeyboard('Users: Ubah pengguna', editUserBtn, '.user-overlay[role="dialog"]'));
}

// 3c. Situs Publik: SectionEditorDialog
await page.goto(`${BASE}/situs-publik/halaman`, { waitUntil: 'networkidle' });
const firstPageEditLink = page.locator('table.app-table tbody tr a[href*="/situs-publik/halaman/"]').first();
if (await firstPageEditLink.count()) {
  await firstPageEditLink.click();
  await page.waitForLoadState('networkidle');
  const sectionEditBtn = page.locator('button:has-text("Ubah"), button:has-text("Edit"), button[aria-label*="Ubah" i], button[aria-label*="Edit" i]').first();
  if (await sectionEditBtn.count()) {
    dialogResults.push(await testDialogKeyboard('Situs Publik: SectionEditorDialog', sectionEditBtn, '.admin-form-overlay[role="dialog"], [role="dialog"]'));
  }
}

// 4. Real toast success from actual save action on /akademik/siswa (dark & light)
await page.goto(`${BASE}/akademik/siswa`, { waitUntil: 'networkidle' });
const editBtnForToast = page.locator('table.app-table tbody tr button[aria-label*="Edit" i], table.app-table tbody tr button[title*="Edit" i], table.app-table tbody tr button[aria-label*="Ubah" i], table.app-table tbody tr button[title*="Ubah" i]').first();
await editBtnForToast.click();
await page.waitForSelector('#student-edit-birth-place', { state: 'visible', timeout: 5000 });
const origBirthPlace = await page.inputValue('#student-edit-birth-place');
await page.fill('#student-edit-birth-place', origBirthPlace ? `${origBirthPlace} Uji` : 'Banjarbaru');
await setTheme('dark');
await page.click('.student-overlay button[type="submit"]');
await page.waitForSelector('.app-toast--success', { state: 'visible', timeout: 8000 });
await setTheme('dark');
await page.waitForTimeout(250);
await page.screenshot({ path: path.join(OUT_DIR, 'toast-success-real-1440x900-dark.png') });
await setTheme('light');
await page.waitForTimeout(200);
await page.screenshot({ path: path.join(OUT_DIR, 'toast-success-real-1440x900-light.png') });
const hasRealToast = await page.locator('.app-toast--success').count();
// Restore original birth_place
await editBtnForToast.click();
await page.waitForSelector('#student-edit-birth-place', { state: 'visible', timeout: 5000 });
await page.fill('#student-edit-birth-place', origBirthPlace);
await page.click('.student-overlay button[type="submit"]');
await page.waitForTimeout(500);
// Also capture error toast visual (in light & dark) if no real error toast is present
await setTheme('light');
await page.evaluate(() => {
  const stack = document.querySelector('.app-toast-stack') || (() => {
    const d = document.createElement('div');
    d.className = 'app-toast-stack';
    document.querySelector('.app-shell')?.appendChild(d);
    return d;
  })();
  stack.innerHTML = `
    <div class="app-toast app-toast--success" role="status"><span class="app-toast-mark"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg></span><span class="app-toast-message">Perubahan profil sekolah berhasil disimpan.</span><button type="button" class="ui-button ui-button--ghost ui-button--sm ui-button--icon-only app-toast-close" aria-label="Tutup notifikasi">×</button></div>
    <div class="app-toast app-toast--error" role="alert"><span class="app-toast-mark"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg></span><span class="app-toast-message">Gagal menyimpan perubahan. Periksa isian yang ditandai.</span><button type="button" class="ui-button ui-button--ghost ui-button--sm ui-button--icon-only app-toast-close" aria-label="Tutup notifikasi">×</button></div>
  `;
});
await page.waitForTimeout(250);
await page.screenshot({ path: path.join(OUT_DIR, 'toasts-1440x900-light.png') });
await setTheme('dark');
await page.screenshot({ path: path.join(OUT_DIR, 'toasts-1440x900-dark.png') });

await browser.close();

console.log(JSON.stringify({
  buttonMeasurements,
  overflowChecks,
  dialogResults,
  validationCheck,
  hasRealToast,
  consoleErrors,
  pageErrors,
}, null, 2));
