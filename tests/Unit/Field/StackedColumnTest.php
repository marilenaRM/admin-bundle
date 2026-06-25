<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\StackedColumn;
use Sensiolabs\LumineAdminBundle\Field\StackedColumnInterface;
use Sensiolabs\LumineAdminBundle\Field\TextField;

final class StackedColumnTest extends TestCase
{
    public function testMakeReturnsInstance(): void
    {
        $column = StackedColumn::make('identity');

        self::assertInstanceOf(StackedColumn::class, $column);
        self::assertInstanceOf(StackedColumnInterface::class, $column);
    }

    public function testGetNameReturnsConstructorValue(): void
    {
        $column = StackedColumn::make('my_column');

        self::assertSame('my_column', $column->getName());
    }

    public function testDefaultLabelIsEmptyString(): void
    {
        $column = StackedColumn::make('identity');

        self::assertSame('', $column->getLabel());
    }

    public function testWithLabelSetsLabel(): void
    {
        $column = StackedColumn::make('identity')->withLabel('User Identity');

        self::assertSame('User Identity', $column->getLabel());
    }

    public function testWithLabelReturnsSameInstance(): void
    {
        $column = StackedColumn::make('identity');

        self::assertSame($column, $column->withLabel('Label'));
    }

    public function testDefaultStackedFieldsIsEmpty(): void
    {
        $column = StackedColumn::make('identity');

        self::assertSame([], $column->getStackedFields());
    }

    public function testWithFieldsSetsFields(): void
    {
        $name = TextField::make('name');
        $email = TextField::make('email');
        $column = StackedColumn::make('identity')->withFields([$name, $email]);

        self::assertCount(2, $column->getStackedFields());
        self::assertSame($name, $column->getStackedFields()[0]);
        self::assertSame($email, $column->getStackedFields()[1]);
    }

    public function testWithFieldsReturnsSameInstance(): void
    {
        $column = StackedColumn::make('identity');

        self::assertSame($column, $column->withFields([]));
    }

    public function testIsShownOnIndexTrueByDefault(): void
    {
        $column = StackedColumn::make('identity');

        self::assertTrue($column->isShownOnIndex());
    }

    public function testHideOnIndexSetsShownOnIndexToFalse(): void
    {
        $column = StackedColumn::make('identity')->hideOnIndex();

        self::assertFalse($column->isShownOnIndex());
    }

    public function testHideOnIndexReturnsSameInstance(): void
    {
        $column = StackedColumn::make('identity');

        self::assertSame($column, $column->hideOnIndex());
    }

    public function testFluentChaining(): void
    {
        $name = TextField::make('name');

        $column = StackedColumn::make('identity')
            ->withLabel('Identity')
            ->withFields([$name]);

        self::assertSame('identity', $column->getName());
        self::assertSame('Identity', $column->getLabel());
        self::assertCount(1, $column->getStackedFields());
        self::assertTrue($column->isShownOnIndex());
    }
}
