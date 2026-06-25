<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Infolist;

final class MediaEntry extends AbstractEntry
{
    private const array TYPES = ['image', 'audio', 'video', 'download'];

    private string $type = 'download';
    private ?\Closure $urlCallback = null;

    public function type(string $type): self
    {
        if (!\in_array($type, self::TYPES, true)) {
            throw new \InvalidArgumentException(sprintf('Unsupported infolist media type "%s".', $type));
        }

        $this->type = $type;

        return $this;
    }

    public function urlUsing(\Closure $callback): self
    {
        $this->urlCallback = $callback;

        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function resolveUrl(mixed $state, object $record): ?string
    {
        return SafeUrl::normalize(null !== $this->urlCallback ? ($this->urlCallback)($state, $record) : $state);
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
            'type' => 'media',
            'url' => $url,
            'mediaType' => $this->getType(),
        ];
    }
}
