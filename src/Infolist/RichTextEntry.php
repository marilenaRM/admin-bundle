<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Infolist;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

final class RichTextEntry extends AbstractEntry
{
    private static ?HtmlSanitizer $sanitizer = null;

    protected function normalizeState(mixed $state, object $record, PropertyAccessorInterface $accessor): mixed
    {
        if (null === $state || '' === $state) {
            return $state;
        }

        if (!\is_scalar($state) && !$state instanceof \Stringable) {
            throw new \LogicException('A rich text infolist entry state must be stringable.');
        }

        return $this->sanitize((string) $state);
    }

    public function sanitize(string $html): string
    {
        if (null === self::$sanitizer) {
            $config = new HtmlSanitizerConfig();
            foreach (['p', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li', 'blockquote', 'code', 'pre', 'br', 'hr'] as $element) {
                $config = $config->allowElement($element);
            }
            self::$sanitizer = new HtmlSanitizer($config);
        }

        return self::$sanitizer->sanitize($html);
    }

    /** @return array<string, mixed> */
    public function buildRenderedData(object $record, PropertyAccessorInterface $accessor): array
    {
        $state = $this->resolveState($record, $accessor);

        return [
            'entry' => $this,
            'state' => InfolistRenderer::normalizeState($state),
            'empty' => null === $state || '' === $state || [] === $state,
            'type' => 'rich_text',
        ];
    }
}
