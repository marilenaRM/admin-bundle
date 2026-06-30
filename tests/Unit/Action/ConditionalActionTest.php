<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Action;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\Action\BulkAction;
use Sensiolabs\LumineAdminBundle\Action\CreateAction;
use Sensiolabs\LumineAdminBundle\Action\ModalAction;
use Sensiolabs\LumineAdminBundle\Action\RowAction;

final class ConditionalActionTest extends TestCase
{
    public function testConditionsAndConfirmationAreSharedByActionTypes(): void
    {
        $subject = new \stdClass();
        $actions = [
            CreateAction::make(),
            RowAction::make('open'),
            ModalAction::make('approve'),
            BulkAction::make('publish'),
        ];

        foreach ($actions as $action) {
            $same = $action
                ->visibleWhen(static fn (mixed $value): bool => $subject === $value)
                ->disabledWhen(static fn (mixed $value): bool => null === $value)
                ->requiresConfirmation();

            self::assertSame($action, $same);
            self::assertTrue($action->isVisible($subject));
            self::assertFalse($action->isVisible(new \stdClass()));
            self::assertTrue($action->isDisabled());
            self::assertFalse($action->isDisabled($subject));
            self::assertTrue($action->requiresConfirmationPrompt());
        }
    }

    public function testHandleAliasesExecuteModalAndBulkHandlers(): void
    {
        $calls = [];
        $dataProvider = $this->createMock(DataProviderInterface::class);
        $record = new \stdClass();

        ModalAction::make('approve')
            ->handle(static function (object $handledRecord, array $data) use (&$calls): void {
                $calls[] = [$handledRecord, $data];
            })
            ->execute($record, ['approved' => true], $dataProvider);

        $resource = $this->createMock(\Sensiolabs\LumineAdminBundle\Resource\AbstractResource::class);
        BulkAction::make('publish')
            ->handle(static function (array $ids) use (&$calls): void {
                $calls[] = $ids;
            })
            ->execute(['1', '2'], $dataProvider, $resource);

        self::assertSame([[$record, ['approved' => true]], ['1', '2']], $calls);
    }
}
