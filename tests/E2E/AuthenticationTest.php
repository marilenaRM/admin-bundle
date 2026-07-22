<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\E2E;

final class AuthenticationTest extends AdminE2ETestCase
{
    public function testPublicLoginPageRenders(): void
    {
        $this->visit('/login');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('#email');
        $this->assertSelectorExists('#password');
    }

    public function testAuthenticatedAdminReachesDashboard(): void
    {
        $this->loginAs('admin@test.com');

        $page = $this->visit('/admin');

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('/admin', $page->url());
        $this->assertSelectorExists('a[href="/admin/product"]');
    }
}
