<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\ActionPlacement;
use Sensiolabs\LumineAdminBundle\Action\EditAction;

final class EditActionTest extends TestCase
{
    public function testDefaults(): void
    {
        $action = EditAction::make();

        self::assertSame('edit', $action->getName());
        self::assertSame('action.edit', $action->getLabel());
        self::assertSame('pencil', $action->getIcon());
        self::assertNull($action->getRequiredRole());
        self::assertSame(ActionPlacement::List, $action->getPlacement());
        self::assertSame('default', $action->getColor());
    }

    public function testRequireRole(): void
    {
        $action = EditAction::make()->requireRole('ROLE_EDITOR');

        self::assertSame('ROLE_EDITOR', $action->getRequiredRole());
    }

    public function testWithPlacement(): void
    {
        $action = EditAction::make()->withPlacement(ActionPlacement::Header);

        self::assertSame(ActionPlacement::Header, $action->getPlacement());
    }

    public function testWithColor(): void
    {
        $action = EditAction::make()->withColor('warning');

        self::assertSame('warning', $action->getColor());
    }

    public function testWithColorRejectsInvalidValue(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        EditAction::make()->withColor('blue');
    }

    public function testVisibleCondition(): void
    {
        $action = EditAction::make()->visibleWhen(static fn (mixed $subject): bool => is_object($subject));

        self::assertTrue($action->isVisible(new \stdClass()));
        self::assertFalse($action->isVisible(null));
    }

    public function testDisabledCondition(): void
    {
        $action = EditAction::make()->disabledWhen(static fn (mixed $subject): bool => $subject === true);

        self::assertTrue($action->isDisabled(true));
        self::assertFalse($action->isDisabled(false));
    }

    public function testRequiresConfirmation(): void
    {
        $action = EditAction::make()->requiresConfirmation();

        self::assertTrue($action->requiresConfirmationPrompt());
    }

    public function testFluentChainingReturnsSameInstance(): void
    {
        $action = EditAction::make();

        self::assertSame($action, $action->requireRole('ROLE_ADMIN'));
        self::assertSame($action, $action->withPlacement(ActionPlacement::Header));
        self::assertSame($action, $action->withColor('success'));
        self::assertSame($action, $action->requiresConfirmation(false));
        self::assertSame($action, $action->visibleWhen(static fn () => true));
        self::assertSame($action, $action->disabledWhen(static fn () => false));
    }
}
