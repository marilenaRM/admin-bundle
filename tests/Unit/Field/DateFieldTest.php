<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\DateField;
use Symfony\Component\Form\Extension\Core\Type\DateType;

final class DateFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(DateType::class, DateField::new('birthDate')->getFormType());
    }

    public function testGetFormOptions(): void
    {
        $options = DateField::new('birthDate')->setLabel('Date de naissance')->getFormOptions();

        self::assertSame('Date de naissance', $options['label']);
        self::assertFalse($options['required']);
        self::assertSame('single_text', $options['widget']);
    }

    public function testRenderValueNull(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            DateField::new('birthDate')->renderValue(null),
        );
    }

    public function testRenderValueDateTimeInterface(): void
    {
        $result = DateField::new('birthDate')->renderValue(new \DateTimeImmutable('2024-06-15'));

        self::assertStringContainsString('15/06/2024', $result);
        self::assertStringContainsString('text-gray-600', $result);
    }

    public function testRenderValueCustomFormat(): void
    {
        $result = DateField::new('birthDate')->withFormat('Y-m-d')->renderValue(new \DateTimeImmutable('2024-06-15'));

        self::assertStringContainsString('2024-06-15', $result);
    }

    public function testRenderValueRawString(): void
    {
        self::assertSame('2024-06-15', DateField::new('birthDate')->renderValue('2024-06-15'));
    }

    public function testRenderValueXssEscapedInRawString(): void
    {
        $result = DateField::new('birthDate')->renderValue('<b>bold</b>');

        self::assertStringContainsString('&lt;b&gt;bold&lt;/b&gt;', $result);
    }

    public function testBadgeModeRendersSpan(): void
    {
        $html = DateField::new('birthDate')->badge()->renderValue(new \DateTimeImmutable('2024-06-15'));

        self::assertStringContainsString('badge', $html);
        self::assertStringContainsString('15/06/2024', $html);
    }

    public function testGetDefaultSortDirectionIsDesc(): void
    {
        self::assertSame('DESC', DateField::make('birthDate')->getDefaultSortDirection());
    }
}
