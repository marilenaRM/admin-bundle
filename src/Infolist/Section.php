<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Infolist;

final class Section implements InfolistItemInterface
{
    private ?string $description = null;
    private int $columns = 1;

    /** @var list<EntryInterface> */
    private array $entries = [];

    private function __construct(private readonly string $heading)
    {
        if ('' === trim($heading)) {
            throw new \InvalidArgumentException('An infolist section heading must not be empty.');
        }
    }

    /** @param list<EntryInterface> $entries */
    public static function make(string $heading, array $entries = []): self
    {
        return (new self($heading))->entries($entries);
    }

    public function description(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function columns(int $columns): self
    {
        if ($columns < 1 || $columns > 4) {
            throw new \InvalidArgumentException('An infolist section must have between 1 and 4 columns.');
        }

        $this->columns = $columns;

        return $this;
    }

    /** @param list<EntryInterface> $entries */
    public function entries(array $entries): self
    {
        $this->entries = array_values($entries);

        return $this;
    }

    public function getHeading(): string
    {
        return $this->heading;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getColumns(): int
    {
        return $this->columns;
    }

    /** @return list<EntryInterface> */
    public function getEntries(): array
    {
        return $this->entries;
    }
}
