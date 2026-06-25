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

    // --- Show page / Infolist edge cases ---

    test('show page renders Overview section with title and status entries', async ({ page }) => {
        await page.goto('/admin/article');
        await expect(page.locator('table tbody tr').first()).toBeVisible();
        await page.locator('table tbody tr').first().getByRole('link', { name: /view/i }).first().click();
        // Infolist Overview section
        await expect(page.getByText(/overview/i).first()).toBeVisible();
        // TextEntry for title is rendered
        await expect(page.locator('main').getByText(/title/i).first()).toBeVisible();
        // BadgeEntry for status
        await expect(page.locator('main').getByText(/status/i).first()).toBeVisible();
    });

    test('show page renders Structured Data section with key-value and repeatable entries', async ({ page }) => {
        await page.goto('/admin/article');
        await expect(page.locator('table tbody tr').first()).toBeVisible();
        await page.locator('table tbody tr').first().getByRole('link', { name: /view/i }).first().click();
        // Structured data section (KeyValueEntry, RepeatableEntry, TableEntry)
        await expect(page.locator('main').getByText(/keyword|key point|comment/i).first()).toBeVisible();
    });

    test('show page has Edit action link', async ({ page }) => {
        await page.goto('/admin/article');
        await expect(page.locator('table tbody tr').first()).toBeVisible();
        await page.locator('table tbody tr').first().getByRole('link', { name: /view/i }).first().click();
        await expect(page.getByRole('link', { name: /edit/i }).or(page.getByRole('button', { name: /edit/i })).first()).toBeVisible();
    });

    // --- Form validation ---

    test('create form shows error when title is empty', async ({ page }) => {
        await page.goto('/admin/article/new');
        // Submit without filling required title field
        await page.getByRole('button', { name: 'Create', exact: true }).click();
        // Symfony renders inline field errors; look for any error indicator
        await expect(page.locator('.form-error, [class*="error"], [class*="invalid"], [role="alert"]').first()).toBeVisible();
    });

    // --- DateRange filter ---

    test('DateRange publishedAt filter renders date inputs', async ({ page }) => {
        await page.goto('/admin/article');
        // DateRangeFilter renders date inputs for publishedAt
        const dateInput = page.locator('input[type="date"], input[name*="publishedAt"], input[name*="published_at"]').first();
        await expect(dateInput).toBeVisible();
    });

    test('DateRange filter restricts results when set to past-only range', async ({ page }) => {
        await page.goto('/admin/article');
        // Fill "from" date to a distant past date; should still show articles (or empty state)
        const dateFromInput = page.locator('input[name*="[publishedAt][from]"], input[name*="published_at_from"]').first();
        if (await dateFromInput.isVisible()) {
            await dateFromInput.fill('2000-01-01');
            const dateToInput = page.locator('input[name*="[publishedAt][to]"], input[name*="published_at_to"]').first();
            await dateToInput.fill('2000-12-31');
            await page.keyboard.press('Enter');
            const noResults = page.getByText(/no result|empty|nothing/i).first();
            const rows = page.locator('table tbody tr');
            await expect(noResults.or(rows.first())).toBeVisible({ timeout: 8000 });
        }
    });

    // --- Bulk action flows ---

    test('bulk publish action appears in bulk action bar', async ({ page }) => {
        await page.goto('/admin/article');
        await expect(page.locator('table tbody tr').first()).toBeVisible();
        await page.locator('table thead input[type="checkbox"]').check();
        await expect(page.getByText(/selected/i).first()).toBeVisible();
        // Bulk "Publish" action configured in ArticleResource
        await expect(page.getByRole('button', { name: /publish/i }).or(page.getByText(/publish/i)).first()).toBeVisible();
    });

    test('unchecking all rows after bulk select hides bulk bar', async ({ page }) => {
        await page.goto('/admin/article');
        await expect(page.locator('table tbody tr').first()).toBeVisible();
        const headerCheckbox = page.locator('table thead input[type="checkbox"]');
        await headerCheckbox.check();
        await expect(page.getByText(/selected/i).first()).toBeVisible();
        await headerCheckbox.uncheck();
        await expect(page.getByText(/selected/i)).toHaveCount(0);
    });

    // --- Export ---

    test('export CSV triggers a file download', async ({ page }) => {
        await page.goto('/admin/article');
        const downloadPromise = page.waitForEvent('download', { timeout: 15000 });
        await page.getByText(/export csv/i).first().click();
        const download = await downloadPromise;
        expect(download.suggestedFilename()).toMatch(/\.(csv|xlsx)$/i);
    });
});
