<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\NumberField;

final class ReactiveFieldTraitTest extends TestCase
{
    public function testWithVisibleWhenReturnsSpec(): void
    {
        $field = NumberField::make('amount')->withVisibleWhen('billingType', 'eq', 'hourly');
        self::assertSame(['field' => 'billingType', 'op' => 'eq', 'value' => 'hourly'], $field->getVisibleWhenSpec());
    }

    public function testWithDisabledWhenReturnsSpec(): void
    {
        $field = NumberField::make('taxRate')->withDisabledWhen('billingType', 'eq', 'salary');
        self::assertSame(['field' => 'billingType', 'op' => 'eq', 'value' => 'salary'], $field->getDisabledWhenSpec());
    }

    public function testWithRequiredWhenReturnsSpec(): void
    {
        $field = NumberField::make('dailyRate')->withRequiredWhen('billingType', 'eq', 'hourly');
        self::assertSame(['field' => 'billingType', 'op' => 'eq', 'value' => 'hourly'], $field->getRequiredWhenSpec());
    }

    public function testIsComputedDefaultsFalse(): void
    {
        self::assertFalse(NumberField::make('amount')->isComputed());
    }

    public function testWithComputedFromSetsComputedTrue(): void
    {
        $field = NumberField::make('amount')->withComputedFrom(['foo'], static fn(array $v) => 0);
        self::assertTrue($field->isComputed());
    }

    public function testComputeValueInvokesCallback(): void
    {
        $field = NumberField::make('amount')->withComputedFrom(
            ['dailyRate', 'daysRequested'],
            static fn(array $v): float => (float) $v['dailyRate'] * (float) $v['daysRequested']
        );
        self::assertSame(1250.0, $field->computeValue(['dailyRate' => '250', 'daysRequested' => '5']));
    }

    public function testGetFormOptionsEmitsReactiveAttrWhenVisibleWhen(): void
    {
        $field = NumberField::make('amount')->withVisibleWhen('billingType', 'eq', 'salary');
        $opts = $field->getFormOptions();
        self::assertArrayHasKey('data-reactive-visible-when', $opts['attr']);
        $spec = json_decode($opts['attr']['data-reactive-visible-when'], true);
        self::assertSame(['field' => 'billingType', 'op' => 'eq', 'value' => 'salary'], $spec);
    }

    public function testGetFormOptionsEmitsComputedAttr(): void
    {
        $field = NumberField::make('amount')->withComputedFrom(['foo'], static fn($v) => 0);
        $opts = $field->getFormOptions();
        self::assertSame('true', $opts['attr']['data-reactive-computed']);
        self::assertTrue($opts['disabled']);
    }

    public function testGetFormOptionsEmitsWatchAttr(): void
    {
        $field = NumberField::make('amount')->withComputedFrom(['billingType', 'dailyRate'], static fn($v) => 0);
        $opts = $field->getFormOptions();
        $watch = json_decode($opts['attr']['data-reactive-watch'], true);
        self::assertSame(['billingType', 'dailyRate'], $watch);
    }

    public function testWithVisibleWhenFluentReturnsSelf(): void
    {
        $field = NumberField::make('amount');
        self::assertSame($field, $field->withVisibleWhen('foo', 'eq', 'bar'));
    }

    public function testGetComputedWatchFields(): void
    {
        $field = NumberField::make('amount')->withComputedFrom(['a', 'b'], static fn($v) => 0);
        self::assertSame(['a', 'b'], $field->getComputedWatchFields());
    }

    public function testWithDisabledWhenFluentReturnsSelf(): void
    {
        $field = NumberField::make('taxRate');
        self::assertSame($field, $field->withDisabledWhen('billingType', 'eq', 'salary'));
    }

    public function testWithRequiredWhenFluentReturnsSelf(): void
    {
        $field = NumberField::make('dailyRate');
        self::assertSame($field, $field->withRequiredWhen('billingType', 'eq', 'hourly'));
    }

    public function testVisibleWhenSpecNullByDefault(): void
    {
        self::assertNull(NumberField::make('amount')->getVisibleWhenSpec());
    }

    public function testDisabledWhenSpecNullByDefault(): void
    {
        self::assertNull(NumberField::make('amount')->getDisabledWhenSpec());
    }

    public function testRequiredWhenSpecNullByDefault(): void
    {
        self::assertNull(NumberField::make('amount')->getRequiredWhenSpec());
    }

    public function testGetFormOptionsNoReactiveAttrWhenNoSpecSet(): void
    {
        $opts = NumberField::make('amount')->getFormOptions();
        self::assertArrayNotHasKey('attr', $opts);
    }

    public function testGetFormOptionsEmitsDisabledWhenAttr(): void
    {
        $field = NumberField::make('taxRate')->withDisabledWhen('billingType', 'eq', 'salary');
        $opts = $field->getFormOptions();
        self::assertArrayHasKey('data-reactive-disabled-when', $opts['attr']);
        $spec = json_decode($opts['attr']['data-reactive-disabled-when'], true);
        self::assertSame(['field' => 'billingType', 'op' => 'eq', 'value' => 'salary'], $spec);
    }

    public function testGetFormOptionsEmitsRequiredWhenAttr(): void
    {
        $field = NumberField::make('dailyRate')->withRequiredWhen('billingType', 'eq', 'hourly');
        $opts = $field->getFormOptions();
        self::assertArrayHasKey('data-reactive-required-when', $opts['attr']);
        $spec = json_decode($opts['attr']['data-reactive-required-when'], true);
        self::assertSame(['field' => 'billingType', 'op' => 'eq', 'value' => 'hourly'], $spec);
    }
}
