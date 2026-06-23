<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Navigation;

final class NavigationLink implements NavigationItemInterface
{
    private function __construct(
        private readonly string $label,
        private readonly string $url,
    ) {}

    public static function make(string $label, string $url): self
    {
        if (str_starts_with($url, '/') || str_starts_with($url, '#')) {
            return new self($label, $url);
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new \InvalidArgumentException(sprintf('NavigationLink URL must use http or https scheme, or start with "/" for relative URLs, "%s" given.', $url));
        }

        return new self($label, $url);
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getUrl(): string
    {
        return $this->url;
    }
}
