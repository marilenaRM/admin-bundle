<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Page;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Attribute\AsAdminPage;
use Sensiolabs\LumineAdminBundle\Page\AbstractAdminPage;
use Sensiolabs\LumineAdminBundle\Page\AdminPageRegistry;

final class AdminPageRegistryTest extends TestCase
{
    public function testSortsPagesAndFindsThemByRouteName(): void
    {
        $last = new #[AsAdminPage('/last', 'Last', order: 20)] class extends AbstractAdminPage {
            public function getTemplate(): string { return 'last.html.twig'; }
        };
        $first = new #[AsAdminPage('/first', 'First', order: 10)] class extends AbstractAdminPage {
            public function getTemplate(): string { return 'first.html.twig'; }
        };
        $registry = new AdminPageRegistry([$last, $first]);

        self::assertSame([$first, $last], $registry->all());
        self::assertSame($first, $registry->get('admin_page_first'));
    }

    public function testRejectsDuplicateRoutes(): void
    {
        $first = new #[AsAdminPage('/reports', 'First')] class extends AbstractAdminPage {
            public function getTemplate(): string { return 'first.html.twig'; }
        };
        $second = new #[AsAdminPage('/reports/', 'Second')] class extends AbstractAdminPage {
            public function getTemplate(): string { return 'second.html.twig'; }
        };

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Duplicate admin page route');
        (new AdminPageRegistry([$first, $second]))->all();
    }
}
