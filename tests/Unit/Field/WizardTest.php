<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\FieldInterface;
use Sensiolabs\LumineAdminBundle\Field\FieldOrSectionInterface;
use Sensiolabs\LumineAdminBundle\Field\Step;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Field\Wizard;

final class WizardTest extends TestCase
{
    public function testMakeReturnsInstance(): void
    {
        self::assertInstanceOf(Wizard::class, Wizard::make());
    }

    public function testWizardImplementsFieldOrSectionInterface(): void
    {
        self::assertInstanceOf(FieldOrSectionInterface::class, Wizard::make());
    }

    public function testWizardDoesNotImplementFieldInterface(): void
    {
        self::assertNotInstanceOf(FieldInterface::class, Wizard::make());
    }

    public function testDefaultStepsIsEmpty(): void
    {
        self::assertSame([], Wizard::make()->getSteps());
    }

    public function testStepFluentBuilderAddsStep(): void
    {
        $wizard = Wizard::make()
            ->step('Informations', [TextField::make('title')])
            ->step('Confirmation', [TextField::make('summary')]);

        self::assertCount(2, $wizard->getSteps());
        self::assertContainsOnlyInstancesOf(Step::class, $wizard->getSteps());
    }

    public function testStepLabelsAreCorrect(): void
    {
        $wizard = Wizard::make()->step('Étape A')->step('Étape B');
        $labels = array_map(fn (Step $s) => $s->getLabel(), $wizard->getSteps());

        self::assertSame(['Étape A', 'Étape B'], $labels);
    }

    public function testStepIsFluentAndReturnsSelf(): void
    {
        $wizard = Wizard::make();
        $result = $wizard->step('X');

        self::assertSame($wizard, $result);
    }

    public function testFieldCollectionFlattensWizardFields(): void
    {
        $collection = FieldCollection::make([
            Wizard::make()
                ->step('Infos', [TextField::make('title')])
                ->step('Détails', [TextField::make('summary'), TextField::make('description')]),
        ]);

        self::assertTrue($collection->has('title'));
        self::assertTrue($collection->has('summary'));
        self::assertTrue($collection->has('description'));
    }

    public function testFieldCollectionStoresWizardInItems(): void
    {
        $wizard = Wizard::make()->step('X', [TextField::make('a')]);
        $collection = FieldCollection::make([$wizard]);

        $items = iterator_to_array($collection);
        self::assertCount(1, $items);
        self::assertSame($wizard, $items[0]);
    }

    public function testFieldCollectionCountReturnsNumberOfTopLevelItems(): void
    {
        $collection = FieldCollection::make([
            TextField::make('top'),
            Wizard::make()
                ->step('A', [TextField::make('x')])
                ->step('B', [TextField::make('y'), TextField::make('z')]),
        ]);

        self::assertSame(2, \count($collection));
    }

    public function testAddThrowsOnDuplicateFieldNameAcrossSteps(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"title"');

        FieldCollection::make([
            Wizard::make()->step('A', [TextField::make('title')]),
            Wizard::make()->step('B', [TextField::make('title')]),
        ]);
    }

    public function testAddThrowsOnDuplicateFieldNameBetweenStepAndTopLevel(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('"slug"');

        FieldCollection::make([
            TextField::make('slug'),
            Wizard::make()->step('T', [TextField::make('slug')]),
        ]);
    }

    public function testGetFormFieldsIncludesStepsChildren(): void
    {
        $collection = FieldCollection::make([
            Wizard::make()->step('T', [
                TextField::make('visible'),
                TextField::make('hidden')->hideOnForm(),
            ]),
        ]);

        $formFields = $collection->getFormFields();
        self::assertCount(1, $formFields);
        self::assertSame('visible', $formFields[0]->getName());
    }
}
