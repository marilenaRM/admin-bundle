<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\Action\ActionInterruptedException;
use Sensiolabs\LumineAdminBundle\Action\BulkAction;
use Sensiolabs\LumineAdminBundle\Action\ModalAction;
use Sensiolabs\LumineAdminBundle\Resource\AbstractResource;
use Symfony\Component\Translation\TranslatableMessage;

final class LifecycleActionTest extends TestCase
{
    public function testModalLifecycleRunsInOrderWithHandlerArguments(): void
    {
        $calls = [];
        $record = new \stdClass();
        $data = ['total' => 42];
        $dataProvider = $this->createMock(DataProviderInterface::class);

        ModalAction::make('approve')
            ->validateUsing(static function (object $value, array $submitted, DataProviderInterface $dp) use (&$calls, $record, $data, $dataProvider): null {
                self::assertSame([$record, $data, $dataProvider], [$value, $submitted, $dp]);
                $calls[] = 'validate';

                return null;
            })
            ->before(static function () use (&$calls): void {
                $calls[] = 'before';
            })
            ->handle(static function () use (&$calls): void {
                $calls[] = 'handle';
            })
            ->after(static function () use (&$calls): void {
                $calls[] = 'after';
            })
            ->execute($record, $data, $dataProvider);

        self::assertSame(['validate', 'before', 'handle', 'after'], $calls);
    }

    public function testValidationMessageInterruptsBeforeExecution(): void
    {
        $calls = [];
        $action = ModalAction::make('approve')
            ->validateUsing(static fn (): TranslatableMessage => new TranslatableMessage('expense.total_positive'))
            ->before(static function () use (&$calls): void {
                $calls[] = 'before';
            })
            ->handle(static function () use (&$calls): void {
                $calls[] = 'handle';
            })
            ->after(static function () use (&$calls): void {
                $calls[] = 'after';
            });

        try {
            $action->execute(new \stdClass(), [], $this->createMock(DataProviderInterface::class));
            self::fail('The validation should interrupt the action.');
        } catch (ActionInterruptedException $exception) {
            self::assertInstanceOf(TranslatableMessage::class, $exception->getReason());
        }

        self::assertSame([], $calls);
    }

    public function testBeforeHookCanExplicitlyInterruptExecution(): void
    {
        $handled = false;
        $action = ModalAction::make('approve')
            ->before(static fn () => throw new ActionInterruptedException('Approval is closed.'))
            ->handle(static function () use (&$handled): void {
                $handled = true;
            });

        $this->expectException(ActionInterruptedException::class);
        $this->expectExceptionMessage('Approval is closed.');

        try {
            $action->execute(new \stdClass(), [], $this->createMock(DataProviderInterface::class));
        } finally {
            self::assertFalse($handled);
        }
    }

    public function testHandlerExceptionSkipsAfterHook(): void
    {
        $afterCalled = false;
        $action = ModalAction::make('approve')
            ->handle(static fn () => throw new \RuntimeException('Failure'))
            ->after(static function () use (&$afterCalled): void {
                $afterCalled = true;
            });

        $this->expectException(\RuntimeException::class);

        try {
            $action->execute(new \stdClass(), [], $this->createMock(DataProviderInterface::class));
        } finally {
            self::assertFalse($afterCalled);
        }
    }

    public function testBulkLifecycleReceivesExistingHandlerArguments(): void
    {
        $calls = [];
        $ids = ['10', '20'];
        $dataProvider = $this->createMock(DataProviderInterface::class);
        $resource = $this->createMock(AbstractResource::class);

        BulkAction::make('publish')
            ->validateUsing(static function (array $values, DataProviderInterface $dp) use (&$calls, $ids, $dataProvider): null {
                self::assertSame([$ids, $dataProvider], [$values, $dp]);
                $calls[] = 'validate';

                return null;
            })
            ->before(static function () use (&$calls): void {
                $calls[] = 'before';
            })
            ->handle(static function () use (&$calls): void {
                $calls[] = 'handle';
            })
            ->after(static function () use (&$calls): void {
                $calls[] = 'after';
            })
            ->execute($ids, $dataProvider, $resource);

        self::assertSame(['validate', 'before', 'handle', 'after'], $calls);
    }

    public function testInvalidValidatorReturnTypeIsRejected(): void
    {
        $action = BulkAction::make('publish')->validateUsing(static fn (): bool => true);

        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage('Action validator must return null');

        $action->execute([], $this->createMock(DataProviderInterface::class), $this->createMock(AbstractResource::class));
    }
}
