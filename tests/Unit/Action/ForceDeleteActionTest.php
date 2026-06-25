<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\ActionPlacement;
use Sensiolabs\LumineAdminBundle\Action\ForceDeleteAction;

final class ForceDeleteActionTest extends TestCase
{
    public function testDefaults(): void
    {
        $action = ForceDeleteAction::make();

        self::assertSame('force_delete', $action->getName());
        self::assertSame('action.force_delete', $action->getLabel());
        self::assertSame('trash', $action->getIcon());
        self::assertNull($action->getRequiredRole());
        self::assertSame(ActionPlacement::List, $action->getPlacement());
        self::assertSame('default', $action->getColor());
    }

    public function testRequireRole(): void
    {
        $action = ForceDeleteAction::make()->requireRole('ROLE_SUPER_ADMIN');

        self::assertSame('ROLE_SUPER_ADMIN', $action->getRequiredRole());
    }

    public function testWithDangerColor(): void
    {
        $action = ForceDeleteAction::make()->withColor('danger');

        self::assertSame('danger', $action->getColor());
    }

    public function testWithColorRejectsInvalidValue(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        ForceDeleteAction::make()->withColor('crimson');
    }

    public function testWithPlacement(): void
    {
        $action = ForceDeleteAction::make()->withPlacement(ActionPlacement::Header);

        self::assertSame(ActionPlacement::Header, $action->getPlacement());
    }

    public function testVisibleCondition(): void
    {
        $trashed = (object) ['deleted' => true];
        $active = (object) ['deleted' => false];

        $action = ForceDeleteAction::make()->visibleWhen(static fn (mixed $subject): bool => $subject->deleted === true);

        self::assertTrue($action->isVisible($trashed));
        self::assertFalse($action->isVisible($active));
    }

    public function testRequiresConfirmationDefaultsToFalse(): void
    {
        self::assertFalse(ForceDeleteAction::make()->requiresConfirmationPrompt());
    }

    public function testRequiresConfirmation(): void
    {
        $action = ForceDeleteAction::make()->requiresConfirmation();

        self::assertTrue($action->requiresConfirmationPrompt());
    }

    public function testFluentChainingReturnsSameInstance(): void
    {
        $action = ForceDeleteAction::make();

        self::assertSame($action, $action->requireRole('ROLE_SUPER_ADMIN'));
        self::assertSame($action, $action->withPlacement(ActionPlacement::Header));
        self::assertSame($action, $action->withColor('danger'));
        self::assertSame($action, $action->requiresConfirmation());
        self::assertSame($action, $action->visibleWhen(static fn () => true));
        self::assertSame($action, $action->disabledWhen(static fn () => false));
    }
}
