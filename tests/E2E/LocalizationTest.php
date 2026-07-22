<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\E2E;

final class LocalizationTest extends AdminE2ETestCase
{
    public function testLocaleSwitcherSwitchesToFrench(): void
    {
        $this->loginAs();

        $page = $this->visit('/admin');
        $page->waitForLoadState('networkidle');
        $page->locator('#lumine-locale-switcher')->selectOption('fr');
        $page->waitForLoadState('networkidle');

        $this->visit('/admin');

        $this->assertSelectorExists('html[lang="fr"]');
    }
}
