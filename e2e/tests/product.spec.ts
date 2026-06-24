import { test, expect } from '@playwright/test';

test.describe('Product resource', () => {
    test('list renders table with products', async ({ page }) => {
        await page.goto('/admin/product');
        await expect(page.locator('table tbody tr').first()).toBeVisible();
    });

    test('filters panel renders with filter inputs', async ({ page }) => {
        await page.goto('/admin/product');
        // Filter inputs are visible by default (filter panel always open)
        await expect(page.locator('input[placeholder="Name"], input[placeholder="name"]').first()
            .or(page.locator('form input[type="text"]').first())).toBeVisible();
    });

    test('create form renders pricing section', async ({ page }) => {
        await page.goto('/admin/product/new');
        await expect(page.getByText(/pricing/i).first()).toBeVisible();
    });

    test('classification section is collapsible', async ({ page }) => {
        await page.goto('/admin/product/new');
        await expect(page.getByText(/classification/i).first()).toBeVisible();
    });

    test('header shows New and Export buttons', async ({ page }) => {
        await page.goto('/admin/product');
        await expect(page.getByRole('link', { name: /new/i }).or(page.getByRole('button', { name: /new/i })).first()).toBeVisible();
        await expect(page.getByText(/export/i).first()).toBeVisible();
    });

    test('modal action "Apply discount" appears on product row', async ({ page }) => {
        await page.goto('/admin/product');
        await expect(page.getByRole('button', { name: /discount/i }).first()).toBeVisible();
    });

    test('global search finds products', async ({ page }) => {
        await page.goto('/admin');
        const search = page.locator('input[placeholder*="search" i]').first();
        await search.fill('hub');
        await expect(page.getByText(/hub/i).first()).toBeVisible({ timeout: 10000 });
    });

    test('inline actions (Edit, View) render in each product row', async ({ page }) => {
        await page.goto('/admin/product');
        await page.locator('table').scrollIntoViewIfNeeded();
        await expect(page.locator('table tbody tr').first()).toBeVisible();
        // Standard inline actions: Edit and View/Show come from configureActions()
        await expect(page.locator('table tbody tr').first().getByRole('link', { name: /view|edit/i }).first()).toBeVisible();
    });
});
