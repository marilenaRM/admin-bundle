<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Infolist;

use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * Renders an Infolist into a nested data structure suitable for Twig templates.
 *
 * This service extracts the rendering responsibilities that previously lived in
 * AdminController, eliminating the elseif-instanceof chain via the Visitor pattern:
 * each EntryInterface implementation provides its own buildRenderedData() method.
 */
final class InfolistRenderer
{
    public function __construct(private readonly PropertyAccessorInterface $accessor)
    {
    }

    /**
     * @return list<array{type: 'section'|'entry', section?: Section, entries?: list<array<string, mixed>>, entry?: array<string, mixed>}>
     */
    public function buildSections(Infolist $infolist, object $record): array
    {
        $sections = [];
        foreach ($infolist as $item) {
            if ($item instanceof Section) {
                $sections[] = [
                    'type' => 'section',
                    'section' => $item,
                    'entries' => array_map(
                        fn (EntryInterface $entry): array => $this->buildEntry($entry, $record),
                        $item->getEntries(),
                    ),
                ];
            } elseif ($item instanceof EntryInterface) {
                $sections[] = ['type' => 'entry', 'entry' => $this->buildEntry($item, $record)];
            }
        }

        return $sections;
    }

    /** @return array<string, mixed> */
    public function buildEntry(EntryInterface $entry, object $record): array
    {
        $data = $entry->buildRenderedData($record, $this->accessor);

        // Post-process recursive entries that need row building.
        if (isset($data['_raw_items'], $data['_schema'])) {
            $data['rows'] = $this->buildRows($data['_raw_items'], $data['_schema']);
            unset($data['_raw_items'], $data['_schema']);
        } elseif (isset($data['_raw_rows'], $data['_columns'])) {
            $data['rows'] = $this->buildRows($data['_raw_rows'], $data['_columns']);
            unset($data['_raw_rows'], $data['_columns']);
        }

        return $data;
    }

    /**
     * @param list<mixed> $rows
     * @param list<EntryInterface> $entries
     * @return list<list<array<string, mixed>>>
     */
    public function buildRows(array $rows, array $entries): array
    {
        return array_map(function (mixed $row) use ($entries): array {
            $record = match (true) {
                \is_object($row) => $row,
                \is_array($row) => (object) $row,
                default => (object) ['value' => $row],
            };

            return array_map(
                fn (EntryInterface $entry): array => $this->buildEntry($entry, $record),
                $entries,
            );
        }, $rows);
    }

    public static function normalizeState(mixed $state): mixed
    {
        return match (true) {
            $state instanceof \BackedEnum => $state->value,
            $state instanceof \UnitEnum => $state->name,
            $state instanceof \DateTimeInterface => $state->format('Y-m-d H:i'),
            $state instanceof \Stringable => (string) $state,
            \is_bool($state) => $state ? 'true' : 'false',
            default => $state,
        };
    }
}
