<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Action;

final class ImportAction extends AbstractAction
{
    private array $columns = [];
    private ?\Closure $handler = null;
    private int $chunkSize = 100;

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
    public function getLabel(): string { return 'action.import'; }
    public function getIcon(): string { return 'arrow-up-tray'; }
}
