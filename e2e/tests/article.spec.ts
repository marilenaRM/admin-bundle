import { test, expect } from '@playwright/test';

test.describe('Article resource', () => {
    test('list renders with table tabs (All / Draft / Published / Archived)', async ({ page }) => {
        await page.goto('/admin/article');
        for (const tab of ['All', 'Draft', 'Published', 'Archived']) {
            await expect(page.getByRole('tab', { name: tab, exact: false })).toBeVisible();
        }
    });

    test('header shows Export CSV and LinkAction pointing to Symfony blog', async ({ page }) => {
        await page.goto('/admin/article');
        await expect(page.getByText(/export csv/i).first()).toBeVisible();
        const blogLink = page.getByRole('link', { name: /symfony blog/i });
        await expect(blogLink).toBeVisible();
        await expect(blogLink).toHaveAttribute('href', 'https://symfony.com/blog');
        await expect(blogLink).toHaveAttribute('target', '_blank');
    });

    test('filters panel renders with filter inputs', async ({ page }) => {
        await page.goto('/admin/article');
        // Filter panel is visible by default; check for filter inputs by placeholder
        await expect(page.locator('input[placeholder="Title"], input[placeholder="title"]').first()).toBeVisible();
    });

    test('create form renders tabs (Content / Publication / Metadata)', async ({ page }) => {
        await page.goto('/admin/article/new');
        for (const tab of ['Content', 'Publication', 'Metadata']) {
            await expect(page.getByRole('tab', { name: tab, exact: false })).toBeVisible();
        }
    });

    test('content tab shows info callout with guidelines', async ({ page }) => {
        await page.goto('/admin/article/new');
        await page.getByRole('tab', { name: 'Content', exact: false }).click();
        await expect(page.getByText('Content Guidelines')).toBeVisible();
        await expect(page.locator('[role="note"]').first()).toBeVisible();
    });

    test('publication tab shows warning callout', async ({ page }) => {
        await page.goto('/admin/article/new');
        await page.getByRole('tab', { name: 'Publication', exact: false }).click();
        await expect(page.getByText('Archiving Notice')).toBeVisible();
        await expect(page.locator('[role="alert"]').first()).toBeVisible();
    });

    test('create article and verify in list', async ({ page }) => {
        const title = `E2E Article ${Date.now()}`;
        await page.goto('/admin/article/new');
        await page.getByRole('tab', { name: 'Content', exact: false }).click();
        await page.locator('input[name*="[title]"]').fill(title);
        await page.getByRole('button', { name: 'Create', exact: true }).click();
        await expect(page.locator('main').getByText(title).first()).toBeVisible();
    });

    test('show page renders article infolist', async ({ page }) => {
        await page.goto('/admin/article');
        await page.getByRole('link', { name: 'View', exact: true }).first().click();
        // Infolist renders entries in definition-like containers
        await expect(page.locator('main').getByText(/title|content|status/i).first()).toBeVisible();
    });

    test('bulk delete action is available after selecting rows', async ({ page }) => {
        await page.goto('/admin/article');
        await page.locator('table thead input[type="checkbox"]').check();
        // Bulk action bar shows "N selected" or a bulk delete button
        await expect(page.getByText(/selected/i).first()).toBeVisible();
    });
});
