<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\HiddenField;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;

final class HiddenFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(HiddenType::class, HiddenField::make('token')->getFormType());
    }

    public function testIsHiddenFromIndexByDefault(): void
    {
        self::assertFalse(HiddenField::make('token')->isShownOnIndex());
    }

    public function testIsHiddenFromDetailByDefault(): void
    {
        self::assertFalse(HiddenField::make('token')->isShownOnDetail());
    }

    public function testIsShownOnFormByDefault(): void
    {
        self::assertTrue(HiddenField::make('token')->isShownOnForm());
    }

    public function testStaysHiddenFromIndexEvenIfOnlyOnDetailIsCalled(): void
    {
        // onlyOnDetail() would normally make a field visible on the detail view;
        // HiddenField must remain hidden everywhere except the form regardless.
        $field = HiddenField::make('token')->onlyOnDetail();

        self::assertFalse($field->isShownOnIndex());
        self::assertFalse($field->isShownOnDetail());
    }
}
