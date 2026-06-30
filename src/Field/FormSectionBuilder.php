<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Bundle\SecurityBundle\Security;

/**
 * Builds the section/layout tree for form and detail views from a FieldCollection.
 *
 * Extracted from AdminController to keep the chain-of-instanceof dispatch in one place.
 * Each new layout type only requires a change here, not in the controller.
 */
final class FormSectionBuilder
{
    public function __construct(private readonly Security $security) {}

    /**
     * Build sections for form rendering (new / edit pages).
     *
     * @return list<array<string, mixed>>
     */
    public function buildFormSections(FieldCollection $collection): array
    {
        return $this->buildSections(
            $collection,
            fn (mixed $f) => $f instanceof FieldInterface
                && $f->isShownOnForm()
                && !$f->isHidden($this->security)
                && $this->isFieldPermissionGranted($f),
        );
    }

    /**
     * Build sections for detail (show page) rendering.
     *
     * @return list<array<string, mixed>>
     */
    public function buildDetailSections(FieldCollection $collection): array
    {
        return $this->buildSections(
            $collection,
            fn (mixed $f) => $f instanceof FieldInterface
                && $f->isShownOnDetail()
                && !$f->isHidden($this->security)
                && $this->isFieldPermissionGranted($f),
        );
    }

    private function isFieldPermissionGranted(FieldInterface $field): bool
    {
        if (!$field instanceof SecuredFieldInterface) {
            return true;
        }

        $permission = $field->getPermission();
        if ($permission === null) {
            return true;
        }

        return $this->security->isGranted($permission);
    }

    /**
     * @param callable(mixed): bool $fieldFilter
     * @return list<array{type: string, section?: Section, tabs?: Tabs, wizard?: Wizard, fields?: FieldInterface[], tabsData?: array<array{tab: Tab, fields: FieldInterface[]}>, stepsData?: array<array{step: Step, fields: FieldInterface[]}>, field?: FieldInterface, callout?: Callout}>
     */
    private function buildSections(FieldCollection $collection, callable $fieldFilter): array
    {
        $sections = [];
        foreach ($collection as $item) {
            if ($item instanceof Section) {
                $visible = array_values(array_filter($item->getFields(), $fieldFilter));
                if ($visible !== []) {
                    $sections[] = ['type' => 'section', 'section' => $item, 'fields' => $visible];
                }
            } elseif ($item instanceof Tabs) {
                $tabsData = [];
                foreach ($item->getTabs() as $tab) {
                    $items = [];
                    foreach ($tab->getFields() as $field) {
                        if ($field instanceof Callout) {
                            $items[] = $field;
                        } elseif ($fieldFilter($field)) {
                            $items[] = $field;
                        }
                    }
                    if ($items !== []) {
                        $tabsData[] = ['tab' => $tab, 'fields' => $items];
                    }
                }
                if ($tabsData !== []) {
                    $sections[] = ['type' => 'tabs', 'tabs' => $item, 'tabsData' => $tabsData];
                }
            } elseif ($item instanceof Wizard) {
                $stepsData = [];
                foreach ($item->getSteps() as $step) {
                    $visible = array_values(array_filter($step->getFields(), $fieldFilter));
                    if ($visible !== []) {
                        $stepsData[] = ['step' => $step, 'fields' => $visible];
                    }
                }
                if ($stepsData !== []) {
                    $sections[] = ['type' => 'wizard', 'wizard' => $item, 'stepsData' => $stepsData];
                }
            } elseif ($item instanceof StackedColumnInterface) {
                foreach ($item->getStackedFields() as $field) {
                    if ($fieldFilter($field)) {
                        $sections[] = ['type' => 'field', 'field' => $field];
                    }
                }
            } elseif ($item instanceof Callout) {
                $sections[] = ['type' => 'callout', 'callout' => $item];
            } elseif ($item instanceof FieldInterface && $fieldFilter($item)) {
                $sections[] = ['type' => 'field', 'field' => $item];
            }
        }

        return $sections;
    }
}
