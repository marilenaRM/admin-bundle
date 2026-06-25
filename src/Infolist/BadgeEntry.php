<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Infolist;

final class BadgeEntry extends AbstractEntry
{
    /** @var array<string, string> */
    private array $colors = [];
    private ?\Closure $colorCallback = null;

    /** @param array<string, string> $colors */
    public function colors(array $colors): self
    {
        if (null !== $this->colorCallback) {
            throw new \LogicException('Cannot combine colors() with color().');
        }

        $this->colors = $colors;

        return $this;
    }

    public function color(\Closure $callback): self
    {
        if ([] !== $this->colors) {
            throw new \LogicException('Cannot combine color() with colors().');
        }

        $this->colorCallback = $callback;

        return $this;
    }

    public function resolveColor(mixed $state): string
    {
        $color = null !== $this->colorCallback
            ? ($this->colorCallback)($state)
            : $this->colors[$this->stateKey($state)] ?? 'gray';

        return ColorPalette::normalize($color);
    }

    /** @return array<string, mixed> */
    public function buildRenderedData(object $record, \Symfony\Component\PropertyAccess\PropertyAccessorInterface $accessor): array
    {
        $state = $this->resolveState($record, $accessor);

        return [
            'entry' => $this,
            'state' => InfolistRenderer::normalizeState($state),
            'empty' => null === $state || '' === $state || [] === $state,
            'type' => 'badge',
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
