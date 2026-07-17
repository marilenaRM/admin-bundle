<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ModalAction;
use Sensiolabs\LumineAdminBundle\Action\RowAction;
use Sensiolabs\LumineAdminBundle\Action\TooltipActionInterface;

final class TooltipActionTest extends TestCase
{
    public function testTooltipIsNullByDefault(): void
    {
        $action = EditAction::make();
        $this->assertNull($action->getTooltip());
    }

    public function testWithTooltipReturnsSelf(): void
    {
        $action = EditAction::make();
        $result = $action->withTooltip('Edit this brand');
        $this->assertSame($action, $result);
    }

    public function testWithTooltipStoresValue(): void
    {
        $action = EditAction::make()->withTooltip('Edit this brand');
        $this->assertSame('Edit this brand', $action->getTooltip());
    }

    public function testAbstractActionImplementsTooltipInterface(): void
    {
        $this->assertInstanceOf(TooltipActionInterface::class, EditAction::make());
    }

    public function testRowActionImplementsTooltipInterface(): void
    {
        $this->assertInstanceOf(TooltipActionInterface::class, RowAction::make('test'));
    }

    public function testRowActionTooltip(): void
    {
        $action = RowAction::make('visit_website')->withTooltip('Visit the brand website');
        $this->assertSame('Visit the brand website', $action->getTooltip());
    }

    public function testModalActionImplementsTooltipInterface(): void
    {
        $this->assertInstanceOf(TooltipActionInterface::class, ModalAction::make('test'));
    }

    public function testModalActionTooltip(): void
    {
        $action = ModalAction::make('cancel_order')->withTooltip('Cancel this order');
        $this->assertSame('Cancel this order', $action->getTooltip());
    }
}
