<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Sensiolabs\LumineAdminBundle\Form\Type\FileUploadType;

class FileField extends AbstractField
{
    protected ?string $uploadDir = null;
    protected ?array $allowedMimeTypes = null;
    protected ?string $maxSize = null;

    public function setUploadDir(string $dir): static
    {
        $this->uploadDir = trim($dir, '/');

        return $this;
    }

    public function setAllowedMimeTypes(array $mimeTypes): static
    {
        $this->allowedMimeTypes = $mimeTypes;

        return $this;
    }

    public function setMaxSize(string $maxSize): static
    {
        $this->maxSize = $maxSize;

        return $this;
    }

    public function getFormType(): string
    {
        if (class_exists(\Vich\UploaderBundle\Form\Type\VichFileType::class)) {
            return \Vich\UploaderBundle\Form\Type\VichFileType::class;
        }

        return FileUploadType::class;
    }

    public function getFormOptions(): array
    {
        if (class_exists(\Vich\UploaderBundle\Form\Type\VichFileType::class)) {
            return array_merge(parent::getFormOptions(), ['allow_delete' => true]);
        }

        return array_merge(parent::getFormOptions(), [
            'upload_dir' => $this->uploadDir ?? 'uploads',
            'allowed_mime_types' => $this->allowedMimeTypes,
            'max_size' => $this->maxSize,
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '<span class="text-gray-400">—</span>';
        }

        $filename = htmlspecialchars((string) $value, ENT_QUOTES);
        $src = htmlspecialchars('/' . ($this->uploadDir ?? 'uploads') . '/' . (string) $value, ENT_QUOTES);

        return sprintf(
            '<a href="%s" target="_blank" rel="noopener" class="text-primary-600 hover:underline text-sm truncate max-w-xs inline-block">%s</a>',
            $src,
            $filename,
        );
    }
}
