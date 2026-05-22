<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use Sensiolabs\LumineAdminBundle\Field\LayoutTag;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AbstractFieldTest extends TestCase
{
    public function testGetName(): void
    {
        $field = TextField::new('firstName');
        self::assertSame('firstName', $field->getName());
    }

    public function testGetLabelGeneratedFromCamelCase(): void
    {
        self::assertSame('First Name', TextField::new('firstName')->getLabel());
        self::assertSame('Email', TextField::new('email')->getLabel());
        self::assertSame('Created At', TextField::new('createdAt')->getLabel());
    }

    public function testSetLabelOverridesGenerated(): void
    {
        $field = TextField::new('firstName')->setLabel('Prénom');
        self::assertSame('Prénom', $field->getLabel());
    }

    public function testIsSortableDefaultsFalse(): void
    {
        self::assertFalse(TextField::new('name')->isSortable());
    }

    public function testSetSortable(): void
    {
        self::assertTrue(TextField::new('name')->setSortable()->isSortable());
        self::assertFalse(TextField::new('name')->setSortable(false)->isSortable());
    }

    public function testIsSearchableDefaultsFalse(): void
    {
        self::assertFalse(TextField::new('name')->isSearchable());
    }

    public function testSetSearchable(): void
    {
        self::assertTrue(TextField::new('name')->setSearchable()->isSearchable());
    }

    public function testIsShownOnIndexByDefault(): void
    {
        $field = TextField::new('name');
        self::assertTrue($field->isShownOnIndex());
        self::assertTrue($field->isShownOnForm());
    }

    public function testHideOnIndexExcludesFromIndex(): void
    {
        $field = TextField::new('name')->hideOnIndex();
        self::assertFalse($field->isShownOnIndex());
        self::assertTrue($field->isShownOnForm());
    }

    public function testHideOnFormExcludesFromForm(): void
    {
        $field = TextField::new('name')->hideOnForm();
        self::assertTrue($field->isShownOnIndex());
        self::assertFalse($field->isShownOnForm());
    }

    public function testOnlyOnDetailExcludesFromBoth(): void
    {
        $field = TextField::new('name')->onlyOnDetail();
        self::assertFalse($field->isShownOnIndex());
        self::assertFalse($field->isShownOnForm());
    }

    #[DataProvider('renderValueProvider')]
    public function testRenderValue(mixed $value, string $expected): void
    {
        self::assertSame($expected, TextField::new('name')->renderValue($value));
    }

    public static function renderValueProvider(): array
    {
        return [
            'null'         => [null, '<span class="text-gray-400">—</span>'],
            'empty string' => ['', ''],
            'plain string' => ['hello', 'hello'],
            'xss escaped'  => ['<script>alert(1)</script>', '&lt;script&gt;alert(1)&lt;/script&gt;'],
            'integer cast' => [42, '42'],
        ];
    }

    public function testGetFormOptionsIncludesLabel(): void
    {
        $options = TextField::new('firstName')->setLabel('Prénom')->getFormOptions();
        self::assertSame('Prénom', $options['label']);
        self::assertFalse($options['required']);
    }
}
