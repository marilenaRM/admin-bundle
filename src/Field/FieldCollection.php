<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Bundle\SecurityBundle\Security;

final class FieldCollection implements \IteratorAggregate, \Countable
{
    /** @var list<FieldOrSectionInterface> */
    private array $items = [];

    /** @var array<string, FieldInterface> */
    private array $fieldMap = [];

    private function __construct() {}

    /** @param FieldOrSectionInterface[] $fields */
    public static function make(array $fields = []): self
    {
        $collection = new self();
        foreach ($fields as $field) {
            $collection->add($field);
        }

        return $collection;
    }

    public function add(FieldOrSectionInterface $item): self
    {
        $this->items[] = $item;

        if ($item instanceof Section) {
            foreach ($item->getFields() as $field) {
                $this->registerField($field);
            }
        } elseif ($item instanceof Tabs) {
            foreach ($item->getTabs() as $tab) {
                foreach ($tab->getFields() as $field) {
                    if ($field instanceof FieldInterface) {
                        $this->registerField($field);
                    }
                }
            }
        } elseif ($item instanceof Wizard) {
            foreach ($item->getSteps() as $step) {
                foreach ($step->getFields() as $field) {
                    if ($field instanceof FieldInterface) {
                        $this->registerField($field);
                    }
                }
            }
        } elseif ($item instanceof StackedColumnInterface) {
            foreach ($item->getStackedFields() as $field) {
                $this->registerField($field);
            }
        } elseif ($item instanceof FieldInterface) {
            $this->registerField($item);
        }

        return $this;
    }

    private function registerField(FieldInterface $field): void
    {
        if (isset($this->fieldMap[$field->getName()])) {
            throw new \LogicException(sprintf('Field "%s" is already registered in this collection.', $field->getName()));
        }

        $this->fieldMap[$field->getName()] = $field;
    }

    /** @return FieldInterface[] */
    public function getListFields(?Security $security = null): array
    {
        return array_values(array_filter(
            $this->fieldMap,
            fn (FieldInterface $f) => $f->isShownOnIndex()
                && ($security === null || !$f->isHidden($security))
                && ($security === null || $this->isFieldPermissionGranted($f, $security)),
        ));
    }

    /** @return FieldInterface[] */
    public function getFormFields(?Security $security = null): array
    {
        return array_values(array_filter(
            $this->fieldMap,
            fn (FieldInterface $f) => $f->isShownOnForm()
                && ($security === null || !$f->isHidden($security))
                && ($security === null || $this->isFieldPermissionGranted($f, $security)),
        ));
    }

    /** @return FieldInterface[] */
    public function getDetailFields(?Security $security = null): array
    {
        return array_values(array_filter(
            $this->fieldMap,
            fn (FieldInterface $f) => $f->isShownOnDetail()
                && ($security === null || !$f->isHidden($security))
                && ($security === null || $this->isFieldPermissionGranted($f, $security)),
        ));
    }

    /** @return FieldInterface[] */
    public function getSearchableFields(?Security $security = null): array
    {
        return array_values(array_filter(
            $this->fieldMap,
            fn (FieldInterface $f) => $f->isSearchable()
                && ($security === null || !$f->isHidden($security))
                && ($security === null || $this->isFieldPermissionGranted($f, $security)),
        ));
    }

    /** @return FieldInterface[] */
    public function getSortableFields(?Security $security = null): array
    {
        return array_values(array_filter(
            $this->fieldMap,
            fn (FieldInterface $f) => $f->isSortable()
                && ($security === null || !$f->isHidden($security))
                && ($security === null || $this->isFieldPermissionGranted($f, $security)),
        ));
    }

    private function isFieldPermissionGranted(FieldInterface $field, Security $security): bool
    {
        if (!$field instanceof SecuredFieldInterface) {
            return true;
        }

        $permission = $field->getPermission();
        if ($permission === null) {
            return true;
        }

        return $security->isGranted($permission);
    }

    public function has(string $name): bool
    {
        return isset($this->fieldMap[$name]);
    }

    public function get(string $name): FieldInterface
    {
        return $this->fieldMap[$name] ?? throw new \InvalidArgumentException(sprintf('Field "%s" not found.', $name));
    }

    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->items);
    }

    public function count(): int
    {
        return \count($this->items);
    }

    /**
     * Returns column slots for table header/cell rendering.
     * Each slot is either a bare FieldInterface or a StackedColumnInterface.
     * Only includes columns that are shown on index.
     * Tabs, Section and Wizard wrappers are expanded to their nested fields.
     *
     * @return list<FieldInterface|StackedColumnInterface>
     */
    public function getColumnLayout(?Security $security = null): array
    {
        $slots = [];
        foreach ($this->items as $item) {
            if ($item instanceof StackedColumnInterface && $item->isShownOnIndex()) {
                $visibleNested = array_filter(
                    $item->getStackedFields(),
                    fn (FieldInterface $f) => $f->isShownOnIndex()
                        && ($security === null || !$f->isHidden($security))
                        && ($security === null || $this->isFieldPermissionGranted($f, $security)),
                );
                if ($visibleNested !== []) {
                    $slots[] = $item;
                }
            } elseif ($item instanceof Tabs) {
                foreach ($item->getTabs() as $tab) {
                    foreach ($tab->getFields() as $field) {
                        if ($field instanceof FieldInterface
                            && $field->isShownOnIndex()
                            && ($security === null || !$field->isHidden($security))
                            && ($security === null || $this->isFieldPermissionGranted($field, $security))) {
                            $slots[] = $field;
                        }
                    }
                }
            } elseif ($item instanceof Section) {
                foreach ($item->getFields() as $field) {
                    if ($field instanceof FieldInterface
                        && $field->isShownOnIndex()
                        && ($security === null || !$field->isHidden($security))
                        && ($security === null || $this->isFieldPermissionGranted($field, $security))) {
                        $slots[] = $field;
                    }
                }
            } elseif ($item instanceof Wizard) {
                foreach ($item->getSteps() as $step) {
                    foreach ($step->getFields() as $field) {
                        if ($field instanceof FieldInterface
                            && $field->isShownOnIndex()
                            && ($security === null || !$field->isHidden($security))
                            && ($security === null || $this->isFieldPermissionGranted($field, $security))) {
                            $slots[] = $field;
                        }
                    }
                }
            } elseif ($item instanceof FieldInterface
                && $item->isShownOnIndex()
                && ($security === null || !$item->isHidden($security))
                && ($security === null || $this->isFieldPermissionGranted($item, $security))) {
                $slots[] = $item;
            }
        }

        return $slots;
    }
}
