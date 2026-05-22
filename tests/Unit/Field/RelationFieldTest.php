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
        // stdClass has no __toString; renderValue should return the class name
        $object = new \stdClass();
        $result = $this->field->renderValue($object);

        self::assertStringContainsString('stdClass', $result);
    }
}
