<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Sensiolabs\LumineAdminBundle\Form\Type\BuilderType;

final class BuilderField extends AbstractField
{
    /** @var array<string, BuilderBlockDefinition> indexed by block name */
    private array $blockDefinitions = [];
    private bool $allowReorder = false;

    public function withBlock(BuilderBlockDefinition $definition): static
    {
        $this->blockDefinitions[$definition->getName()] = $definition;
        return $this;
    }

    public function withAllowReorder(bool $allow = true): static
    {
        $this->allowReorder = $allow;
        return $this;
    }

    public function getFormType(): string
    {
        return BuilderType::class;
    }

    public function getFormOptions(): array
    {
        if ($this->blockDefinitions === []) {
            throw new \LogicException(sprintf(
                'Call %s::withBlock() at least once before using BuilderField.',
                self::class,
            ));
        }

        return array_merge(parent::getFormOptions(), [
            'block_definitions' => $this->blockDefinitions,
            'allow_reorder' => $this->allowReorder,
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null || $value === '' || $value === '[]') {
            return '<span class="text-gray-400">—</span>';
        }

        $blocks = is_string($value) ? json_decode($value, true) : $value;

        if (!is_array($blocks) || $blocks === []) {
            return '<span class="text-gray-400">—</span>';
        }

        $counts = [];
        foreach ($blocks as $block) {
            $type = $block['_type'] ?? 'unknown';
            $label = isset($this->blockDefinitions[$type])
                ? $this->blockDefinitions[$type]->getLabel()
                : $type;
            $counts[$label] = ($counts[$label] ?? 0) + 1;
        }

        $parts = [];
        foreach ($counts as $label => $count) {
            $escapedLabel = htmlspecialchars($label, ENT_QUOTES);
            $parts[] = $count > 1 ? "{$count}× {$escapedLabel}" : $escapedLabel;
        }

        return htmlspecialchars(implode(', ', $parts), ENT_QUOTES);
    }
}
