<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Bridge\Doctrine\Form\Type\EntityType;

final class RelationField extends AbstractField
{
    /** @var class-string */
    private string $entityClass;
    private string|\Closure $choiceLabel;
    private ?\Closure $queryBuilder = null;
    private bool $multiple = false;
    private bool $expanded = false;

    public static function forEntity(string $name, string $entityClass, string|\Closure $choiceLabel = '__toString'): static
    {
        $field = new static($name);
        $field->entityClass = $entityClass;
        $field->choiceLabel = $choiceLabel;

        return $field;
    }

    public function setChoiceLabel(string|\Closure $choiceLabel): static
    {
        $this->choiceLabel = $choiceLabel;
        return $this;
    }

    public function setQueryBuilder(\Closure $queryBuilder): static
    {
        $this->queryBuilder = $queryBuilder;
        return $this;
    }

    public function multiple(): static
    {
        $this->multiple = true;
        return $this;
    }

    public function expanded(): static
    {
        $this->expanded = true;
        return $this;
    }

    public function getFormType(): string
    {
        return EntityType::class;
    }

    public function getFormOptions(): array
    {
        if (!isset($this->entityClass)) {
            throw new \LogicException(sprintf('Call %s::forEntity() instead of new() to build a RelationField.', self::class));
        }

        $options = array_merge(parent::getFormOptions(), [
            'class' => $this->entityClass,
            'choice_label' => $this->choiceLabel,
        ]);

        if ($this->queryBuilder !== null) {
            $options['query_builder'] = $this->queryBuilder;
        }

        if ($this->multiple) {
            $options['multiple'] = true;
            $options['expanded'] = $this->expanded;
        }

        return $options;
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null) {
            return '<span class="text-gray-400">—</span>';
        }

        if (is_iterable($value)) {
            $labels = [];
            foreach ($value as $item) {
                $labels[] = method_exists($item, '__toString')
                    ? htmlspecialchars((string) $item, ENT_QUOTES)
                    : htmlspecialchars(get_class($item), ENT_QUOTES);
            }
            return $labels !== [] ? implode(', ', $labels) : '<span class="text-gray-400">—</span>';
        }

        if (method_exists($value, '__toString')) {
            return htmlspecialchars((string) $value, ENT_QUOTES);
        }

        return htmlspecialchars(get_class($value), ENT_QUOTES);
    }
}
