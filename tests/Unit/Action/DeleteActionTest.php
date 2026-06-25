<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\ActionPlacement;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;

final class DeleteActionTest extends TestCase
{
    public function testDefaults(): void
    {
        $action = DeleteAction::make();

        self::assertSame('delete', $action->getName());
        self::assertSame('action.delete', $action->getLabel());
        self::assertSame('trash', $action->getIcon());
        self::assertNull($action->getRequiredRole());
        self::assertSame(ActionPlacement::List, $action->getPlacement());
        self::assertSame('default', $action->getColor());
    }

    public function testRequireRole(): void
    {
        $action = DeleteAction::make()->requireRole('ROLE_SUPER_ADMIN');

        self::assertSame('ROLE_SUPER_ADMIN', $action->getRequiredRole());
    }

    public function testWithDangerColor(): void
    {
        $action = DeleteAction::make()->withColor('danger');

        self::assertSame('danger', $action->getColor());
    }

    public function testWithColorRejectsInvalidValue(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        DeleteAction::make()->withColor('red');
    }

    public function testWithPlacement(): void
    {
        $action = DeleteAction::make()->withPlacement(ActionPlacement::Header);

        self::assertSame(ActionPlacement::Header, $action->getPlacement());
    }

    public function testVisibleConditionCanHideFromUnauthorizedSubjects(): void
    {
        $admin = (object) ['role' => 'admin'];
        $user = (object) ['role' => 'user'];
        $action = DeleteAction::make()->visibleWhen(static fn (mixed $subject): bool => $subject->role === 'admin');

        self::assertTrue($action->isVisible($admin));
        self::assertFalse($action->isVisible($user));
    }

    public function testRequiresConfirmationDefaultsToFalse(): void
    {
        self::assertFalse(DeleteAction::make()->requiresConfirmationPrompt());
    }

    public function testRequiresConfirmation(): void
    {
        $action = DeleteAction::make()->requiresConfirmation();

        self::assertTrue($action->requiresConfirmationPrompt());
    }

    public function testRequiresConfirmationCanBeDisabled(): void
    {
        $action = DeleteAction::make()->requiresConfirmation()->requiresConfirmation(false);

        self::assertFalse($action->requiresConfirmationPrompt());
    }

    public function testFluentChainingReturnsSameInstance(): void
    {
        $action = DeleteAction::make();

        self::assertSame($action, $action->requireRole('ROLE_ADMIN'));
        self::assertSame($action, $action->withPlacement(ActionPlacement::Header));
        self::assertSame($action, $action->withColor('danger'));
        self::assertSame($action, $action->requiresConfirmation());
        self::assertSame($action, $action->visibleWhen(static fn () => true));
        self::assertSame($action, $action->disabledWhen(static fn () => false));
    }
}
