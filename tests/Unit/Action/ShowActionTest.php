<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\ActionPlacement;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;

final class ShowActionTest extends TestCase
{
    public function testDefaults(): void
    {
        $action = ShowAction::make();

        self::assertSame('show', $action->getName());
        self::assertSame('action.show', $action->getLabel());
        self::assertSame('eye', $action->getIcon());
        self::assertNull($action->getRequiredRole());
        self::assertSame(ActionPlacement::List, $action->getPlacement());
        self::assertSame('default', $action->getColor());
    }

    public function testRequireRole(): void
    {
        $action = ShowAction::make()->requireRole('ROLE_VIEWER');

        self::assertSame('ROLE_VIEWER', $action->getRequiredRole());
    }

    public function testWithPlacement(): void
    {
        $action = ShowAction::make()->withPlacement(ActionPlacement::Header);

        self::assertSame(ActionPlacement::Header, $action->getPlacement());
    }

    public function testWithColor(): void
    {
        $action = ShowAction::make()->withColor('primary');

        self::assertSame('primary', $action->getColor());
    }

    public function testWithColorRejectsInvalidValue(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        ShowAction::make()->withColor('pink');
    }

    public function testVisibleCondition(): void
    {
        $action = ShowAction::make()->visibleWhen(static fn (mixed $subject): bool => $subject !== null);

        self::assertTrue($action->isVisible(new \stdClass()));
        self::assertFalse($action->isVisible(null));
    }

    public function testDisabledCondition(): void
    {
        $action = ShowAction::make()->disabledWhen(static fn (): bool => true);

        self::assertTrue($action->isDisabled());
    }

    public function testNotDisabledByDefault(): void
    {
        self::assertFalse(ShowAction::make()->isDisabled());
    }

    public function testFluentChainingReturnsSameInstance(): void
    {
        $action = ShowAction::make();

        self::assertSame($action, $action->requireRole('ROLE_ADMIN'));
        self::assertSame($action, $action->withPlacement(ActionPlacement::Header));
        self::assertSame($action, $action->withColor('success'));
        self::assertSame($action, $action->visibleWhen(static fn () => true));
        self::assertSame($action, $action->disabledWhen(static fn () => false));
    }
}
