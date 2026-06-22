<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Infolist;

/** @internal */
final class SafeUrl
{
    public static function normalize(mixed $url): ?string
    {
        if (null === $url || (!\is_scalar($url) && !$url instanceof \Stringable)) {
            return null;
        }

        $url = trim((string) $url);
        if ('' === $url || str_contains($url, "\0") || preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return null;
        }

        if (str_starts_with($url, '//') || str_starts_with($url, '\\\\')) {
            return null;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        if (null !== $scheme && !\in_array(strtolower((string) $scheme), ['http', 'https'], true)) {
            return null;
        }

        return $url;
    }
}
