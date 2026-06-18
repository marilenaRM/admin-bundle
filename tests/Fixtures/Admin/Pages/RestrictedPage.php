<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Fixtures\Admin\Pages;

use Sensiolabs\LumineAdminBundle\Attribute\AsAdminPage;
use Sensiolabs\LumineAdminBundle\Page\AbstractAdminPage;

#[AsAdminPage('/restricted-page', 'Restricted page', role: 'ROLE_SUPER_ADMIN')]
final class RestrictedPage extends AbstractAdminPage
{
    public function getTemplate(): string
    {
        return 'admin/features.html.twig';
    }
}
