<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\RangeField;
use Symfony\Component\Form\Extension\Core\Type\RangeType;

final class RangeFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(RangeType::class, RangeField::make('score')->getFormType());
    }

    public function testDefaultFormOptionsHaveNoMinMaxStep(): void
    {
        $options = RangeField::make('score')->getFormOptions();

        self::assertArrayNotHasKey('min', $options['attr']);
        self::assertArrayNotHasKey('max', $options['attr']);
        self::assertArrayNotHasKey('step', $options['attr']);
    }

    public function testWithMinSetsAttrMin(): void
    {
        $options = RangeField::make('score')->withMin(0.0)->getFormOptions();

        self::assertSame(0.0, $options['attr']['min']);
    }

    public function testWithMaxSetsAttrMax(): void
    {
        $options = RangeField::make('score')->withMax(100.0)->getFormOptions();

        self::assertSame(100.0, $options['attr']['max']);
    }

    public function testWithStepSetsAttrStep(): void
    {
        $options = RangeField::make('score')->withStep(0.5)->getFormOptions();

        self::assertSame(0.5, $options['attr']['step']);
    }

    public function testWithMinMaxStepSetAllAttrsTogether(): void
    {
        $options = RangeField::make('score')
            ->withMin(1.0)
            ->withMax(10.0)
            ->withStep(0.25)
            ->getFormOptions();

        self::assertSame(1.0, $options['attr']['min']);
        self::assertSame(10.0, $options['attr']['max']);
        self::assertSame(0.25, $options['attr']['step']);
    }

    public function testWithMinReturnsSameInstance(): void
    {
        $field = RangeField::make('score');
        self::assertSame($field, $field->withMin(0.0));
    }

    public function testWithMaxReturnsSameInstance(): void
    {
        $field = RangeField::make('score');
        self::assertSame($field, $field->withMax(100.0));
    }

    public function testWithStepReturnsSameInstance(): void
    {
        $field = RangeField::make('score');
        self::assertSame($field, $field->withStep(1.0));
    }

    public function testRenderValueReturnsPlaceholderForNull(): void
    {
        $html = RangeField::make('score')->renderValue(null);

        self::assertStringContainsString('—', $html);
    }

    public function testRenderValueRendersIntegerValue(): void
    {
        $html = RangeField::make('score')->renderValue(42);

        self::assertStringContainsString('42', $html);
        self::assertStringContainsString('font-mono', $html);
    }

    public function testRenderValueRendersFloatValue(): void
    {
        $html = RangeField::make('score')->renderValue(3.14);

        self::assertStringContainsString('3.14', $html);
    }

    public function testRenderValueEscapesSpecialCharacters(): void
    {
        $html = RangeField::make('score')->renderValue('<b>5</b>');

        self::assertStringNotContainsString('<b>', $html);
        self::assertStringContainsString('&lt;b&gt;', $html);
    }

    public function testDeprecatedMinTriggersDeprecation(): void
    {
        $triggered = false;
        set_error_handler(static function (int $errno, string $errstr) use (&$triggered): bool {
            if ($errno === \E_USER_DEPRECATED && str_contains($errstr, 'withMin()')) {
                $triggered = true;
            }
            return true;
        });

        try {
            RangeField::make('score')->min(0.0);
        } finally {
            restore_error_handler();
        }

        self::assertTrue($triggered, 'Expected E_USER_DEPRECATED for min()');
    }

    public function testDeprecatedMaxTriggersDeprecation(): void
    {
        $triggered = false;
        set_error_handler(static function (int $errno, string $errstr) use (&$triggered): bool {
            if ($errno === \E_USER_DEPRECATED && str_contains($errstr, 'withMax()')) {
                $triggered = true;
            }
            return true;
        });

        try {
            RangeField::make('score')->max(100.0);
        } finally {
            restore_error_handler();
        }

        self::assertTrue($triggered, 'Expected E_USER_DEPRECATED for max()');
    }

    public function testDeprecatedStepTriggersDeprecation(): void
    {
        $triggered = false;
        set_error_handler(static function (int $errno, string $errstr) use (&$triggered): bool {
            if ($errno === \E_USER_DEPRECATED && str_contains($errstr, 'withStep()')) {
                $triggered = true;
            }
            return true;
        });

        try {
            RangeField::make('score')->step(1.0);
        } finally {
            restore_error_handler();
        }

        self::assertTrue($triggered, 'Expected E_USER_DEPRECATED for step()');
    }

    public function testDeprecatedMinDelegatesToWithMin(): void
    {
        $field = RangeField::make('score');

        @$field->min(5.0);

        self::assertSame(5.0, $field->getFormOptions()['attr']['min']);
    }
}
