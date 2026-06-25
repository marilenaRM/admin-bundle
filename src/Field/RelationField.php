<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Validator\Constraints\NotBlank;

final class RelationField extends AbstractField
{
    /** @var class-string */
    private string $entityClass;
    private string|\Closure $choiceLabel;
    private ?\Closure $queryBuilder = null;
    private bool $multiple = false;
    private bool $expanded = false;
    private bool $autocomplete = false;
    private int $autocompleteLimit = 10;
    private string $autocompleteResourceSlug = '';
    private string $autocompleteSearchField = 'name';
    private bool $inlineCreate = false;
    private string $inlineCreateResourceSlug = '';
    private bool $nullable = false;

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

    public function nullable(): static
    {
        $this->nullable = true;
        return $this;
    }

    public function expanded(): static
    {
        $this->expanded = true;
        return $this;
    }

    public function searchable(string $resourceSlug, string $searchField = 'name', int $limit = 10): static
    {
        $this->autocomplete = true;
        $this->autocompleteResourceSlug = $resourceSlug;
        $this->autocompleteSearchField = $searchField;
        $this->autocompleteLimit = $limit;
        return $this;
    }

    public function withAllowCreate(string $targetResourceSlug): static
    {
        $this->inlineCreate = true;
        $this->inlineCreateResourceSlug = $targetResourceSlug;
        return $this;
    }

    public function isInlineCreate(): bool
    {
        return $this->inlineCreate;
    }

    public function getInlineCreateResourceSlug(): string
    {
        return $this->inlineCreateResourceSlug;
    }

    public function isAutocomplete(): bool
    {
        return $this->autocomplete;
    }

    public function getAutocompleteLimit(): int
    {
        return $this->autocompleteLimit;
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

        if (!$this->multiple && !$this->nullable) {
            $options['placeholder'] = '';
            $options['required'] = true;
            $options['constraints'] = [new NotBlank()];
        }

        if ($this->queryBuilder !== null) {
            $options['query_builder'] = $this->queryBuilder;
        }

        if ($this->multiple) {
            $options['multiple'] = true;
            $options['expanded'] = $this->expanded;
        }

        if ($this->autocomplete) {
            $options['attr'] = array_merge($options['attr'] ?? [], [
                'data-lumine-autocomplete' => '1',
                'data-lumine-autocomplete-multiple' => $this->multiple ? '1' : '0',
                'data-lumine-autocomplete-limit' => (string) $this->autocompleteLimit,
                'data-lumine-autocomplete-resource-slug' => $this->autocompleteResourceSlug,
                'data-lumine-autocomplete-field' => $this->autocompleteSearchField,
            ]);
        }

        if ($this->inlineCreate) {
            $options['attr'] = array_merge($options['attr'] ?? [], [
                'data-lumine-inline-create' => '1',
                'data-lumine-inline-create-resource-slug' => $this->inlineCreateResourceSlug,
            ]);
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
