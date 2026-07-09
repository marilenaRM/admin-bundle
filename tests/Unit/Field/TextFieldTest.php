<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use Sensiolabs\LumineAdminBundle\Field\TextField;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\TextType;

final class TextFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(TextType::class, TextField::make('name')->getFormType());
    }

    public function testGetFormOptions(): void
    {
        $options = TextField::make('title')->setLabel('Titre')->getFormOptions();

        self::assertSame('Titre', $options['label']);
        self::assertFalse($options['required']);
        self::assertSame('', $options['empty_data']);
    }

    public function testBadgeModeRendersSpan(): void
    {
        $html = TextField::make('name')->badge()->renderValue('hello');
        self::assertStringContainsString('badge', $html);
    }

    public function testBadgeCallbackOnTextField(): void
    {
        $html = TextField::make('name')->badge()->color(fn ($v) => 'red')->renderValue('x');
        self::assertSame('<span class="badge badge-red">x</span>', $html);
    }
}
