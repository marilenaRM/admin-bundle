<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Tests\Unit\Field;

use PHPUnit\Framework\TestCase;
use Sensiolabs\LumineAdminBundle\Field\Callout;
use Sensiolabs\LumineAdminBundle\Field\FieldCollection;
use Sensiolabs\LumineAdminBundle\Field\FormSectionBuilder;
use Sensiolabs\LumineAdminBundle\Field\Section;
use Sensiolabs\LumineAdminBundle\Field\StackedColumn;
use Sensiolabs\LumineAdminBundle\Field\Tabs;
use Sensiolabs\LumineAdminBundle\Field\TextField;
use Sensiolabs\LumineAdminBundle\Field\Wizard;
use Symfony\Bundle\SecurityBundle\Security;

final class FormSectionBuilderTest extends TestCase
{
    private Security $security;
    private FormSectionBuilder $builder;

    protected function setUp(): void
    {
        $this->security = $this->createMock(Security::class);
        $this->builder = new FormSectionBuilder($this->security);
    }

    // ---- buildFormSections -----------------------------------------------

    public function testEmptySectionIsFilteredOut(): void
    {
        // Section whose only field is hidden on form → section must be dropped
        $collection = FieldCollection::make([
            Section::make('Hidden section')->withFields([
                TextField::make('name')->hideOnForm(),
            ]),
        ]);

        $result = $this->builder->buildFormSections($collection);

        self::assertSame([], $result);
    }

    public function testVisibleSectionIsIncluded(): void
    {
        $field = TextField::make('title');
        $collection = FieldCollection::make([
            Section::make('Main')->withFields([$field]),
        ]);

        $result = $this->builder->buildFormSections($collection);

        self::assertCount(1, $result);
        self::assertSame('section', $result[0]['type']);
        self::assertSame([$field], $result[0]['fields']);
    }

    public function testTabsWithEmptyTabDropped(): void
    {
        $visible = TextField::make('name');
        $hidden  = TextField::make('secret')->hideOnForm();

        $collection = FieldCollection::make([
            Tabs::make()
                ->tab('Info', [$visible])
                ->tab('Empty', [$hidden]),
        ]);

        $result = $this->builder->buildFormSections($collection);

        self::assertCount(1, $result);
        self::assertSame('tabs', $result[0]['type']);
        self::assertCount(1, $result[0]['tabsData']);
        self::assertSame('Info', $result[0]['tabsData'][0]['tab']->getLabel());
    }

    public function testTabsDroppedWhenAllTabsEmpty(): void
    {
        $collection = FieldCollection::make([
            Tabs::make()
                ->tab('Empty', [TextField::make('x')->hideOnForm()]),
        ]);

        $result = $this->builder->buildFormSections($collection);

        self::assertSame([], $result);
    }

    public function testCalloutInsideTabIsKeptRegardlessOfFieldFilter(): void
    {
        $callout = Callout::make('Note');
        $collection = FieldCollection::make([
            Tabs::make()->tab('Tab', [$callout]),
        ]);

        $result = $this->builder->buildFormSections($collection);

        self::assertCount(1, $result);
        self::assertSame($callout, $result[0]['tabsData'][0]['fields'][0]);
    }

    public function testWizardWithVisibleStep(): void
    {
        $field = TextField::make('step_field');
        $collection = FieldCollection::make([
            Wizard::make()->step('Step 1', [$field]),
        ]);

        $result = $this->builder->buildFormSections($collection);

        self::assertCount(1, $result);
        self::assertSame('wizard', $result[0]['type']);
        self::assertCount(1, $result[0]['stepsData']);
        self::assertSame([$field], $result[0]['stepsData'][0]['fields']);
    }

    public function testWizardDroppedWhenAllStepsEmpty(): void
    {
        $collection = FieldCollection::make([
            Wizard::make()->step('Step 1', [TextField::make('x')->hideOnForm()]),
        ]);

        $result = $this->builder->buildFormSections($collection);

        self::assertSame([], $result);
    }

    public function testStackedColumnExpandsToIndividualFieldEntries(): void
    {
        $f1 = TextField::make('a');
        $f2 = TextField::make('b');
        $column = StackedColumn::make('col')->withFields([$f1, $f2]);
        $collection = FieldCollection::make([$column]);

        $result = $this->builder->buildFormSections($collection);

        self::assertCount(2, $result);
        self::assertSame('field', $result[0]['type']);
        self::assertSame($f1, $result[0]['field']);
        self::assertSame($f2, $result[1]['field']);
    }

    public function testStackedColumnHiddenFieldsFiltered(): void
    {
        $visible = TextField::make('a');
        $hidden  = TextField::make('b')->hideOnForm();
        $column = StackedColumn::make('col')->withFields([$visible, $hidden]);
        $collection = FieldCollection::make([$column]);

        $result = $this->builder->buildFormSections($collection);

        self::assertCount(1, $result);
        self::assertSame($visible, $result[0]['field']);
    }

    public function testBareCalloutIsIncluded(): void
    {
        $callout = Callout::make('Warning!')->withVariant('warning');
        $collection = FieldCollection::make([$callout]);

        $result = $this->builder->buildFormSections($collection);

        self::assertCount(1, $result);
        self::assertSame('callout', $result[0]['type']);
        self::assertSame($callout, $result[0]['callout']);
    }

    public function testBareFieldIsIncluded(): void
    {
        $field = TextField::make('name');
        $collection = FieldCollection::make([$field]);

        $result = $this->builder->buildFormSections($collection);

        self::assertCount(1, $result);
        self::assertSame('field', $result[0]['type']);
        self::assertSame($field, $result[0]['field']);
    }

    public function testBareFieldHiddenOnFormIsExcluded(): void
    {
        $collection = FieldCollection::make([TextField::make('secret')->hideOnForm()]);

        $result = $this->builder->buildFormSections($collection);

        self::assertSame([], $result);
    }

    // ---- buildDetailSections ---------------------------------------------

    public function testBuildDetailSectionsFiltersHideOnDetail(): void
    {
        $visible = TextField::make('name');
        $hidden  = TextField::make('internal')->hideOnDetail();
        $collection = FieldCollection::make([$visible, $hidden]);

        $result = $this->builder->buildDetailSections($collection);

        self::assertCount(1, $result);
        self::assertSame($visible, $result[0]['field']);
    }

    public function testBuildDetailSectionsIncludesFormHiddenField(): void
    {
        // A field hidden on form but visible on detail must appear in detail sections
        $field = TextField::make('readonly_detail')->hideOnForm();
        $collection = FieldCollection::make([$field]);

        $result = $this->builder->buildDetailSections($collection);

        self::assertCount(1, $result);
        self::assertSame($field, $result[0]['field']);
    }

    // ---- isHidden(Security) integration ----------------------------------

    public function testHideWhenCallbackIsRespected(): void
    {
        $this->security
            ->method('isGranted')
            ->willReturn(true);

        $field = TextField::make('admin_only')->hideWhen(fn (Security $s) => true);
        $collection = FieldCollection::make([$field]);

        $result = $this->builder->buildFormSections($collection);

        self::assertSame([], $result);
    }
}
