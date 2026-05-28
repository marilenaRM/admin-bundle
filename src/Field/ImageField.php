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
        if (class_exists(\Vich\UploaderBundle\Form\Type\VichImageType::class)) {
            return \Vich\UploaderBundle\Form\Type\VichImageType::class;
        }

        return ImageUploadType::class;
    }

    public function getFormOptions(): array
    {
        if (class_exists(\Vich\UploaderBundle\Form\Type\VichImageType::class)) {
            return ['label' => $this->getLabel(), 'required' => false, 'allow_delete' => true];
        }

        return [
            'label' => $this->getLabel(),
            'required' => false,
            'upload_dir' => $this->uploadDir ?? 'uploads/images',
            'allowed_mime_types' => $this->allowedMimeTypes ?? self::DEFAULT_MIME_TYPES,
            'max_size' => $this->maxSize,
        ];
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '<span class="text-gray-400">—</span>';
        }

        $alt = htmlspecialchars((string) $value, ENT_QUOTES);
        $src = htmlspecialchars('/' . ($this->uploadDir ?? 'uploads/images') . '/' . (string) $value, ENT_QUOTES);

        return sprintf(
            '<img src="%s" alt="%s" width="%d" height="%d" class="object-cover rounded" loading="lazy">',
            $src,
            $alt,
            $this->thumbnailWidth,
            $this->thumbnailHeight,
        );
    }
}
