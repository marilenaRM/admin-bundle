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
                $this->fieldMap[$field->getName()] = $field;
            }
        } elseif ($item instanceof Tabs) {
            foreach ($item->getTabs() as $tab) {
                foreach ($tab->getFields() as $field) {
                    $this->fieldMap[$field->getName()] = $field;
                }
            }
        } else {
            /** @var FieldInterface $item */
            $this->fieldMap[$item->getName()] = $item;
        }

        return $this;
    }

    /** @return FieldInterface[] */
    public function getListFields(?Security $security = null): array
    {
        return array_values(array_filter(
            $this->fieldMap,
            fn (FieldInterface $f) => $f->isShownOnIndex() && ($security === null || !$f->isHidden($security)),
        ));
    }

    /** @return FieldInterface[] */
    public function getFormFields(?Security $security = null): array
    {
        return array_values(array_filter(
            $this->fieldMap,
            fn (FieldInterface $f) => $f->isShownOnForm() && ($security === null || !$f->isHidden($security)),
        ));
    }

    /** @return FieldInterface[] */
    public function getDetailFields(?Security $security = null): array
    {
        return array_values(array_filter(
            $this->fieldMap,
            fn (FieldInterface $f) => $security === null || !$f->isHidden($security),
        ));
    }

    /** @return FieldInterface[] */
    public function getSearchableFields(?Security $security = null): array
    {
        return array_values(array_filter(
            $this->fieldMap,
            fn (FieldInterface $f) => $f->isSearchable() && ($security === null || !$f->isHidden($security)),
        ));
    }

    /** @return FieldInterface[] */
    public function getSortableFields(?Security $security = null): array
    {
        return array_values(array_filter(
            $this->fieldMap,
            fn (FieldInterface $f) => $f->isSortable() && ($security === null || !$f->isHidden($security)),
        ));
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
        return \count($this->fieldMap);
    }
}
