<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Table;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Table\TableSummary;

final class TableSummaryTest extends TestCase
{
    #[DataProvider('operationProvider')]
    public function testOperations(string $operation, int|float $expected): void
    {
        $summary = TableSummary::from($operation);

        self::assertSame(strtoupper($operation), $summary->getDoctrineFunction());
        self::assertSame($expected, $summary->summarize([1, '2', null, 3]));
    }

    public static function operationProvider(): iterable
    {
        yield 'sum' => ['sum', 6.0];
        yield 'average' => ['avg', 2.0];
        yield 'minimum' => ['min', 1.0];
        yield 'maximum' => ['max', 3.0];
        yield 'count' => ['count', 3];
    }

    public function testEmptyAggregateMatchesSqlSemantics(): void
    {
        self::assertNull(TableSummary::sum()->summarize([null]));
        self::assertSame(0, TableSummary::count()->summarize([null]));
    }

    public function testUnsupportedOperationIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        TableSummary::from('median');
    }
}
