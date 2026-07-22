<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\E2E;

final class ActionTooltipTest extends AdminE2ETestCase
{
    public function testRowActionTooltipRendersTranslatedTitle(): void
    {
        $this->loginAs();
        $this->createProduct('Tooltip Widget', '15.00');

        $this->visit('/admin/product');

        $this->assertSelectorExists('a[title="Open the product detail page"]');
        $this->assertSelectorNotExists('a[title="product.action.show_product_tooltip"]');
    }

    public function testActionGroupItemTooltipRendersTranslatedTitle(): void
    {
        $admin = $this->loginAs('order-admin@test.com');
        $this->createOrder($admin);

        $this->visit('/admin/order');

        $this->assertSelectorExists('a[title="View the invoice for this order"]');
        $this->assertSelectorNotExists('a[title="order.action.view_invoice_tooltip"]');
    }
}
