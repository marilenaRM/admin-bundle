<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\TextareaField;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;

final class TextareaFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(TextareaType::class, TextareaField::new('body')->getFormType());
    }

    public function testDefaultRows(): void
    {
        $options = TextareaField::new('body')->getFormOptions();

        self::assertSame(4, $options['attr']['rows']);
    }

    public function testSetRows(): void
    {
        $options = TextareaField::new('body')->setRows(10)->getFormOptions();

        self::assertSame(10, $options['attr']['rows']);
    }

    public function testGetFormOptions(): void
    {
        $options = TextareaField::new('body')->setLabel('Corps')->getFormOptions();

        self::assertSame('Corps', $options['label']);
        self::assertFalse($options['required']);
        self::assertSame('', $options['empty_data']);
    }

    public function testRenderValueNull(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            TextareaField::new('body')->renderValue(null),
        );
    }

    public function testRenderValueEscapesXss(): void
    {
        self::assertSame(
            '&lt;script&gt;alert(1)&lt;/script&gt;',
            TextareaField::new('body')->renderValue('<script>alert(1)</script>'),
        );
    }
}
