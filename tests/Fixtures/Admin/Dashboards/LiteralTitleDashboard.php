<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin\Dashboards;

use Sensiolabs\LumineAdminBundle\Attribute\AsDashboard;
use Sensiolabs\LumineAdminBundle\Dashboard\AbstractDashboard;

#[AsDashboard(slug: 'literal-title', label: 'Literal Title Fixture')]
final class LiteralTitleDashboard extends AbstractDashboard
{
    public function getTitle(): string
    {
        return 'Untranslated Fixture Title';
    }

    public function getSubtitle(): string
    {
        return 'Untranslated fixture subtitle';
    }

    public function configureWidgets(): array
    {
        return [];
    }
}
