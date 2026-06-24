import { test, expect } from '@playwright/test';

test.describe('Order resource', () => {
    test('list renders', async ({ page }) => {
        await page.goto('/admin/order');
        await expect(page.locator('table tbody tr').first()).toBeVisible();
    });

    test('create form renders wizard steps', async ({ page }) => {
        await page.goto('/admin/order/new');
        // Wizard renders step navigation
        await expect(page.locator('[data-controller*="wizard"], [class*="wizard"], [role="tablist"]').first()).toBeVisible();
    });

    test('wizard has Next button to advance steps', async ({ page }) => {
        await page.goto('/admin/order/new');
        await expect(page.getByRole('button', { name: /next/i })).toBeVisible();
    });
});
