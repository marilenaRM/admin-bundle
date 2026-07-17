<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\Action\ActionInterruptedException;
use Sensiolabs\LumineAdminBundle\Action\BadgeCapableInterface;
use Sensiolabs\LumineAdminBundle\Action\ConditionalActionInterface;
use Sensiolabs\LumineAdminBundle\Action\LifecycleActionInterface;
use Sensiolabs\LumineAdminBundle\Action\ModalAction;
use Sensiolabs\LumineAdminBundle\Action\ModalSecondaryAction;
use Sensiolabs\LumineAdminBundle\Action\ShortcutCapableInterface;
use Sensiolabs\LumineAdminBundle\Action\TooltipActionInterface;
use Sensiolabs\LumineAdminBundle\Field\FieldInterface;

final class ModalActionTest extends TestCase
{
    public function testDefaults(): void
    {
        $action = ModalAction::make('approve');

        self::assertSame('approve', $action->getName());
        self::assertSame('', $action->getLabel());
        self::assertSame('bolt', $action->getIcon());
        self::assertNull($action->getRequiredRole());
        self::assertSame([], $action->getFields());
        self::assertFalse($action->isSlideOver());
        self::assertSame('', $action->getModalIcon());
        self::assertSame('', $action->getModalColor());
        self::assertSame('', $action->getModalHeading());
        self::assertSame('', $action->getModalDescription());
        self::assertSame([], $action->getSecondaryActions());
    }

    public function testImplementsExpectedInterfaces(): void
    {
        $action = ModalAction::make('test');

        self::assertInstanceOf(BadgeCapableInterface::class, $action);
        self::assertInstanceOf(ConditionalActionInterface::class, $action);
        self::assertInstanceOf(LifecycleActionInterface::class, $action);
        self::assertInstanceOf(ShortcutCapableInterface::class, $action);
        self::assertInstanceOf(TooltipActionInterface::class, $action);
    }

    public function testTooltipIsNullByDefault(): void
    {
        self::assertNull(ModalAction::make('approve')->getTooltip());
    }

    public function testWithTooltipStoresValue(): void
    {
        $action = ModalAction::make('approve')->withTooltip('Approve this record');

        self::assertSame('Approve this record', $action->getTooltip());
    }

    public function testWithTooltipReturnsSameInstance(): void
    {
        $action = ModalAction::make('approve');

        self::assertSame($action, $action->withTooltip('Approve this record'));
    }

    public function testChecksRecordPermissionByDefault(): void
    {
        self::assertTrue(ModalAction::make('approve')->checksRecordPermission());
    }

    public function testSkipRecordPermissionCheck(): void
    {
        $action = ModalAction::make('approve')->skipRecordPermissionCheck();

        self::assertFalse($action->checksRecordPermission());
    }

    public function testSetLabel(): void
    {
        $action = ModalAction::make('approve')->setLabel('Approve this record');

        self::assertSame('Approve this record', $action->getLabel());
    }

    public function testSetIcon(): void
    {
        $action = ModalAction::make('approve')->setIcon('check');

        self::assertSame('check', $action->getIcon());
    }

    public function testRequireRole(): void
    {
        $action = ModalAction::make('approve')->requireRole('ROLE_MANAGER');

        self::assertSame('ROLE_MANAGER', $action->getRequiredRole());
    }

    public function testSlideOver(): void
    {
        $action = ModalAction::make('approve')->slideOver();

        self::assertTrue($action->isSlideOver());
    }

    public function testSetModalIcon(): void
    {
        $action = ModalAction::make('approve')->setModalIcon('shield-check');

        self::assertSame('shield-check', $action->getModalIcon());
    }

    public function testSetModalColor(): void
    {
        $action = ModalAction::make('approve')->setModalColor('success');

        self::assertSame('success', $action->getModalColor());
    }

    public function testSetModalHeading(): void
    {
        $action = ModalAction::make('approve')->setModalHeading('Confirm approval');

        self::assertSame('Confirm approval', $action->getModalHeading());
    }

    public function testSetModalDescription(): void
    {
        $action = ModalAction::make('approve')->setModalDescription('This action cannot be undone.');

        self::assertSame('This action cannot be undone.', $action->getModalDescription());
    }

    public function testFormAcceptsFields(): void
    {
        $field = $this->createMock(FieldInterface::class);
        $action = ModalAction::make('approve')->form([$field]);

        self::assertSame([$field], $action->getFields());
    }

    public function testHandlerIsCalledOnExecute(): void
    {
        $called = false;
        $record = new \stdClass();
        $data = ['reason' => 'looks good'];
        $dataProvider = $this->createMock(DataProviderInterface::class);

        ModalAction::make('approve')
            ->handle(static function (object $r, array $d) use (&$called, $record, $data): void {
                self::assertSame($record, $r);
                self::assertSame($data, $d);
                $called = true;
            })
            ->execute($record, $data, $dataProvider);

        self::assertTrue($called);
    }

    public function testActionAliasesHandle(): void
    {
        $called = false;
        $dataProvider = $this->createMock(DataProviderInterface::class);

        ModalAction::make('approve')
            ->action(static function () use (&$called): void {
                $called = true;
            })
            ->execute(new \stdClass(), [], $dataProvider);

        self::assertTrue($called);
    }

    public function testSecondaryActionIsDispatchedWhenNameMatches(): void
    {
        $primaryCalled = false;
        $secondaryCalled = false;
        $record = new \stdClass();
        $dataProvider = $this->createMock(DataProviderInterface::class);

        $secondary = ModalSecondaryAction::make('reject')
            ->action(static function () use (&$secondaryCalled): void {
                $secondaryCalled = true;
            });

        ModalAction::make('approve')
            ->handle(static function () use (&$primaryCalled): void {
                $primaryCalled = true;
            })
            ->addSecondaryAction($secondary)
            ->execute($record, [], $dataProvider, 'reject');

        self::assertFalse($primaryCalled);
        self::assertTrue($secondaryCalled);
    }

    public function testPrimaryHandlerIsCalledWhenSecondaryNameDoesNotMatch(): void
    {
        $primaryCalled = false;
        $dataProvider = $this->createMock(DataProviderInterface::class);

        $secondary = ModalSecondaryAction::make('reject');

        ModalAction::make('approve')
            ->handle(static function () use (&$primaryCalled): void {
                $primaryCalled = true;
            })
            ->addSecondaryAction($secondary)
            ->execute(new \stdClass(), [], $dataProvider, 'unknown');

        self::assertTrue($primaryCalled);
    }

    public function testPrimaryHandlerIsCalledWhenSecondaryNameIsEmpty(): void
    {
        $called = false;
        $dataProvider = $this->createMock(DataProviderInterface::class);

        ModalAction::make('approve')
            ->handle(static function () use (&$called): void {
                $called = true;
            })
            ->execute(new \stdClass(), [], $dataProvider, '');

        self::assertTrue($called);
    }

    public function testAddSecondaryActionIsStoredByName(): void
    {
        $secondary = ModalSecondaryAction::make('reject');
        $action = ModalAction::make('approve')->addSecondaryAction($secondary);

        self::assertSame(['reject' => $secondary], $action->getSecondaryActions());
    }

    public function testValidationInterruptsExecution(): void
    {
        $action = ModalAction::make('approve')
            ->validateUsing(static fn (): string => 'Validation failed');

        $this->expectException(ActionInterruptedException::class);

        $action->execute(new \stdClass(), [], $this->createMock(DataProviderInterface::class));
    }

    public function testBeforeHookRunsBeforeHandler(): void
    {
        $calls = [];
        $dataProvider = $this->createMock(DataProviderInterface::class);

        ModalAction::make('approve')
            ->before(static function () use (&$calls): void {
                $calls[] = 'before';
            })
            ->handle(static function () use (&$calls): void {
                $calls[] = 'handle';
            })
            ->after(static function () use (&$calls): void {
                $calls[] = 'after';
            })
            ->execute(new \stdClass(), [], $dataProvider);

        self::assertSame(['before', 'handle', 'after'], $calls);
    }

    public function testVisibleCondition(): void
    {
        $action = ModalAction::make('approve')
            ->visibleWhen(static fn (mixed $subject): bool => $subject === 'pending');

        self::assertTrue($action->isVisible('pending'));
        self::assertFalse($action->isVisible('approved'));
    }

    public function testDisabledCondition(): void
    {
        $action = ModalAction::make('approve')
            ->disabledWhen(static fn (mixed $subject): bool => $subject === 'locked');

        self::assertTrue($action->isDisabled('locked'));
        self::assertFalse($action->isDisabled('open'));
    }

    public function testFluentChainingReturnsSameInstance(): void
    {
        $action = ModalAction::make('approve');

        self::assertSame($action, $action->setLabel('Approve'));
        self::assertSame($action, $action->setIcon('check'));
        self::assertSame($action, $action->requireRole('ROLE_MANAGER'));
        self::assertSame($action, $action->slideOver());
        self::assertSame($action, $action->setModalIcon('shield'));
        self::assertSame($action, $action->setModalColor('success'));
        self::assertSame($action, $action->setModalHeading('Confirm'));
        self::assertSame($action, $action->setModalDescription('Are you sure?'));
        self::assertSame($action, $action->form([]));
        self::assertSame($action, $action->handle(static fn () => null));
        self::assertSame($action, $action->action(static fn () => null));
        self::assertSame($action, $action->visibleWhen(static fn () => true));
        self::assertSame($action, $action->disabledWhen(static fn () => false));
        self::assertSame($action, $action->requiresConfirmation());
        self::assertSame($action, $action->skipRecordPermissionCheck());
        self::assertSame($action, $action->withTooltip('Confirm?'));
    }
}
