<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Sensiolabs\LumineAdminBundle\Form\Type\ImageUploadType;

final class ImageField extends FileField
{
    private const array DEFAULT_MIME_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml'];

    private int $thumbnailWidth = 48;
    private int $thumbnailHeight = 48;

    public function setThumbnailWidth(int $width): static
    {
        $this->thumbnailWidth = $width;

        return $this;
    }

    public function setThumbnailHeight(int $height): static
    {
        $this->thumbnailHeight = $height;

        return $this;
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
            return '<span class="text-gray-400">—</span>';
        }

        $filename = (string) $value;
        $alt = htmlspecialchars($filename, ENT_QUOTES);
        $src = htmlspecialchars('/' . $this->getEffectiveUploadDir() . '/' . $filename, ENT_QUOTES);

        return sprintf(
            '<img src="%s" alt="%s" width="%d" height="%d" class="object-cover rounded" loading="lazy">',
            $src,
            $alt,
            $this->thumbnailWidth,
            $this->thumbnailHeight,
        );
    }

    protected function getEffectiveUploadDir(): string
    {
        return $this->uploadDir ?? 'uploads/images';
    }

    private function hasVichImage(): bool
    {
        return class_exists(\Vich\UploaderBundle\Form\Type\VichImageType::class);
    }
}
