<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\ActionInterface;
use Sensiolabs\LumineAdminBundle\Action\ActionPlacement;
use Sensiolabs\LumineAdminBundle\Action\BadgeCapableInterface;
use Sensiolabs\LumineAdminBundle\Action\ColorableActionInterface;
use Sensiolabs\LumineAdminBundle\Action\ConditionalActionInterface;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\PlaceableActionInterface;
use Sensiolabs\LumineAdminBundle\Action\ShortcutCapableInterface;
use Sensiolabs\LumineAdminBundle\Action\TooltipActionInterface;

final class CreateActionTest extends TestCase
{
    public function testDefaults(): void
    {
        $action = CreateAction::make();

        self::assertSame('create', $action->getName());
        self::assertSame('action.new', $action->getLabel());
        self::assertSame('plus', $action->getIcon());
        self::assertNull($action->getRequiredRole());
        self::assertSame(ActionPlacement::List, $action->getPlacement());
        self::assertSame('default', $action->getColor());
    }

    public function testImplementsExpectedInterfaces(): void
    {
        $action = CreateAction::make();

        self::assertInstanceOf(ActionInterface::class, $action);
        self::assertInstanceOf(BadgeCapableInterface::class, $action);
        self::assertInstanceOf(ConditionalActionInterface::class, $action);
        self::assertInstanceOf(PlaceableActionInterface::class, $action);
        self::assertInstanceOf(ColorableActionInterface::class, $action);
        self::assertInstanceOf(ShortcutCapableInterface::class, $action);
        self::assertInstanceOf(TooltipActionInterface::class, $action);
    }

    public function testRequireRole(): void
    {
        $action = CreateAction::make()->requireRole('ROLE_ADMIN');

        self::assertSame('ROLE_ADMIN', $action->getRequiredRole());
    }

    public function testWithPlacement(): void
    {
        $action = CreateAction::make()->withPlacement(ActionPlacement::Header);

        self::assertSame(ActionPlacement::Header, $action->getPlacement());
    }

    public function testWithColor(): void
    {
        $action = CreateAction::make()->withColor('primary');

        self::assertSame('primary', $action->getColor());
    }

    public function testWithColorRejectsInvalidValue(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        CreateAction::make()->withColor('purple');
    }

    public function testVisibleCondition(): void
    {
        $action = CreateAction::make()->visibleWhen(static fn (mixed $subject): bool => $subject === 'allowed');

        self::assertTrue($action->isVisible('allowed'));
        self::assertFalse($action->isVisible('denied'));
    }

    public function testVisibleByDefault(): void
    {
        $action = CreateAction::make();

        self::assertTrue($action->isVisible());
        self::assertTrue($action->isVisible('anything'));
    }

    public function testDisabledCondition(): void
    {
        $action = CreateAction::make()->disabledWhen(static fn (mixed $subject): bool => $subject === 'locked');

        self::assertTrue($action->isDisabled('locked'));
        self::assertFalse($action->isDisabled('open'));
    }

    public function testNotDisabledByDefault(): void
    {
        $action = CreateAction::make();

        self::assertFalse($action->isDisabled());
    }

    public function testRequiresConfirmation(): void
    {
        $action = CreateAction::make()->requiresConfirmation();

        self::assertTrue($action->requiresConfirmationPrompt());
    }

    public function testDoesNotRequireConfirmationByDefault(): void
    {
        self::assertFalse(CreateAction::make()->requiresConfirmationPrompt());
    }

    public function testFluentChainingReturnsSameInstance(): void
    {
        $action = CreateAction::make();

        self::assertSame($action, $action->requireRole('ROLE_ADMIN'));
        self::assertSame($action, $action->withPlacement(ActionPlacement::Header));
        self::assertSame($action, $action->withColor('danger'));
        self::assertSame($action, $action->requiresConfirmation());
        self::assertSame($action, $action->visibleWhen(static fn () => true));
        self::assertSame($action, $action->disabledWhen(static fn () => false));
    }
}
