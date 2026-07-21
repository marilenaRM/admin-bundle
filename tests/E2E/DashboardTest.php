<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\E2E;

final class DashboardTest extends AdminE2ETestCase
{
    public function testDashboardExposesResourceNavigation(): void
    {
        $this->loginAs();

        $this->visit('/admin');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('a[href="/admin/product"]');
        $this->assertSelectorExists('a[href="/admin/order"]');
        $this->assertSelectorExists('a[href="/admin/category"]');
    }

    public function testResourceListIsReachableFromNavigation(): void
    {
        $this->loginAs();

        $page = $this->visit('/admin/product');

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('/admin/product', $page->url());
    }
}
