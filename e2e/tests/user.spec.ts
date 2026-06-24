import { test, expect } from '@playwright/test';

test.describe('User resource', () => {
    test('list renders with users', async ({ page }) => {
        await page.goto('/admin/user');
        await expect(page.locator('table tbody tr').first()).toBeVisible();
    });

    test('create form has name/email flat fields and tabbed sections', async ({ page }) => {
        await page.goto('/admin/user/new');
        await expect(page.locator('input[name*="[name]"]')).toBeVisible();
        await expect(page.locator('input[name*="[email]"]')).toBeVisible();
        await expect(page.getByRole('tab', { name: /security/i })).toBeVisible();
    });

    test('security tab renders password field with confirmation', async ({ page }) => {
        await page.goto('/admin/user/new');
        await page.getByRole('tab', { name: /security/i }).click();
        await expect(page.locator('input[type="password"]').first()).toBeVisible();
    });

    test('import action is accessible', async ({ page }) => {
        await page.goto('/admin/user');
        await expect(page.getByRole('button', { name: /import/i }).or(page.getByRole('link', { name: /import/i }))).toBeVisible();
    });

    test('create user and verify in list', async ({ page }) => {
        await page.goto('/admin/user/new');
        await page.locator('input[name*="[name]"]').fill('E2E Test User');
        await page.locator('input[name*="[email]"]').fill(`e2e-${Date.now()}@test.com`);
        await page.getByRole('tab', { name: /security/i }).click();
        await page.locator('input[type="password"]').first().fill('Password1!');
        await page.locator('input[type="password"]').nth(1).fill('Password1!');
        await page.getByRole('button', { name: 'Create', exact: true }).click();
        await expect(page.getByText('E2E Test User').first()).toBeVisible();
    });
});
