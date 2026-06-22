<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Field;

use Sensiolabs\LumineAdminBundle\Form\Type\MediaUploadType;

class MediaField extends AbstractField
{
    private ?string $uploadDir = null;
    private ?array $allowedMimeTypes = null;
    private ?string $maxSize = null;
    private int $maxFiles = 10;
    private bool $deleteOrphans = false;

    public function withUploadDir(string $dir): static
    {
        $clean = trim($dir, '/');
        if (str_contains($clean, '..')) {
            throw new \InvalidArgumentException('Upload directory must not contain ".." segments.');
        }
        $this->uploadDir = $clean;

        return $this;
    }

    public function withAllowedMimeTypes(array $mimes): static
    {
        $this->allowedMimeTypes = $mimes;

        return $this;
    }

    public function withMaxSize(string $maxSize): static
    {
        $this->maxSize = $maxSize;

        return $this;
    }

    public function withMaxFiles(int $max): static
    {
        $this->maxFiles = $max;

        return $this;
    }

    public function withDeleteOrphans(bool $delete = true): static
    {
        $this->deleteOrphans = $delete;

        return $this;
    }

    public function getFormType(): string
    {
        return MediaUploadType::class;
    }

    public function getFormOptions(): array
    {
        return array_merge(parent::getFormOptions(), [
            'upload_dir' => $this->getEffectiveUploadDir(),
            'allowed_mime_types' => $this->allowedMimeTypes,
            'max_size' => $this->maxSize,
            'max_files' => $this->maxFiles,
            'delete_orphans' => $this->deleteOrphans,
        ]);
    }

    public function renderValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '<span class="text-gray-400">—</span>';
        }

        $files = is_array($value) ? $value : (json_decode((string) $value, true) ?? []);

        if ($files === []) {
            return '<span class="text-gray-400">—</span>';
        }

        $uploadDir = $this->getEffectiveUploadDir();
        $items = [];

        foreach ($files as $filename) {
            $escaped = htmlspecialchars((string) $filename, ENT_QUOTES);
            $src = htmlspecialchars('/' . $uploadDir . '/' . $filename, ENT_QUOTES);
            $mime = $this->guessMimeCategory((string) $filename);

            if ($mime === 'image') {
                $items[] = sprintf(
                    '<img src="%s" alt="%s" width="48" height="48" class="object-cover rounded inline-block" loading="lazy">',
                    $src,
                    $escaped,
                );
            } else {
                $items[] = sprintf(
                    '<a href="%s" target="_blank" rel="noopener" class="text-primary-600 hover:underline text-sm truncate max-w-xs inline-block">%s</a>',
                    $src,
                    $escaped,
                );
            }
        }

        return implode(' ', $items);
    }

    protected function getEffectiveUploadDir(): string
    {
        return $this->uploadDir ?? 'uploads/media';
    }

    private function guessMimeCategory(string $filename): string
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg'], true) ? 'image' : 'file';
    }
}
