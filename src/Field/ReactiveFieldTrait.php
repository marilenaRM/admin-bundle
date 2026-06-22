<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

trait ReactiveFieldTrait
{
    private ?array $visibleWhenSpec = null;
    private ?array $disabledWhenSpec = null;
    private ?array $requiredWhenSpec = null;
    private bool $computed = false;
    private ?\Closure $computedCallback = null;
    private array $computedWatchFields = [];

    public function withVisibleWhen(string $watchField, string $op, mixed $value): static
    {
        $this->visibleWhenSpec = ['field' => $watchField, 'op' => $op, 'value' => $value];
        return $this;
    }

    public function withDisabledWhen(string $watchField, string $op, mixed $value): static
    {
        $this->disabledWhenSpec = ['field' => $watchField, 'op' => $op, 'value' => $value];
        return $this;
    }

    public function withRequiredWhen(string $watchField, string $op, mixed $value): static
    {
        $this->requiredWhenSpec = ['field' => $watchField, 'op' => $op, 'value' => $value];
        return $this;
    }

    public function withComputedFrom(array $watchFields, \Closure $callback): static
    {
        $this->computed = true;
        $this->computedWatchFields = $watchFields;
        $this->computedCallback = $callback;
        return $this;
    }

    public function getVisibleWhenSpec(): ?array
    {
        return $this->visibleWhenSpec;
    }

    public function getDisabledWhenSpec(): ?array
    {
        return $this->disabledWhenSpec;
    }

    public function getRequiredWhenSpec(): ?array
    {
        return $this->requiredWhenSpec;
    }

    public function isComputed(): bool
    {
        return $this->computed;
    }

    public function getComputedWatchFields(): array
    {
        return $this->computedWatchFields;
    }

    public function computeValue(array $formValues): mixed
    {
        if ($this->computedCallback === null) {
            throw new \LogicException(sprintf('Field "%s" is not a computed field.', $this->name ?? 'unknown'));
        }

        return ($this->computedCallback)($formValues);
    }

    protected function buildReactiveAttr(): array
    {
        $attrs = [];

        if ($this->visibleWhenSpec !== null) {
            $attrs['data-reactive-visible-when'] = json_encode($this->visibleWhenSpec, JSON_THROW_ON_ERROR);
        }

        if ($this->disabledWhenSpec !== null) {
            $attrs['data-reactive-disabled-when'] = json_encode($this->disabledWhenSpec, JSON_THROW_ON_ERROR);
        }

        if ($this->requiredWhenSpec !== null) {
            $attrs['data-reactive-required-when'] = json_encode($this->requiredWhenSpec, JSON_THROW_ON_ERROR);
        }

        if ($this->computed) {
            $attrs['data-reactive-computed'] = 'true';
            $attrs['data-reactive-watch'] = json_encode($this->computedWatchFields, JSON_THROW_ON_ERROR);
        }

        return $attrs;
    }
}
