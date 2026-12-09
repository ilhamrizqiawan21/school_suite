import { expect, test } from '@playwright/test';
import fs from 'node:fs';

test.skip(process.env.SCHOOL_DEMO_QA !== '1', 'Requires synthetic demo data.');
test.use({ trace: 'off', screenshot: 'off', actionTimeout: 15_000, navigationTimeout: 20_000 });
const base = (process.env.PLAYWRIGHT_BASE_URL ?? 'http://127.0.0.1:8000').replace(/\/$/, '');
const credentials = process.env.SCHOOL_DEMO_CREDENTIALS
    ? JSON.parse(fs.readFileSync(process.env.SCHOOL_DEMO_CREDENTIALS, 'utf8')) as { password: string }
    : null;

test('teacher can preview and download a Word question pack with the school logo', async ({ page }) => {
    test.setTimeout(90_000);
    expect(credentials).toBeTruthy();
    const errors: string[] = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto(base + '/login');
    await page.locator('#identity').fill('dewi');
    await page.locator('#password').fill(credentials!.password);
    await Promise.all([page.waitForURL(/\/dashboard$/), page.locator('button[type="submit"]').click()]);
    await page.goto(base + '/penilaian/paket-soal');
    await page.getByRole('link', { name: 'Pratinjau dan ekspor paket' }).first().click();
    await expect(page.locator('iframe')).toBeVisible();
    await expect(page.frameLocator('iframe').locator('body')).toContainText('PILIHAN GANDA');
    const downloadPromise = page.waitForEvent('download', { timeout: 30_000 });
    await page.getByRole('button', { name: 'Unduh Word' }).click();
    const download = await downloadPromise;
    expect(download.suggestedFilename()).toMatch(/\.docx$/);
    expect(await download.failure()).toBeNull();
    const file = fs.readFileSync((await download.path())!);
    expect(file.subarray(0, 2).toString()).toBe('PK');
    expect(file.length).toBeGreaterThan(5000);
    await expect(page.locator('[role="alert"]')).toHaveCount(0);
    expect(errors).toEqual([]);
});

test('student can download their published report as a PDF', async ({ page }) => {
    expect(credentials).toBeTruthy();
    await page.goto(base + '/login');
    await page.locator('#identity').fill('siswa_26001');
    await page.locator('#password').fill(credentials!.password);
    await Promise.all([page.waitForURL(/\/dashboard$/), page.locator('button[type="submit"]').click()]);
    const response = await page.request.get(base + '/penilaian/rapor/1/pdf');
    expect(response.status()).toBe(200);
    expect(response.headers()['content-type']).toContain('application/pdf');
    expect((await response.body()).subarray(0, 5).toString()).toBe('%PDF-');
});
