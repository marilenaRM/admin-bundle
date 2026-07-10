<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\BuilderBlockDefinition;
use Sensiolabs\LumineAdminBundle\Field\BuilderField;
use Sensiolabs\LumineAdminBundle\Form\Type\BuilderType;
use Symfony\Component\Form\Extension\Core\Type\TextType;

final class BuilderFieldTest extends TestCase
{
    private function makeBlock(string $name = 'text'): BuilderBlockDefinition
    {
        return BuilderBlockDefinition::make($name, ucfirst($name).' block', TextType::class);
    }

    public function testGetFormTypeReturnsBuildersType(): void
    {
        $field = BuilderField::make('content')->addBlock($this->makeBlock());

        self::assertSame(BuilderType::class, $field->getFormType());
    }

    public function testGetFormOptionsThrowsWithoutBlocks(): void
    {
        $this->expectException(\LogicException::class);

        BuilderField::make('content')->getFormOptions();
    }

    public function testGetFormOptionsIncludesBlockDefinitions(): void
    {
        $block = $this->makeBlock();
        $options = BuilderField::make('content')->addBlock($block)->getFormOptions();

        self::assertArrayHasKey('block_definitions', $options);
        self::assertSame(['text' => $block], $options['block_definitions']);
        self::assertFalse($options['allow_reorder']);
    }

    public function testAllowReorderIsReflectedInOptions(): void
    {
        $options = BuilderField::make('content')
            ->addBlock($this->makeBlock())
            ->allowReorder()
            ->getFormOptions();

        self::assertTrue($options['allow_reorder']);
    }

    public function testMultipleBlocksAreIndexedByName(): void
    {
        $blockA = $this->makeBlock('text');
        $blockB = $this->makeBlock('image');
        $options = BuilderField::make('content')
            ->addBlock($blockA)
            ->addBlock($blockB)
            ->getFormOptions();

        self::assertSame(['text' => $blockA, 'image' => $blockB], $options['block_definitions']);
    }

    public function testRenderValueWithNullReturnsEmDash(): void
    {
        $html = BuilderField::make('content')->addBlock($this->makeBlock())->renderValue(null);

        self::assertStringContainsString('—', $html);
    }

    public function testRenderValueWithEmptyJsonReturnsEmDash(): void
    {
        $html = BuilderField::make('content')->addBlock($this->makeBlock())->renderValue('[]');

        self::assertStringContainsString('—', $html);
    }

    public function testRenderValueShowsBlockTypeSummary(): void
    {
        $field = BuilderField::make('content')
            ->addBlock(BuilderBlockDefinition::make('text', 'Text block', TextType::class));

        $json = json_encode([['_type' => 'text', 'body' => 'Hello'], ['_type' => 'text', 'body' => 'World']]);
        $html = $field->renderValue($json);

        self::assertStringContainsString('2×', $html);
        self::assertStringContainsString('Text block', $html);
    }

    public function testRenderValueEscapesXssInBlockLabel(): void
    {
        $field = BuilderField::make('content')
            ->addBlock(BuilderBlockDefinition::make('xss', '<script>alert(1)</script>', TextType::class));

        $json = json_encode([['_type' => 'xss', 'body' => 'test']]);
        $html = $field->renderValue($json);

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }
}
