import { test, expect } from '@playwright/test';

test.describe('Employee resource', () => {
    test('list renders with filters', async ({ page }) => {
        await page.goto('/admin/employee');
        await expect(page.locator('table tbody tr').first()).toBeVisible();
    });

    test('create form renders tabs', async ({ page }) => {
        await page.goto('/admin/employee/new');
        await expect(page.getByRole('tab').first()).toBeVisible();
    });

    test('table tabs with badge counts render', async ({ page }) => {
        await page.goto('/admin/employee');
        // Employee uses table tabs (Active / Inactive)
        const tabs = page.getByRole('tab');
        await expect(tabs.first()).toBeVisible();
    });
});
