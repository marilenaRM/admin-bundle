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
        $field = BuilderField::new('content')->withBlock($this->makeBlock());

        self::assertSame(BuilderType::class, $field->getFormType());
    }

    public function testGetFormOptionsThrowsWithoutBlocks(): void
    {
        $this->expectException(\LogicException::class);

        BuilderField::new('content')->getFormOptions();
    }

    public function testGetFormOptionsIncludesBlockDefinitions(): void
    {
        $block = $this->makeBlock();
        $options = BuilderField::new('content')->withBlock($block)->getFormOptions();

        self::assertArrayHasKey('block_definitions', $options);
        self::assertSame(['text' => $block], $options['block_definitions']);
        self::assertFalse($options['allow_reorder']);
    }

    public function testWithAllowReorderIsReflectedInOptions(): void
    {
        $options = BuilderField::new('content')
            ->withBlock($this->makeBlock())
            ->withAllowReorder()
            ->getFormOptions();

        self::assertTrue($options['allow_reorder']);
    }

    public function testMultipleBlocksAreIndexedByName(): void
    {
        $blockA = $this->makeBlock('text');
        $blockB = $this->makeBlock('image');
        $options = BuilderField::new('content')
            ->withBlock($blockA)
            ->withBlock($blockB)
            ->getFormOptions();

        self::assertSame(['text' => $blockA, 'image' => $blockB], $options['block_definitions']);
    }

    public function testRenderValueWithNullReturnsEmDash(): void
    {
        $html = BuilderField::new('content')->withBlock($this->makeBlock())->renderValue(null);

        self::assertStringContainsString('—', $html);
    }

    public function testRenderValueWithEmptyJsonReturnsEmDash(): void
    {
        $html = BuilderField::new('content')->withBlock($this->makeBlock())->renderValue('[]');

        self::assertStringContainsString('—', $html);
    }

    public function testRenderValueShowsBlockTypeSummary(): void
    {
        $field = BuilderField::new('content')
            ->withBlock(BuilderBlockDefinition::make('text', 'Text block', TextType::class));

        $json = json_encode([['_type' => 'text', 'body' => 'Hello'], ['_type' => 'text', 'body' => 'World']]);
        $html = $field->renderValue($json);

        self::assertStringContainsString('2×', $html);
        self::assertStringContainsString('Text block', $html);
    }

    public function testRenderValueEscapesXssInBlockLabel(): void
    {
        $field = BuilderField::new('content')
            ->withBlock(BuilderBlockDefinition::make('xss', '<script>alert(1)</script>', TextType::class));

        $json = json_encode([['_type' => 'xss', 'body' => 'test']]);
        $html = $field->renderValue($json);

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }
}
