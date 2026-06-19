<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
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
        $em = $this->createMock(EntityManagerInterface::class);

        ModalAction::make('approve')
            ->validateUsing(static function (object $value, array $submitted, EntityManagerInterface $manager) use (&$calls, $record, $data, $em): null {
                self::assertSame([$record, $data, $em], [$value, $submitted, $manager]);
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
            ->execute($record, $data, $em);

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
            $action->execute(new \stdClass(), [], $this->createMock(EntityManagerInterface::class));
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
            $action->execute(new \stdClass(), [], $this->createMock(EntityManagerInterface::class));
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
            $action->execute(new \stdClass(), [], $this->createMock(EntityManagerInterface::class));
        } finally {
            self::assertFalse($afterCalled);
        }
    }

    public function testBulkLifecycleReceivesExistingHandlerArguments(): void
    {
        $calls = [];
        $ids = ['10', '20'];
        $em = $this->createMock(EntityManagerInterface::class);
        $resource = $this->createMock(AbstractResource::class);

        BulkAction::make('publish')
            ->validateUsing(static function (array $values, EntityManagerInterface $manager) use (&$calls, $ids, $em): null {
                self::assertSame([$ids, $em], [$values, $manager]);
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
            ->execute($ids, $em, $resource);

        self::assertSame(['validate', 'before', 'handle', 'after'], $calls);
    }

    public function testInvalidValidatorReturnTypeIsRejected(): void
    {
        $action = BulkAction::make('publish')->validateUsing(static fn (): bool => true);

        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage('Action validator must return null');

        $action->execute([], $this->createMock(EntityManagerInterface::class), $this->createMock(AbstractResource::class));
    }
}
