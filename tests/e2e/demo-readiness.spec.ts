import { expect, test } from '@playwright/test';
import fs from 'node:fs';

// Explicit opt-in: this suite signs into synthetic pilot accounts and rotates
// their temporary passwords through the normal application form.
test.skip(process.env.SCHOOL_DEMO_QA !== '1', 'Requires an explicitly prepared demo installation.');
test.use({ trace: 'off', screenshot: 'off', actionTimeout: 15_000, navigationTimeout: 20_000 });
const base = (process.env.PLAYWRIGHT_BASE_URL ?? 'http://127.0.0.1:8000').replace(/\/$/, '');
const credentials = process.env.SCHOOL_DEMO_CREDENTIALS
    ? JSON.parse(fs.readFileSync(process.env.SCHOOL_DEMO_CREDENTIALS, 'utf8')) as { initial_password: string; password: string; rotated?: string[] }
    : null;

test('public portal, login, and services render at three screen widths', async ({ page }) => {
    test.setTimeout(180_000);
    const failures: string[] = [];
    page.on('pageerror', error => failures.push(error.message));
    page.on('response', response => {
        if (response.status() >= 400 && response.url().startsWith(base + '/')) {
            failures.push(`${response.status()} ${response.url()}`);
        }
    });
    for (const path of ['/', '/login', '/berita', '/data-siswa', '/alumni/direktori', '/perpustakaan', '/layanan/ptsp', '/layanan/lapor', '/ppdb']) {
        const response = await page.goto(base + path, { waitUntil: 'domcontentloaded' });
        expect(response?.status(), path).toBe(200);
        await expect(page.locator('body')).not.toContainText('Terjadi kesalahan sistem');
        const brokenImages = await page.locator('img').evaluateAll(async nodes => {
            const images = nodes as HTMLImageElement[];
            images.forEach(image => { image.loading = 'eager'; });
            await Promise.all(images.map(image => image.decode().catch(() => undefined)));
            return images.filter(image => image.getAttribute('src') && image.naturalWidth === 0).map(image => image.getAttribute('src'));
        });
        expect(brokenImages, `${path}: images`).toEqual([]);
        const favicon = await page.locator('link[rel="icon"]').first().getAttribute('href');
        expect(favicon, `${path}: favicon`).toBeTruthy();
        expect((await page.request.get(new URL(favicon!, page.url()).href)).status()).toBe(200);
        await page.evaluate(() => document.fonts.ready);
        if (await page.locator('.fa-solid').count()) {
            expect(await page.evaluate(() => document.fonts.check('900 16px "Font Awesome 6 Free"')), `${path}: icon font`).toBe(true);
        }
        if (path === '/' || path === '/login') {
            for (const width of [375, 768, 1440]) {
                await page.setViewportSize({ width, height: 900 });
                await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1), { message: `${path} overflow at ${width}px` }).toBe(true);
                await page.screenshot({ path: `output/playwright/demo/${path === '/' ? 'portal' : 'login'}-${width}.png` });
            }
        }
    }
    expect(failures).toEqual([]);
});

for (const [role, identity] of [
    ['admin', 'admin_pilot'], ['operator', 'operator_pilot'], ['principal', 'kepsek_pilot'],
    ['homeroom', 'budi'], ['teacher', 'dewi'], ['counselor', 'rina'], ['student', 'siswa_26001'],
]) {
    test(`${role}: login, dashboard, visible navigation, and logout`, async ({ page }) => {
        test.setTimeout(240_000);
        expect(credentials, 'SCHOOL_DEMO_CREDENTIALS must reference a protected local credentials file').toBeTruthy();
        const errors: string[] = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.goto(base + '/login', { waitUntil: 'domcontentloaded' });
        await page.locator('#identity').fill(identity);
        await page.locator('#password').fill(credentials!.rotated?.includes(identity) ? credentials!.password : credentials!.initial_password);
        await Promise.all([
            page.waitForURL(/\/(ganti-password|dashboard)$/),
            page.locator('button[type="submit"]').click(),
        ]);
        if (new URL(page.url()).pathname.endsWith('/ganti-password')) {
            await page.locator('#current-password').fill(credentials!.initial_password);
            await page.locator('#new-password').fill(credentials!.password);
            await page.locator('#confirm-password').fill(credentials!.password);
            await expect(page.getByText('Kata sandi saat ini benar.')).toBeVisible();
            await page.locator('button[type="submit"]').click();
        }
        await expect(page).toHaveURL(/\/dashboard$/, { timeout: 20_000 });
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('body')).not.toContainText('Terjadi kesalahan sistem');
        const links = await page.locator('nav a[href], aside a[href]').evaluateAll(nodes => [...new Set(nodes.map(node => (node as HTMLAnchorElement).href))]);
        const routes = links.filter(url => url.startsWith(base + '/') && !/logout|keluar|\.pdf|export|unduh|download/.test(url));
        expect(routes.length, `${role}: visible menu destinations`).toBeGreaterThan(0);
        for (const url of routes) {
            const response = await page.goto(url, { waitUntil: 'domcontentloaded' });
            expect(response?.status(), `${role}: ${url}`).toBe(200);
            await expect(page.locator('body')).not.toContainText('Terjadi kesalahan sistem');
        }
        await page.goto(base + '/dashboard', { waitUntil: 'domcontentloaded' });
        await page.screenshot({ path: `output/playwright/demo/dashboard-${role}.png` });
        if (role === 'student') {
            const forbidden = await page.request.get(base + '/users');
            expect([403, 404]).toContain(forbidden.status());
        }
        // Logout uses the same server endpoint and CSRF token as the UI.
        const logout = await page.evaluate(async url => {
            const csrf = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
            return (await fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } })).status;
        }, base + '/logout');
        expect(logout).toBeLessThan(400);
        await page.goto(base + '/dashboard');
        await expect(page).toHaveURL(/\/login$/);
        expect(errors).toEqual([]);
    });
}
