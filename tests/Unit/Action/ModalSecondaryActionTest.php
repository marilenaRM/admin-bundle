<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\Action\ModalSecondaryAction;

final class ModalSecondaryActionTest extends TestCase
{
    public function testDefaults(): void
    {
        $action = ModalSecondaryAction::make('reject');

        self::assertSame('reject', $action->getName());
        self::assertSame('', $action->getLabel());
    }

    public function testSetLabel(): void
    {
        $action = ModalSecondaryAction::make('reject')->setLabel('Reject this request');

        self::assertSame('Reject this request', $action->getLabel());
    }

    public function testHandlerIsCalledOnExecute(): void
    {
        $called = false;
        $record = new \stdClass();
        $data = ['reason' => 'invalid'];
        $dataProvider = $this->createMock(DataProviderInterface::class);

        ModalSecondaryAction::make('reject')
            ->action(static function (object $r, array $d, DataProviderInterface $passedDataProvider) use (&$called, $record, $data, $dataProvider): void {
                self::assertSame($record, $r);
                self::assertSame($data, $d);
                self::assertSame($dataProvider, $passedDataProvider);
                $called = true;
            })
            ->execute($record, $data, $dataProvider);

        self::assertTrue($called);
    }

    public function testDefaultHandlerDoesNothingOnExecute(): void
    {
        $dataProvider = $this->createMock(DataProviderInterface::class);

        // Should not throw
        ModalSecondaryAction::make('reject')->execute(new \stdClass(), [], $dataProvider);

        self::assertTrue(true);
    }

    public function testHandlerCanBeReplacedWithNewAction(): void
    {
        $calls = [];
        $dataProvider = $this->createMock(DataProviderInterface::class);

        $action = ModalSecondaryAction::make('reject')
            ->action(static function () use (&$calls): void {
                $calls[] = 'first';
            })
            ->action(static function () use (&$calls): void {
                $calls[] = 'second';
            });

        $action->execute(new \stdClass(), [], $dataProvider);

        self::assertSame(['second'], $calls);
    }

    public function testMakeCreatesDistinctInstances(): void
    {
        $a = ModalSecondaryAction::make('approve');
        $b = ModalSecondaryAction::make('reject');

        self::assertNotSame($a, $b);
        self::assertSame('approve', $a->getName());
        self::assertSame('reject', $b->getName());
    }

    public function testFluentChainingReturnsSameInstance(): void
    {
        $action = ModalSecondaryAction::make('reject');

        self::assertSame($action, $action->setLabel('Reject'));
        self::assertSame($action, $action->action(static fn () => null));
    }
}
