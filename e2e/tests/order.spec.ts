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

    // --- Wizard flow edge cases ---

    test('wizard step 1 shows customer and status fields', async ({ page }) => {
        await page.goto('/admin/order/new');
        // Step 1: Customer + Status (from OrderResource configureFields)
        await expect(page.getByText(/customer/i).first()).toBeVisible();
        await expect(page.getByText(/status/i).first()).toBeVisible();
    });

    test('wizard advances to step 2 after clicking Next', async ({ page }) => {
        await page.goto('/admin/order/new');
        // Click Next to advance to step 2 (Information)
        await page.getByRole('button', { name: /next/i }).click();
        // Step 2 shows order date / information
        await expect(page.getByText(/information|date/i).first()).toBeVisible({ timeout: 5000 });
    });

    test('wizard shows Back button on step 2', async ({ page }) => {
        await page.goto('/admin/order/new');
        await page.getByRole('button', { name: /next/i }).click();
        await expect(page.getByRole('button', { name: /back|previous/i })).toBeVisible({ timeout: 5000 });
    });

    test('wizard going back from step 2 returns to step 1', async ({ page }) => {
        await page.goto('/admin/order/new');
        await page.getByRole('button', { name: /next/i }).click();
        await page.getByRole('button', { name: /back|previous/i }).click();
        // Back on step 1: customer field visible again
        await expect(page.getByText(/customer/i).first()).toBeVisible({ timeout: 5000 });
    });

    test('wizard advances to step 3 (items) after step 2 Next', async ({ page }) => {
        await page.goto('/admin/order/new');
        await page.getByRole('button', { name: /next/i }).click();
        await page.getByRole('button', { name: /next/i }).click();
        // Step 3: Items (RepeaterField)
        await expect(page.getByText(/item|product|qty/i).first()).toBeVisible({ timeout: 5000 });
    });

    test('wizard step 3 has a Create/Save button on final step', async ({ page }) => {
        await page.goto('/admin/order/new');
        // Navigate through all 3 steps
        await page.getByRole('button', { name: /next/i }).click();
        await page.getByRole('button', { name: /next/i }).click();
        // Final step should have Create or Save button
        await expect(page.getByRole('button', { name: /create|save/i }).first()).toBeVisible({ timeout: 5000 });
    });

    // --- Show page / infolist ---

    test('show page renders order details', async ({ page }) => {
        await page.goto('/admin/order');
        await expect(page.locator('table tbody tr').first()).toBeVisible();
        await page.locator('table tbody tr').first().getByRole('link', { name: /view/i }).first().click();
        // Show page renders order info
        await expect(page.locator('main').getByText(/customer|status|order/i).first()).toBeVisible();
    });

    // --- Table group switching ---

    test('group by selector is visible on order list', async ({ page }) => {
        await page.goto('/admin/order');
        // OrderResource configures TableGroups (createdAt, status)
        await expect(page.getByText(/group by|order date|status/i).first()
            .or(page.locator('[data-controller*="group"], select[name*="group"]').first())).toBeVisible();
    });

    // --- Modal action ---

    test('cancel order modal action is visible on non-cancelled orders', async ({ page }) => {
        await page.goto('/admin/order');
        await expect(page.locator('table tbody tr').first()).toBeVisible();
        // ModalAction "cancelOrder" is configured per row
        await expect(page.getByRole('button', { name: /cancel/i }).first()).toBeVisible();
    });
});
