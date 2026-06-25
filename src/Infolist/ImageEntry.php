<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Infolist;

final class ImageEntry extends AbstractEntry
{
    private ?\Closure $urlCallback = null;
    private string|\Closure|null $alt = null;
    private int $width = 96;
    private int $height = 96;

    public function urlUsing(\Closure $callback): self
    {
        $this->urlCallback = $callback;

        return $this;
    }

    public function alt(string|\Closure $alt): self
    {
        $this->alt = $alt;

        return $this;
    }

    public function width(int $width): self
    {
        $this->width = $this->validateDimension($width);

        return $this;
    }

    public function height(int $height): self
    {
        $this->height = $this->validateDimension($height);

        return $this;
    }

    public function resolveUrl(mixed $state, object $record): ?string
    {
        return SafeUrl::normalize(null !== $this->urlCallback ? ($this->urlCallback)($state, $record) : $state);
    }

    public function resolveAlt(mixed $state, object $record): string
    {
        $alt = $this->alt instanceof \Closure ? ($this->alt)($state, $record) : $this->alt;

        return null === $alt ? '' : (string) $alt;
    }

    public function getWidth(): int
    {
        return $this->width;
    }

    public function getHeight(): int
    {
        return $this->height;
    }

    /** @return array<string, mixed> */
    public function buildRenderedData(object $record, \Symfony\Component\PropertyAccess\PropertyAccessorInterface $accessor): array
    {
        $state = $this->resolveState($record, $accessor);
        $url = $this->resolveUrl($state, $record);

        return [
            'entry' => $this,
            'state' => InfolistRenderer::normalizeState($state),
            'empty' => null === $url,
            'type' => 'image',
            'url' => $url,
            'alt' => $this->resolveAlt($state, $record),
            'width' => $this->getWidth(),
            'height' => $this->getHeight(),
        ];
    }

    private function validateDimension(int $dimension): int
    {
        if ($dimension < 1 || $dimension > 4096) {
            throw new \InvalidArgumentException('Image dimensions must be between 1 and 4096 pixels.');
        }

        return $dimension;
    }
}
