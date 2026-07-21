<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\E2E;

final class ProductListTest extends AdminE2ETestCase
{
    public function testListDisplaysPersistedProducts(): void
    {
        $this->loginAs();
        $this->createProduct('Alpha Keyboard', '49.90');
        $this->createProduct('Beta Mouse', '19.90');
        $this->createProduct('Gamma Monitor', '199.00');

        $this->visit('/admin/product');

        $this->assertResponseIsSuccessful();
        $this->assertPageContains('Alpha Keyboard');
        $this->assertPageContains('Beta Mouse');
        $this->assertPageContains('Gamma Monitor');
    }

    public function testSearchQueryFiltersProducts(): void
    {
        $this->loginAs();
        $this->createProduct('Alpha Keyboard', '49.90');
        $this->createProduct('Beta Mouse', '19.90');

        $this->visit('/admin/product?q=Alpha');

        $this->assertResponseIsSuccessful();
        $this->assertPageContains('Alpha Keyboard');
        $this->assertPageNotContains('Beta Mouse');
    }

    public function testSortLinkIsApplied(): void
    {
        $this->loginAs();
        $this->createProduct('Alpha Keyboard', '49.90');
        $this->createProduct('Beta Mouse', '19.90');

        $page = $this->visit('/admin/product?sort=name&dir=DESC');

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('sort=name', $page->url());
        $this->assertPageContains('Alpha Keyboard');
    }
}
