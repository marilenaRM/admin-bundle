<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Bundle\SecurityBundle\Security;

final class FieldCollection implements \IteratorAggregate, \Countable
{
    /** @var FieldInterface[] */
    private array $fields = [];

    private function __construct() {}

    /** @param FieldInterface[] $fields */
    public static function make(array $fields = []): self
    {
        $collection = new self();
        foreach ($fields as $field) {
            $collection->add($field);
        }
        return $collection;
    }

    public function add(FieldInterface $field): self
    {
        $this->fields[$field->getName()] = $field;
        return $this;
    }

    /** @return FieldInterface[] */
    public function getListFields(?Security $security = null): array
    {
        return array_values(array_filter(
            $this->fields,
            fn (FieldInterface $f) => $f->isShownOnIndex() && ($security === null || !$f->isHidden($security)),
        ));
    }

    /** @return FieldInterface[] */
    public function getFormFields(?Security $security = null): array
    {
        return array_values(array_filter(
            $this->fields,
            fn (FieldInterface $f) => $f->isShownOnForm() && ($security === null || !$f->isHidden($security)),
        ));
    }

    /** @return FieldInterface[] */
    public function getSearchableFields(?Security $security = null): array
    {
        return array_values(array_filter(
            $this->fields,
            fn (FieldInterface $f) => $f->isSearchable() && ($security === null || !$f->isHidden($security)),
        ));
    }

    /** @return FieldInterface[] */
    public function getSortableFields(?Security $security = null): array
    {
        return array_values(array_filter(
            $this->fields,
            fn (FieldInterface $f) => $f->isSortable() && ($security === null || !$f->isHidden($security)),
        ));
    }

    public function has(string $name): bool
    {
        return isset($this->fields[$name]);
    }

    public function get(string $name): FieldInterface
    {
        return $this->fields[$name] ?? throw new \InvalidArgumentException(sprintf('Field "%s" not found.', $name));
    }

    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->fields);
    }

    public function count(): int
    {
        return \count($this->fields);
    }
}
