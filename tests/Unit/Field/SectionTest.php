<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\FieldInterface;
use Sensiolabs\LumineAdminBundle\Field\FieldOrSectionInterface;
use Sensiolabs\LumineAdminBundle\Field\Section;
use Sensiolabs\LumineAdminBundle\Field\TextField;

final class SectionTest extends TestCase
{
    public function testMakeStoresTitle(): void
    {
        $section = Section::make('Contenu');

        self::assertSame('Contenu', $section->getTitle());
    }

    public function testDefaultsAreCorrect(): void
    {
        $section = Section::make('X');

        self::assertNull($section->getDescription());
        self::assertFalse($section->isCollapsible());
        self::assertSame(1, $section->getColumns());
        self::assertSame([], $section->getFields());
    }

    public function testDescriptionIsStoredAndReturned(): void
    {
        $section = Section::make('X')->withDescription('Corps de l\'article');

        self::assertSame('Corps de l\'article', $section->getDescription());
    }

    public function testCollapsibleEnablesToggle(): void
    {
        self::assertTrue(Section::make('X')->withCollapsible()->isCollapsible());
        self::assertTrue(Section::make('X')->withCollapsible(true)->isCollapsible());
        self::assertFalse(Section::make('X')->withCollapsible(false)->isCollapsible());
    }

    public function testColumnsIsStoredAndClamped(): void
    {
        self::assertSame(2, Section::make('X')->withColumns(2)->getColumns());
        self::assertSame(1, Section::make('X')->withColumns(0)->getColumns());
        self::assertSame(1, Section::make('X')->withColumns(-1)->getColumns());
    }

    public function testFieldsAreStoredAndReturned(): void
    {
        $a = TextField::make('a');
        $b = TextField::make('b');
        $section = Section::make('X')->withFields([$a, $b]);

        self::assertSame([$a, $b], $section->getFields());
    }

    public function testSectionImplementsFieldOrSectionInterface(): void
    {
        self::assertInstanceOf(FieldOrSectionInterface::class, Section::make('X'));
    }

    public function testSectionDoesNotImplementFieldInterface(): void
    {
        self::assertNotInstanceOf(FieldInterface::class, Section::make('X'));
    }

    public function testChainableFluentApi(): void
    {
        $section = Section::make('X')
            ->withDescription('desc')
            ->withCollapsible()
            ->withColumns(3)
            ->withFields([TextField::make('f')]);

        self::assertSame('desc', $section->getDescription());
        self::assertTrue($section->isCollapsible());
        self::assertSame(3, $section->getColumns());
        self::assertCount(1, $section->getFields());
    }

    public function testFieldCollectionFlattensNestedFields(): void
    {
        $collection = FieldCollection::make([
            TextField::make('top'),
            Section::make('S')->withFields([
                TextField::make('nested'),
            ]),
        ]);

        self::assertTrue($collection->has('top'));
        self::assertTrue($collection->has('nested'));
        self::assertSame('top', $collection->get('top')->getName());
        self::assertSame('nested', $collection->get('nested')->getName());
    }

    public function testFieldCollectionGetFormFieldsIncludesSectionChildren(): void
    {
        $collection = FieldCollection::make([
            Section::make('S')->withFields([
                TextField::make('a'),
                TextField::make('b')->hideOnForm(),
            ]),
        ]);

        $formFields = $collection->getFormFields();

        self::assertCount(1, $formFields);
        self::assertSame('a', $formFields[0]->getName());
    }

    public function testFieldCollectionIteratorPreservesSection(): void
    {
        $section = Section::make('S')->withFields([TextField::make('x')]);
        $collection = FieldCollection::make([TextField::make('top'), $section]);

        $items = iterator_to_array($collection);

        self::assertCount(2, $items);
        self::assertSame($section, $items[1]);
    }

    public function testFieldCollectionCountReturnsNumberOfTopLevelItems(): void
    {
        $collection = FieldCollection::make([
            TextField::make('a'),
            Section::make('S')->withFields([TextField::make('b'), TextField::make('c')]),
        ]);

        self::assertSame(2, \count($collection));
    }

    public function testAddThrowsOnDuplicateFieldNameInsideSection(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"title"');

        FieldCollection::make([
            TextField::make('title'),
            Section::make('S')->withFields([TextField::make('title')]),
        ]);
    }
}
