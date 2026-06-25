<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Action\ActionPlacement;
use Sensiolabs\LumineAdminBundle\Action\ReplicateAction;

final class ReplicateActionTest extends TestCase
{
    public function testDefaults(): void
    {
        $action = ReplicateAction::make();

        self::assertSame('replicate', $action->getName());
        self::assertSame('action.replicate', $action->getLabel());
        self::assertSame('document-duplicate', $action->getIcon());
        self::assertNull($action->getRequiredRole());
        self::assertSame(ActionPlacement::List, $action->getPlacement());
        self::assertSame('default', $action->getColor());
    }

    public function testRequireRole(): void
    {
        $action = ReplicateAction::make()->requireRole('ROLE_EDITOR');

        self::assertSame('ROLE_EDITOR', $action->getRequiredRole());
    }

    public function testWithPlacement(): void
    {
        $action = ReplicateAction::make()->withPlacement(ActionPlacement::Header);

        self::assertSame(ActionPlacement::Header, $action->getPlacement());
    }

    public function testWithColor(): void
    {
        $action = ReplicateAction::make()->withColor('success');

        self::assertSame('success', $action->getColor());
    }

    public function testWithColorRejectsInvalidValue(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        ReplicateAction::make()->withColor('teal');
    }

    public function testVisibleCondition(): void
    {
        $action = ReplicateAction::make()->visibleWhen(static fn (mixed $subject): bool => $subject === 'published');

        self::assertTrue($action->isVisible('published'));
        self::assertFalse($action->isVisible('draft'));
    }

    public function testDisabledCondition(): void
    {
        $action = ReplicateAction::make()->disabledWhen(static fn (mixed $subject): bool => $subject === 'archived');

        self::assertTrue($action->isDisabled('archived'));
        self::assertFalse($action->isDisabled('active'));
    }

    public function testRequiresConfirmationDefaultsToFalse(): void
    {
        self::assertFalse(ReplicateAction::make()->requiresConfirmationPrompt());
    }

    public function testRequiresConfirmation(): void
    {
        $action = ReplicateAction::make()->requiresConfirmation();

        self::assertTrue($action->requiresConfirmationPrompt());
    }

    public function testFluentChainingReturnsSameInstance(): void
    {
        $action = ReplicateAction::make();

        self::assertSame($action, $action->requireRole('ROLE_ADMIN'));
        self::assertSame($action, $action->withPlacement(ActionPlacement::Header));
        self::assertSame($action, $action->withColor('primary'));
        self::assertSame($action, $action->requiresConfirmation());
        self::assertSame($action, $action->visibleWhen(static fn () => true));
        self::assertSame($action, $action->disabledWhen(static fn () => false));
    }
}
