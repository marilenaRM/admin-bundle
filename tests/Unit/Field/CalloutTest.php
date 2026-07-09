<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\Callout;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\FieldInterface;
use Sensiolabs\LumineAdminBundle\Field\FieldOrSectionInterface;
use Sensiolabs\LumineAdminBundle\Field\TextField;

final class CalloutTest extends TestCase
{
    public function testMakeStoresMessage(): void
    {
        self::assertSame('A notice', Callout::make('A notice')->getMessage());
    }

    public function testDefaultVariantIsInfo(): void
    {
        self::assertSame('info', Callout::make('x')->getVariant());
    }

    public function testDefaultTitleIsNull(): void
    {
        self::assertNull(Callout::make('x')->getTitle());
    }

    public function testDefaultIconIsTrue(): void
    {
        self::assertTrue(Callout::make('x')->showIcon());
    }

    public function testWithVariant_info(): void
    {
        self::assertSame('info', Callout::make('x')->withVariant('info')->getVariant());
    }

    public function testWithVariant_warning(): void
    {
        self::assertSame('warning', Callout::make('x')->withVariant('warning')->getVariant());
    }

    public function testWithVariant_danger(): void
    {
        self::assertSame('danger', Callout::make('x')->withVariant('danger')->getVariant());
    }

    public function testWithVariant_success(): void
    {
        self::assertSame('success', Callout::make('x')->withVariant('success')->getVariant());
    }

    public function testWithVariantThrowsOnInvalidValue(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Callout::make('x')->withVariant('error');
    }

    public function testWithTitleStoresTitle(): void
    {
        self::assertSame('Heads up', Callout::make('x')->withTitle('Heads up')->getTitle());
    }

    public function testWithIconFalse(): void
    {
        self::assertFalse(Callout::make('x')->withIcon(false)->showIcon());
    }

    public function testWithIconDefaultsToTrue(): void
    {
        self::assertTrue(Callout::make('x')->withIcon()->showIcon());
    }

    public function testFluentChaining(): void
    {
        $callout = Callout::make('m')
            ->withVariant('warning')
            ->withTitle('T')
            ->withIcon(false);

        self::assertSame('m', $callout->getMessage());
        self::assertSame('warning', $callout->getVariant());
        self::assertSame('T', $callout->getTitle());
        self::assertFalse($callout->showIcon());
    }

    public function testImplementsFieldOrSectionInterface(): void
    {
        self::assertInstanceOf(FieldOrSectionInterface::class, Callout::make('x'));
    }

    public function testDoesNotImplementFieldInterface(): void
    {
        self::assertNotInstanceOf(FieldInterface::class, Callout::make('x'));
    }

    public function testFieldCollectionAcceptsCallout(): void
    {
        $col = FieldCollection::make([Callout::make('test')]);

        self::assertCount(1, $col);
    }

    public function testCalloutNotInFieldMap(): void
    {
        $col = FieldCollection::make([Callout::make('x'), TextField::make('name')]);

        self::assertFalse($col->has('x'));
        self::assertTrue($col->has('name'));
    }

    public function testCalloutInIterator(): void
    {
        $col = FieldCollection::make([Callout::make('test')]);
        $items = iterator_to_array($col->getIterator());

        self::assertCount(1, $items);
        self::assertInstanceOf(Callout::class, $items[0]);
    }
}
