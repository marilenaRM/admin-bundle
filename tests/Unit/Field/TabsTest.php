<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\FieldInterface;
use Sensiolabs\LumineAdminBundle\Field\FieldOrSectionInterface;
use Sensiolabs\LumineAdminBundle\Field\Tab;
use Sensiolabs\LumineAdminBundle\Field\Tabs;
use Sensiolabs\LumineAdminBundle\Field\TextField;

final class TabsTest extends TestCase
{
    public function testMakeReturnsInstance(): void
    {
        self::assertInstanceOf(Tabs::class, Tabs::make());
    }

    public function testTabsImplementsFieldOrSectionInterface(): void
    {
        self::assertInstanceOf(FieldOrSectionInterface::class, Tabs::make());
    }

    public function testTabsDoesNotImplementFieldInterface(): void
    {
        self::assertNotInstanceOf(FieldInterface::class, Tabs::make());
    }

    public function testDefaultTabsIsEmpty(): void
    {
        self::assertSame([], Tabs::make()->getTabs());
    }

    public function testTabFluentBuilderAddsTab(): void
    {
        $tabs = Tabs::make()
            ->tab('Général', [TextField::make('title')])
            ->tab('SEO', [TextField::make('metaTitle')]);

        self::assertCount(2, $tabs->getTabs());
        self::assertContainsOnlyInstancesOf(Tab::class, $tabs->getTabs());
    }

    public function testTabLabelsAreCorrect(): void
    {
        $tabs = Tabs::make()->tab('Onglet A')->tab('Onglet B');
        $labels = array_map(fn (Tab $t) => $t->getLabel(), $tabs->getTabs());

        self::assertSame(['Onglet A', 'Onglet B'], $labels);
    }

    public function testTabIsFluentAndReturnsSelf(): void
    {
        $tabs = Tabs::make();
        $result = $tabs->tab('X');

        self::assertSame($tabs, $result);
    }

    public function testFieldCollectionFlattensTabsFields(): void
    {
        $collection = FieldCollection::make([
            Tabs::make()
                ->tab('Général', [TextField::make('title')])
                ->tab('SEO', [TextField::make('metaTitle'), TextField::make('metaDescription')]),
        ]);

        self::assertTrue($collection->has('title'));
        self::assertTrue($collection->has('metaTitle'));
        self::assertTrue($collection->has('metaDescription'));
    }

    public function testFieldCollectionStoriesTabsInItems(): void
    {
        $tabs = Tabs::make()->tab('X', [TextField::make('a')]);
        $collection = FieldCollection::make([$tabs]);

        $items = iterator_to_array($collection);
        self::assertCount(1, $items);
        self::assertSame($tabs, $items[0]);
    }

    public function testFieldCollectionCountReturnsNumberOfTopLevelItems(): void
    {
        $collection = FieldCollection::make([
            TextField::make('top'),
            Tabs::make()
                ->tab('A', [TextField::make('x')])
                ->tab('B', [TextField::make('y'), TextField::make('z')]),
        ]);

        self::assertSame(2, \count($collection));
    }

    public function testAddThrowsOnDuplicateFieldNameAcrossTabs(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"title"');

        FieldCollection::make([
            Tabs::make()->tab('A', [TextField::make('title')]),
            Tabs::make()->tab('B', [TextField::make('title')]),
        ]);
    }

    public function testAddThrowsOnDuplicateFieldNameBetweenTabAndTopLevel(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"slug"');

        FieldCollection::make([
            TextField::make('slug'),
            Tabs::make()->tab('T', [TextField::make('slug')]),
        ]);
    }

    public function testGetFormFieldsIncludesTabsChildren(): void
    {
        $collection = FieldCollection::make([
            Tabs::make()->tab('T', [
                TextField::make('visible'),
                TextField::make('hidden')->hideOnForm(),
            ]),
        ]);

        $formFields = $collection->getFormFields();
        self::assertCount(1, $formFields);
        self::assertSame('visible', $formFields[0]->getName());
    }
}
