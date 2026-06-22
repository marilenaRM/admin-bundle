<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

final class ImportAction extends AbstractAction implements LabelableActionInterface
{
    private array $columns = [];
    private ?\Closure $handler = null;
    private int $chunkSize = 100;
    private ?string $labelOverride = null;
    private ?string $iconOverride = null;

    public function withColumns(array $columns): static
    {
        $this->columns = $columns;
        return $this;
    }

    public function withHandler(callable $handler): static
    {
        $this->handler = $handler(...);
        return $this;
    }

    public function withChunkSize(int $size): static
    {
        $this->chunkSize = $size;
        return $this;
    }

    public function withLabel(string $label): static
    {
        $this->labelOverride = $label;
        return $this;
    }

    public function withIcon(string $icon): static
    {
        $this->iconOverride = $icon;
        return $this;
    }

    public function getColumns(): array
    {
        return $this->columns;
    }

    public function getHandler(): ?\Closure
    {
        return $this->handler;
    }

    public function getChunkSize(): int
    {
        return $this->chunkSize;
    }

    public function getName(): string { return 'import'; }
    public function getLabel(): string { return $this->labelOverride ?? 'action.import'; }
    public function getIcon(): string { return $this->iconOverride ?? 'arrow-up-tray'; }
}
