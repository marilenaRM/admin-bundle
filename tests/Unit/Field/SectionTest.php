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
        $section = Section::make('X')->description('Corps de l\'article');

        self::assertSame('Corps de l\'article', $section->getDescription());
    }

    public function testCollapsibleEnablesToggle(): void
    {
        self::assertTrue(Section::make('X')->collapsible()->isCollapsible());
        self::assertTrue(Section::make('X')->collapsible(true)->isCollapsible());
        self::assertFalse(Section::make('X')->collapsible(false)->isCollapsible());
    }

    public function testColumnsIsStoredAndClamped(): void
    {
        self::assertSame(2, Section::make('X')->columns(2)->getColumns());
        self::assertSame(1, Section::make('X')->columns(0)->getColumns());
        self::assertSame(1, Section::make('X')->columns(-1)->getColumns());
    }

    public function testFieldsAreStoredAndReturned(): void
    {
        $a = TextField::new('a');
        $b = TextField::new('b');
        $section = Section::make('X')->fields([$a, $b]);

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
            ->description('desc')
            ->collapsible()
            ->columns(3)
            ->fields([TextField::new('f')]);

        self::assertSame('desc', $section->getDescription());
        self::assertTrue($section->isCollapsible());
        self::assertSame(3, $section->getColumns());
        self::assertCount(1, $section->getFields());
    }

    public function testFieldCollectionFlattensNestedFields(): void
    {
        $collection = FieldCollection::make([
            TextField::new('top'),
            Section::make('S')->fields([
                TextField::new('nested'),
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
            Section::make('S')->fields([
                TextField::new('a'),
                TextField::new('b')->hideOnForm(),
            ]),
        ]);

        $formFields = $collection->getFormFields();

        self::assertCount(1, $formFields);
        self::assertSame('a', $formFields[0]->getName());
    }

    public function testFieldCollectionIteratorPreservesSection(): void
    {
        $section = Section::make('S')->fields([TextField::new('x')]);
        $collection = FieldCollection::make([TextField::new('top'), $section]);

        $items = iterator_to_array($collection);

        self::assertCount(2, $items);
        self::assertSame($section, $items[1]);
    }

    public function testFieldCollectionCountReturnsNumberOfTopLevelItems(): void
    {
        $collection = FieldCollection::make([
            TextField::new('a'),
            Section::make('S')->fields([TextField::new('b'), TextField::new('c')]),
        ]);

        self::assertSame(2, \count($collection));
    }

    public function testAddThrowsOnDuplicateFieldNameInsideSection(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"title"');

        FieldCollection::make([
            TextField::new('title'),
            Section::make('S')->fields([TextField::new('title')]),
        ]);
    }
}
