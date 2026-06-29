<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\Action\BadgeCapableInterface;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\DeleteAction;
use Sensiolabs\LumineAdminBundle\Action\EditAction;
use Sensiolabs\LumineAdminBundle\Action\ModalAction;
use Sensiolabs\LumineAdminBundle\Action\RowAction;
use Sensiolabs\LumineAdminBundle\Action\ShowAction;

final class BadgeCapableTest extends TestCase
{
    // ------------------------------------------------------------------
    // CreateAction
    // ------------------------------------------------------------------

    public function testCreateActionImplementsBadgeCapableInterface(): void
    {
        self::assertInstanceOf(BadgeCapableInterface::class, CreateAction::make());
    }

    public function testCreateActionHasBadgeReturnsFalseByDefault(): void
    {
        self::assertFalse(CreateAction::make()->hasBadge());
    }

    public function testCreateActionWithBadgeIntIsFluentAndResolves(): void
    {
        $dataProvider = $this->createMock(DataProviderInterface::class);
        $action = CreateAction::make();
        $same = $action->withBadge(7);

        self::assertSame($action, $same);
        self::assertTrue($action->hasBadge());
        self::assertSame(7, $action->resolveBadge($dataProvider));
    }

    public function testCreateActionWithBadgeCallableCallsCallableWithEmAndReturns42(): void
    {
        $dataProvider = $this->createMock(DataProviderInterface::class);
        $called = false;

        $action = CreateAction::make()->withBadge(static function (DataProviderInterface $passedDataProvider) use ($dataProvider, &$called): int {
            self::assertSame($dataProvider, $passedDataProvider);
            $called = true;

            return 42;
        });

        self::assertSame(42, $action->resolveBadge($dataProvider));
        self::assertTrue($called);
    }

    public function testCreateActionResolveBadgeReturnsZeroOnCallableException(): void
    {
        $dataProvider = $this->createMock(DataProviderInterface::class);
        $action = CreateAction::make()->withBadge(static fn (DataProviderInterface $dataProvider): never => throw new \RuntimeException('DB down'));

        self::assertSame(0, $action->resolveBadge($dataProvider));
    }

    public function testCreateActionWithBadgeColorStoresAndReturnsColor(): void
    {
        $action = CreateAction::make()->withBadgeColor('red');

        self::assertSame('red', $action->resolveBadgeColor());
    }

    public function testCreateActionDefaultBadgeColorIsGray(): void
    {
        self::assertSame('gray', CreateAction::make()->resolveBadgeColor());
    }

    // ------------------------------------------------------------------
    // RowAction
    // ------------------------------------------------------------------

    public function testRowActionImplementsBadgeCapableInterface(): void
    {
        self::assertInstanceOf(BadgeCapableInterface::class, RowAction::make('test'));
    }

    public function testRowActionHasBadgeReturnsFalseByDefault(): void
    {
        self::assertFalse(RowAction::make('test')->hasBadge());
    }

    public function testRowActionWithBadgeIntIsFluentAndResolves(): void
    {
        $dataProvider = $this->createMock(DataProviderInterface::class);
        $action = RowAction::make('test');
        $same = $action->withBadge(3);

        self::assertSame($action, $same);
        self::assertTrue($action->hasBadge());
        self::assertSame(3, $action->resolveBadge($dataProvider));
    }

    public function testRowActionWithBadgeCallableCallsCallableWithEmAndReturns42(): void
    {
        $dataProvider = $this->createMock(DataProviderInterface::class);
        $called = false;

        $action = RowAction::make('test')->withBadge(static function (DataProviderInterface $passedDataProvider) use ($dataProvider, &$called): int {
            self::assertSame($dataProvider, $passedDataProvider);
            $called = true;

            return 42;
        });

        self::assertSame(42, $action->resolveBadge($dataProvider));
        self::assertTrue($called);
    }

    public function testRowActionResolveBadgeReturnsZeroOnCallableException(): void
    {
        $dataProvider = $this->createMock(DataProviderInterface::class);
        $action = RowAction::make('test')->withBadge(static fn (DataProviderInterface $dataProvider): never => throw new \RuntimeException('DB down'));

        self::assertSame(0, $action->resolveBadge($dataProvider));
    }

    public function testRowActionWithBadgeColorStoresAndReturnsColor(): void
    {
        $action = RowAction::make('test')->withBadgeColor('red');

        self::assertSame('red', $action->resolveBadgeColor());
    }

    public function testRowActionDefaultBadgeColorIsGray(): void
    {
        self::assertSame('gray', RowAction::make('test')->resolveBadgeColor());
    }

    // ------------------------------------------------------------------
    // ModalAction
    // ------------------------------------------------------------------

    public function testModalActionImplementsBadgeCapableInterface(): void
    {
        self::assertInstanceOf(BadgeCapableInterface::class, ModalAction::make('test'));
    }

    public function testModalActionHasBadgeReturnsFalseByDefault(): void
    {
        self::assertFalse(ModalAction::make('test')->hasBadge());
    }

    public function testModalActionWithBadgeIntIsFluentAndResolves(): void
    {
        $dataProvider = $this->createMock(DataProviderInterface::class);
        $action = ModalAction::make('test');
        $same = $action->withBadge(5);

        self::assertSame($action, $same);
        self::assertTrue($action->hasBadge());
        self::assertSame(5, $action->resolveBadge($dataProvider));
    }

    public function testModalActionWithBadgeCallableCallsCallableWithEmAndReturns42(): void
    {
        $dataProvider = $this->createMock(DataProviderInterface::class);
        $called = false;

        $action = ModalAction::make('test')->withBadge(static function (DataProviderInterface $passedDataProvider) use ($dataProvider, &$called): int {
            self::assertSame($dataProvider, $passedDataProvider);
            $called = true;

            return 42;
        });

        self::assertSame(42, $action->resolveBadge($dataProvider));
        self::assertTrue($called);
    }

    public function testModalActionResolveBadgeReturnsZeroOnCallableException(): void
    {
        $dataProvider = $this->createMock(DataProviderInterface::class);
        $action = ModalAction::make('test')->withBadge(static fn (DataProviderInterface $dataProvider): never => throw new \RuntimeException('DB down'));

        self::assertSame(0, $action->resolveBadge($dataProvider));
    }

    public function testModalActionWithBadgeColorStoresAndReturnsColor(): void
    {
        $action = ModalAction::make('test')->withBadgeColor('red');

        self::assertSame('red', $action->resolveBadgeColor());
    }

    public function testModalActionDefaultBadgeColorIsGray(): void
    {
        self::assertSame('gray', ModalAction::make('test')->resolveBadgeColor());
    }

    // ------------------------------------------------------------------
    // EditAction / DeleteAction / ShowAction — inherit from AbstractAction
    // ------------------------------------------------------------------

    public function testEditActionImplementsBadgeCapableInterface(): void
    {
        self::assertInstanceOf(BadgeCapableInterface::class, EditAction::make());
    }

    public function testDeleteActionImplementsBadgeCapableInterface(): void
    {
        self::assertInstanceOf(BadgeCapableInterface::class, DeleteAction::make());
    }

    public function testShowActionImplementsBadgeCapableInterface(): void
    {
        self::assertInstanceOf(BadgeCapableInterface::class, ShowAction::make());
    }
}
