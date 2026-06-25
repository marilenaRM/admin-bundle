<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Infolist;

final class IconEntry extends AbstractEntry
{
    private const array ICONS = ['check', 'x-mark', 'information-circle', 'exclamation-triangle', 'star', 'eye', 'document', 'photo', 'link'];

    private string|\Closure|null $icon = null;
    /** @var array<string, string> */
    private array $icons = [];
    private string|\Closure $color = 'gray';

    public function icon(string|\Closure $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    /** @param array<string, string> $icons */
    public function icons(array $icons): self
    {
        $this->icons = $icons;

        return $this;
    }

    public function color(string|\Closure $color): self
    {
        $this->color = $color;

        return $this;
    }

    public function resolveIcon(mixed $state): ?string
    {
        $icon = $this->icon instanceof \Closure
            ? ($this->icon)($state)
            : ($this->icon ?? $this->icons[$this->stateKey($state)] ?? null);

        return \is_string($icon) && \in_array($icon, self::ICONS, true) ? $icon : null;
    }

    public function resolveColor(mixed $state): string
    {
        return ColorPalette::normalize($this->color instanceof \Closure ? ($this->color)($state) : $this->color);
    }

    /** @return array<string, mixed> */
    public function buildRenderedData(object $record, \Symfony\Component\PropertyAccess\PropertyAccessorInterface $accessor): array
    {
        $state = $this->resolveState($record, $accessor);

        return [
            'entry' => $this,
            'state' => InfolistRenderer::normalizeState($state),
            'empty' => null === $state || '' === $state || [] === $state,
            'type' => 'icon',
            'icon' => $this->resolveIcon($state),
            'color' => $this->resolveColor($state),
        ];
    }

    private function stateKey(mixed $state): string
    {
        return match (true) {
            $state instanceof \BackedEnum => (string) $state->value,
            $state instanceof \UnitEnum => $state->name,
            \is_scalar($state), $state instanceof \Stringable => (string) $state,
            default => '',
        };
    }
}
