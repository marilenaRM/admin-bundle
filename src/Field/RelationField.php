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

        return $options;
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null) {
            return '<span class="text-gray-400">—</span>';
        }

        if (method_exists($value, '__toString')) {
            return htmlspecialchars((string) $value, ENT_QUOTES);
        }

        return htmlspecialchars(get_class($value), ENT_QUOTES);
    }
}
