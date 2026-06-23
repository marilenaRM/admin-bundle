<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\BuilderBlockDefinition;
use Symfony\Component\Form\Extension\Core\Type\TextType;

final class BuilderBlockDefinitionTest extends TestCase
{
    public function testMakeReturnsExpectedValues(): void
    {
        $def = BuilderBlockDefinition::make('text', 'Text block', TextType::class);

        self::assertSame('text', $def->getName());
        self::assertSame('Text block', $def->getLabel());
        self::assertSame(TextType::class, $def->getFormType());
        self::assertSame([], $def->getFormOptions());
        self::assertNull($def->getIcon());
    }

    public function testWithFormOptionsIsImmutable(): void
    {
        $def = BuilderBlockDefinition::make('text', 'Text block', TextType::class);
        $clone = $def->withFormOptions(['label' => false]);

        self::assertNotSame($def, $clone);
        self::assertSame([], $def->getFormOptions());
        self::assertSame(['label' => false], $clone->getFormOptions());
    }

    public function testWithIconIsImmutable(): void
    {
        $def = BuilderBlockDefinition::make('text', 'Text block', TextType::class);
        $clone = $def->withIcon('document-text');

        self::assertNotSame($def, $clone);
        self::assertNull($def->getIcon());
        self::assertSame('document-text', $clone->getIcon());
    }

    public function testWithFormOptionsAndWithIconCanBeChained(): void
    {
        $def = BuilderBlockDefinition::make('img', 'Image', TextType::class)
            ->withFormOptions(['required' => false])
            ->withIcon('photo');

        self::assertSame(['required' => false], $def->getFormOptions());
        self::assertSame('photo', $def->getIcon());
    }

    public function testOriginalUnchangedAfterMultipleClones(): void
    {
        $original = BuilderBlockDefinition::make('text', 'Text', TextType::class);
        $original->withFormOptions(['a' => 1]);
        $original->withIcon('icon');

        self::assertSame([], $original->getFormOptions());
        self::assertNull($original->getIcon());
    }
}
