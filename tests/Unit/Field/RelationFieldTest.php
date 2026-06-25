<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use Sensiolabs\LumineAdminBundle\Field\RelationField;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;

final class RelationFieldTest extends TestCase
{
    private RelationField $field;

    protected function setUp(): void
    {
        $this->field = RelationField::forEntity('category', \stdClass::class, 'name');
    }

    public function testGetName(): void
    {
        self::assertSame('category', $this->field->getName());
    }

    public function testGetFormType(): void
    {
        self::assertSame(EntityType::class, $this->field->getFormType());
    }

    public function testGetFormOptions(): void
    {
        $options = $this->field->getFormOptions();

        self::assertSame(\stdClass::class, $options['class']);
        self::assertSame('name', $options['choice_label']);
        self::assertFalse($options['required']);
        self::assertSame('', $options['placeholder']);
        self::assertCount(1, $options['constraints']);
        self::assertInstanceOf(\Symfony\Component\Validator\Constraints\NotBlank::class, $options['constraints'][0]);
    }

    public function testNullableRemovesNotBlankConstraint(): void
    {
        $options = $this->field->nullable()->getFormOptions();

        self::assertArrayNotHasKey('placeholder', $options);
        self::assertArrayNotHasKey('constraints', $options);
    }

    public function testGetFormOptionsWithClosureChoiceLabel(): void
    {
        $closure = static fn (object $o): string => 'label';
        $field = RelationField::forEntity('tag', \stdClass::class, $closure);

        self::assertSame($closure, $field->getFormOptions()['choice_label']);
    }

    public function testSetChoiceLabel(): void
    {
        $this->field->setChoiceLabel('label');

        self::assertSame('label', $this->field->getFormOptions()['choice_label']);
    }

    public function testSetQueryBuilderAddsOptionToFormOptions(): void
    {
        $qb = static fn ($repo) => $repo->createQueryBuilder('c');
        $this->field->setQueryBuilder($qb);

        self::assertSame($qb, $this->field->getFormOptions()['query_builder']);
    }

    public function testNoQueryBuilderByDefault(): void
    {
        self::assertArrayNotHasKey('query_builder', $this->field->getFormOptions());
    }

    public function testRenderValueNull(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            $this->field->renderValue(null),
        );
    }

    public function testRenderValueObjectWithToString(): void
    {
        $object = new class {
            public function __toString(): string { return 'My Category'; }
        };

        self::assertSame('My Category', $this->field->renderValue($object));
    }

    public function testRenderValueObjectWithToStringEscapesXss(): void
    {
        $object = new class {
            public function __toString(): string { return '<script>alert(1)</script>'; }
        };

        self::assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', $this->field->renderValue($object));
    }

    public function testRenderValueObjectWithoutToStringReturnsClassName(): void
    {
        $object = new \stdClass();
        self::assertStringContainsString('stdClass', $this->field->renderValue($object));
    }

    // --- multiple() / expanded() ---

    public function testMultipleNotSetByDefault(): void
    {
        self::assertArrayNotHasKey('multiple', $this->field->getFormOptions());
    }

    public function testMultipleAddsOptionToFormOptions(): void
    {
        $this->field->multiple();
        $options = $this->field->getFormOptions();

        self::assertTrue($options['multiple']);
        self::assertFalse($options['expanded']);
    }

    public function testExpandedAloneDoesNotAddMultiple(): void
    {
        $this->field->expanded();

        self::assertArrayNotHasKey('multiple', $this->field->getFormOptions());
    }

    public function testMultipleWithExpanded(): void
    {
        $this->field->multiple()->expanded();
        $options = $this->field->getFormOptions();

        self::assertTrue($options['multiple']);
        self::assertTrue($options['expanded']);
    }

    // --- renderValue with collections ---

    public function testRenderValueWithIterableCollection(): void
    {
        $tag1 = new class { public function __toString(): string { return 'Gaming'; } };
        $tag2 = new class { public function __toString(): string { return 'Promo'; } };

        self::assertSame('Gaming, Promo', $this->field->renderValue([$tag1, $tag2]));
    }

    public function testRenderValueWithEmptyCollection(): void
    {
        self::assertSame(
            '<span class="text-gray-400">—</span>',
            $this->field->renderValue([]),
        );
    }

    public function testRenderValueCollectionEscapesXss(): void
    {
        $tag = new class { public function __toString(): string { return '<b>x</b>'; } };

        self::assertSame('&lt;b&gt;x&lt;/b&gt;', $this->field->renderValue([$tag]));
    }

    public function testRenderValueCollectionItemWithoutToString(): void
    {
        $result = $this->field->renderValue([new \stdClass()]);

        self::assertStringContainsString('stdClass', $result);
    }

    // --- withAllowCreate() ---

    public function testInlineCreateNotSetByDefault(): void
    {
        self::assertFalse($this->field->isInlineCreate());
        self::assertSame('', $this->field->getInlineCreateResourceSlug());
    }

    public function testWithAllowCreateStoresSlug(): void
    {
        $this->field->withAllowCreate('tag');

        self::assertTrue($this->field->isInlineCreate());
        self::assertSame('tag', $this->field->getInlineCreateResourceSlug());
    }

    public function testWithAllowCreateAddsDataAttributes(): void
    {
        $this->field->withAllowCreate('tag');
        $attr = $this->field->getFormOptions()['attr'] ?? [];

        self::assertSame('1', $attr['data-lumine-inline-create']);
        self::assertSame('tag', $attr['data-lumine-inline-create-resource-slug']);
    }

    public function testWithAllowCreateCombinesWithSearchable(): void
    {
        $this->field->searchable('tag', 'name')->withAllowCreate('tag');
        $attr = $this->field->getFormOptions()['attr'] ?? [];

        self::assertArrayHasKey('data-lumine-autocomplete', $attr);
        self::assertArrayHasKey('data-lumine-inline-create', $attr);
        self::assertSame('1', $attr['data-lumine-autocomplete']);
        self::assertSame('1', $attr['data-lumine-inline-create']);
        self::assertSame('tag', $attr['data-lumine-inline-create-resource-slug']);
    }
}
