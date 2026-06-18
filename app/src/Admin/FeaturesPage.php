<?php

declare(strict_types=1);

namespace App\Admin;

use Sensiolabs\LumineAdminBundle\Attribute\AsAdminPage;
use Sensiolabs\LumineAdminBundle\Page\AbstractAdminPage;

#[AsAdminPage(
    route: '/features',
    title: 'page.features.title',
    label: 'page.features.label',
    icon: 'sparkles',
    order: 10,
    group: 'nav.group.configuration',
    role: 'ROLE_ADMIN',
)]
final class FeaturesPage extends AbstractAdminPage
{
    public function getTemplate(): string
    {
        return 'admin/features.html.twig';
    }
}
