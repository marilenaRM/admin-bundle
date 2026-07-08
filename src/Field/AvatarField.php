<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Sensiolabs\LumineAdminBundle\Form\Type\ImageUploadType;

/**
 * Circular avatar variant of ImageField, with an initials fallback when no
 * image is set (BKL-254).
 *
 * Extends FileField directly rather than ImageField — ImageField is final,
 * matching this codebase's "classes are final" convention — so AvatarField
 * mirrors ImageField's own image-specific behavior (MIME allowlist, Vich
 * image detection) as a sibling FileField subclass instead of a child of
 * ImageField.
 *
 * renderValue() alone cannot compute the initials fallback: FieldInterface
 * only ever passes the field's own raw value, never the parent entity, at
 * every call site (list, detail, export, dashboard widgets). To keep that
 * contract untouched, AvatarField exposes an optional second rendering path,
 * renderAvatar(), that callers with entity access (list + detail pages) can
 * use via `instanceof AvatarField` — mirroring the existing
 * `instanceof RepeaterField` / `method_exists($field, 'renderDetailValue')`
 * checks already used for other per-field render variants. Any other call
 * site (CSV export, dashboard table widgets, embedded OneToMany tables)
 * keeps using the inherited image-only renderValue().
 */
final class AvatarField extends FileField
{
    private const array DEFAULT_MIME_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    private int $size = 40;
    private ?string $nameField = null;

    public function withSize(int $size): static
    {
        $this->size = $size;

        return $this;
    }

    public function withNameField(string $field): static
    {
        $this->nameField = $field;

        return $this;
    }

    public function getNameField(): ?string
    {
        return $this->nameField;
    }

    public function getFormType(): string
    {
        if ($this->hasVichImage()) {
            return \Vich\UploaderBundle\Form\Type\VichImageType::class;
        }

        return ImageUploadType::class;
    }

    public function getFormOptions(): array
    {
        if ($this->hasVichImage()) {
            return array_merge(parent::getFormOptions(), ['allow_delete' => true]);
        }

        return array_merge(parent::getFormOptions(), [
            'allowed_mime_types' => $this->allowedMimeTypes ?? self::DEFAULT_MIME_TYPES,
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return $this->renderInitials(null);
        }

        return $this->renderImage($value);
    }

    /**
     * Entity-aware rendering used by callers that can resolve the configured
     * name field (list and detail pages). Falls back to the plain image-only
     * rendering when no name field is configured.
     */
    public function renderAvatar(mixed $imageValue, mixed $nameValue): string
    {
        if ($imageValue !== null && $imageValue !== '') {
            return $this->renderImage($imageValue);
        }

        return $this->renderInitials($nameValue);
    }

    protected function getEffectiveUploadDir(): string
    {
        return $this->uploadDir ?? 'uploads/images';
    }

    private function renderImage(mixed $value): string
    {
        $filename = (string) $value;
        $alt = htmlspecialchars($filename, \ENT_QUOTES);
        $src = htmlspecialchars('/' . $this->getEffectiveUploadDir() . '/' . $filename, \ENT_QUOTES);

        return sprintf(
            '<img src="%s" alt="%s" width="%1$d" height="%1$d" class="rounded-full object-cover" style="width:%1$dpx;height:%1$dpx" loading="lazy">',
            $this->size,
            $src,
            $alt,
        );
    }

    private function renderInitials(mixed $nameValue): string
    {
        $initials = $this->extractInitials($nameValue);
        $fontSize = max(10, (int) round($this->size * 0.4));

        return sprintf(
            '<span class="inline-flex items-center justify-center rounded-full bg-indigo-100 font-medium text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-300" style="width:%1$dpx;height:%1$dpx;font-size:%2$dpx" aria-hidden="true">%3$s</span>',
            $this->size,
            $fontSize,
            htmlspecialchars($initials, \ENT_QUOTES),
        );
    }

    private function extractInitials(mixed $nameValue): string
    {
        if (!is_string($nameValue) || trim($nameValue) === '') {
            return '?';
        }

        $words = array_values(array_filter(preg_split('/\s+/', trim($nameValue)) ?: []));

        if ($words === []) {
            return '?';
        }

        if (\count($words) === 1) {
            return mb_strtoupper(mb_substr($words[0], 0, 2));
        }

        return mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[\count($words) - 1], 0, 1));
    }

    private function hasVichImage(): bool
    {
        return class_exists(\Vich\UploaderBundle\Form\Type\VichImageType::class);
    }
}
