<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Page;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminPage;
use Sensiolabs\LumineAdminBundle\Page\AbstractAdminPage;

final class AbstractAdminPageTest extends TestCase
{
    public function testExposesAttributeMetadata(): void
    {
        $page = new #[AsAdminPage('/reports/sales', 'Sales report', icon: 'chart', order: 20, group: 'Reports', role: 'ROLE_ANALYST')] class extends AbstractAdminPage {
            public function getTemplate(): string { return 'admin/sales.html.twig'; }
        };

        self::assertSame('/reports/sales', $page->getRoute());
        self::assertSame('admin_page_reports_sales', $page->getRouteName());
        self::assertSame('Sales report', $page->getTitle());
        self::assertSame('Sales report', $page->getLabel());
        self::assertSame('chart', $page->getIcon());
        self::assertSame(20, $page->getOrder());
        self::assertSame('Reports', $page->getGroup());
        self::assertSame('ROLE_ANALYST', $page->getRole());
    }

    public function testRejectsDynamicRoutes(): void
    {
        $page = new #[AsAdminPage('/reports/{id}', 'Report')] class extends AbstractAdminPage {
            public function getTemplate(): string { return 'admin/report.html.twig'; }
        };

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('must be a static path');
        $page->getRoute();
    }
}
