<?php

declare(strict_types=1);

namespace Maruf\AdminBundle\Tests\Unit\Field;

use Maruf\AdminBundle\Field\TextField;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\TextType;

final class TextFieldTest extends TestCase
{
    public function testGetFormType(): void
    {
        self::assertSame(TextType::class, TextField::new('name')->getFormType());
    }

    public function testGetFormOptions(): void
    {
        $options = TextField::new('title')->setLabel('Titre')->getFormOptions();

        self::assertSame('Titre', $options['label']);
        self::assertFalse($options['required']);
        self::assertSame('', $options['empty_data']);
    }
}
