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
    private string $separator = ',';
    private array $columnMapping = [];
    private bool $dryRun = false;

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

    public function withSeparator(string $separator): static
    {
        $this->separator = $separator;
        return $this;
    }

    /**
     * @param array<string, string> $mapping Map of CSV header → entity property name.
     *                                       When provided, headers not in the map are ignored.
     *                                       When omitted, headers are passed as-is (auto mapping).
     */
    public function withColumnMapping(array $mapping): static
    {
        $this->columnMapping = $mapping;
        return $this;
    }

    public function withDryRun(bool $dryRun = true): static
    {
        $this->dryRun = $dryRun;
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

    public function getSeparator(): string
    {
        return $this->separator;
    }

    /**
     * @return array<string, string>
     */
    public function getColumnMapping(): array
    {
        return $this->columnMapping;
    }

    public function isDryRun(): bool
    {
        return $this->dryRun;
    }

    public function getName(): string { return 'import'; }
    public function getLabel(): string { return $this->labelOverride ?? 'action.import'; }
    public function getIcon(): string { return $this->iconOverride ?? 'arrow-up-tray'; }
}
