<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Sensiolabs\LumineAdminBundle\Form\Type\FileUploadType;

class FileField extends AbstractField
{
    protected ?string $uploadDir = null;
    protected ?array $allowedMimeTypes = null;
    protected ?string $maxSize = null;
    protected bool $deleteOrphans = false;

    public function setUploadDir(string $dir): static
    {
        $clean = trim($dir, '/');
        if (str_contains($clean, '..')) {
            throw new \InvalidArgumentException('Upload directory must not contain ".." segments.');
        }
        $this->uploadDir = $clean;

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

    public function setDeleteOrphans(bool $delete = true): static
    {
        $this->deleteOrphans = $delete;

        return $this;
    }

    public function getFormType(): string
    {
        if ($this->hasVichFile()) {
            return \Vich\UploaderBundle\Form\Type\VichFileType::class;
        }

        return FileUploadType::class;
    }

    public function getFormOptions(): array
    {
        if ($this->hasVichFile()) {
            return array_merge(parent::getFormOptions(), ['allow_delete' => true]);
        }

        return array_merge(parent::getFormOptions(), [
            'upload_dir' => $this->getEffectiveUploadDir(),
            'allowed_mime_types' => $this->allowedMimeTypes,
            'max_size' => $this->maxSize,
            'delete_orphans' => $this->deleteOrphans,
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '<span class="text-gray-400">—</span>';
        }

        $raw = (string) $value;
        $filename = htmlspecialchars($raw, ENT_QUOTES);
        $src = htmlspecialchars('/' . $this->getEffectiveUploadDir() . '/' . rawurlencode($raw), ENT_QUOTES);

        return sprintf(
            '<a href="%s" target="_blank" rel="noopener" class="text-primary-600 hover:underline text-sm truncate max-w-xs inline-block">%s</a>',
            $src,
            $filename,
        );
    }

    protected function getEffectiveUploadDir(): string
    {
        return $this->uploadDir ?? 'uploads';
    }

    private function hasVichFile(): bool
    {
        return class_exists(\Vich\UploaderBundle\Form\Type\VichFileType::class);
    }
}
