<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\DateField;
use Sensiolabs\LumineAdminBundle\Field\EnumField;
use Sensiolabs\LumineAdminBundle\Field\TextField;

enum TestStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}

final class GroupableFieldTraitTest extends TestCase
{
    public function testDefaultIsNotGroupable(): void
    {
        self::assertFalse(DateField::make('createdAt')->isGroupable());
    }

    public function testGroupableFlipsToTrue(): void
    {
        self::assertTrue(DateField::make('createdAt')->groupable()->isGroupable());
    }

    public function testGroupableReturnsSameInstance(): void
    {
        $field = DateField::make('createdAt');
        self::assertSame($field, $field->groupable());
    }

    public function testGroupableFalseRestoresDefault(): void
    {
        $field = DateField::make('createdAt')->groupable()->groupable(false);
        self::assertFalse($field->isGroupable());
    }

    public function testGetGroupSortValueForDateTimeImmutable(): void
    {
        $field = DateField::make('createdAt');
        self::assertSame('2024-06-15', $field->getGroupSortValue(new \DateTimeImmutable('2024-06-15')));
    }

    public function testGetGroupSortValueForBackedEnum(): void
    {
        $field = EnumField::forEnum('status', TestStatus::class);
        self::assertSame('active', $field->getGroupSortValue(TestStatus::Active));
    }

    public function testGetGroupSortValueForNull(): void
    {
        $field = TextField::make('name');
        self::assertSame('', $field->getGroupSortValue(null));
    }

    public function testGetGroupSortValueForPlainString(): void
    {
        $field = TextField::make('name');
        self::assertSame('hello', $field->getGroupSortValue('hello'));
    }

    public function testGetGroupLabelForDateTimeImmutable(): void
    {
        $field = DateField::make('createdAt');
        self::assertSame('15/06/2024', $field->getGroupLabelFor(new \DateTimeImmutable('2024-06-15')));
    }

    public function testGetGroupLabelForNull(): void
    {
        $field = TextField::make('name');
        self::assertSame('', $field->getGroupLabelFor(null));
    }
}
