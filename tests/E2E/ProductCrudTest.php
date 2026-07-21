<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\E2E;

use App\Entity\Product;

final class ProductCrudTest extends AdminE2ETestCase
{
    public function testShowPageDisplaysProduct(): void
    {
        $this->loginAs();
        $product = $this->createProduct('Showcase Widget', '77.00');

        $this->visit('/admin/product/'.$product->getId());

        $this->assertResponseIsSuccessful();
        $this->assertPageContains('Showcase Widget');
    }

    public function testCreateProductThroughForm(): void
    {
        $this->loginAs();
        $category = $this->createCategory('E2E Category');

        $page = $this->visit('/admin/product/new');
        $page->waitForLoadState('networkidle');
        $page->locator('input[name="form[name]"]')->fill('Created Widget');
        $page->locator('input[name="form[price]"]')->fill('42.00');
        $page->locator('select[name="form[category]"]')->selectOption((string) $category->getId());
        $page->click('button[name="_redirect"][value="list"]');
        $page->waitForURL('**/admin/product**');

        $this->em->clear();
        $created = $this->em->getRepository(Product::class)->findOneBy(['name' => 'Created Widget']);
        $this->assertNotNull($created);
        $this->assertSame('42.00', $created->getPrice());
    }

    public function testEditProductThroughForm(): void
    {
        $this->loginAs();
        $product = $this->createProduct('Editable Widget', '10.00');

        $page = $this->visit('/admin/product/'.$product->getId().'/edit');
        $page->waitForLoadState('networkidle');
        $page->locator('input[name="form[name]"]')->fill('Renamed Widget');
        $page->locator('button[name="_redirect"][value="list"]')->click();
        $page->waitForURL('**/admin/product**');

        $this->em->clear();
        $updated = $this->em->getRepository(Product::class)->find($product->getId());
        $this->assertNotNull($updated);
        $this->assertSame('Renamed Widget', $updated->getName());
    }
}
