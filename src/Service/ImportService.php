<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Service;

use Sensiolabs\LumineAdminBundle\Action\ImportAction;
use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatableInterface;

final class ImportService
{
    public function __construct(
        private readonly DataProviderInterface $dataProvider,
    ) {}

    /**
     * @return array{
     *     total: int,
     *     success: int,
     *     dry_run: bool,
     *     errors: list<array{line: int|null, message: string|TranslatableInterface}>
     * }
     */
    public function processCsvImport(ImportAction $importAction, string $filePath): array
    {
        $results = ['total' => 0, 'success' => 0, 'dry_run' => $importAction->isDryRun(), 'errors' => []];
        $columns = $importAction->getColumns();
        $handler = $importAction->getHandler();

        $separator = $importAction->getSeparator();
        $columnMapping = $importAction->getColumnMapping();
        $dryRun = $importAction->isDryRun();

        // A handler is always required. Columns are required only when no explicit column mapping is provided.
        if ($handler === null || ($columns === [] && $columnMapping === [])) {
            $results['errors'][] = [
                'line' => null,
                'message' => new TranslatableMessage('import.error.invalid_configuration', domain: 'LumineAdminBundle'),
            ];
            return $results;
        }

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            $results['errors'][] = [
                'line' => null,
                'message' => new TranslatableMessage('import.error.open_file', domain: 'LumineAdminBundle'),
            ];
            return $results;
        }

        $maxErrors = 100;
        $extraErrorCount = 0;
        $addError = function (string|TranslatableInterface $message, ?int $line = null) use (&$results, &$extraErrorCount, $maxErrors): void {
            if (count($results['errors']) < $maxErrors) {
                $results['errors'][] = ['line' => $line, 'message' => $message];
            } else {
                ++$extraErrorCount;
            }
        };

        try {
            // Read header row to support column mapping
            $headerRow = fgetcsv($handle, length: 65536, separator: $separator);
            $lineNumber = 1;
            $pendingInBatch = 0;
            $chunkSize = $importAction->getChunkSize();
            $aborted = false;

            // Build a resolver: given a CSV row, produce the mapped array for the handler
            $resolveRow = $this->buildRowResolver($columns, $columnMapping, $headerRow ?: []);

            while (!$aborted && ($row = fgetcsv($handle, length: 65536, separator: $separator)) !== false) {
                ++$lineNumber;
                ++$results['total'];

                $mapped = $resolveRow($row);

                try {
                    $error = $handler($mapped, $this->dataProvider);
                    if ($error !== null) {
                        if (!\is_string($error) && !$error instanceof TranslatableInterface) {
                            throw new \UnexpectedValueException(sprintf('Import handlers must return null, a string, or an instance of %s; %s returned.', TranslatableInterface::class, get_debug_type($error)));
                        }
                        $addError($error, $lineNumber);
                    } else {
                        ++$pendingInBatch;
                        if (!$dryRun && $pendingInBatch >= $chunkSize) {
                            try {
                                $this->dataProvider->flush();
                                $results['success'] += $pendingInBatch;
                            } catch (\Exception $e) {
                                $addError(new TranslatableMessage('import.error.batch_flush_failed', [
                                    '%line%' => $lineNumber,
                                    '%message%' => $e->getMessage(),
                                ], 'LumineAdminBundle'));
                                $aborted = true;
                            }
                            $pendingInBatch = 0;
                        }
                    }
                } catch (\Exception $e) {
                    $addError($e->getMessage(), $lineNumber);
                }
            }

            if (!$aborted && $pendingInBatch > 0) {
                if ($dryRun) {
                    // Dry-run: count rows that passed the handler without flushing
                    $results['success'] += $pendingInBatch;
                } else {
                    try {
                        $this->dataProvider->flush();
                        $results['success'] += $pendingInBatch;
                    } catch (\Exception $e) {
                        $addError(new TranslatableMessage('import.error.final_flush_failed', [
                            '%message%' => $e->getMessage(),
                        ], 'LumineAdminBundle'));
                    }
                }
            }
        } finally {
            fclose($handle);
        }

        if ($extraErrorCount > 0) {
            $results['errors'][] = [
                'line' => null,
                'message' => new TranslatableMessage('import.error.more_errors', [
                    '%count%' => $extraErrorCount,
                ], 'LumineAdminBundle'),
            ];
        }

        return $results;
    }

    /**
     * Build a callable that maps a raw CSV row (list of values) to an associative array
     * keyed by property name, based on the configured columns, column mapping, and actual CSV headers.
     *
     * Priority:
     *  1. Explicit column mapping (header → property): applied on top of CSV headers.
     *  2. Explicit columns list (legacy positional): used as-is when no mapping is provided.
     *  3. Auto: CSV headers used directly as property keys.
     *
     * @param list<string>          $columns       Positional column list (legacy).
     * @param array<string, string> $columnMapping CSV header → property name map.
     * @param list<string>          $headerRow     Actual CSV header row values.
     * @return \Closure(list<string>): array<string, string>
     */
    private function buildRowResolver(array $columns, array $columnMapping, array $headerRow): \Closure
    {
        if ($columnMapping !== []) {
            // Map CSV header positions to target property names via the explicit mapping.
            // Headers not present in the mapping are ignored.
            $indexToProperty = [];
            foreach ($headerRow as $index => $header) {
                if (isset($columnMapping[$header])) {
                    $indexToProperty[$index] = $columnMapping[$header];
                }
            }

            return static function (array $row) use ($indexToProperty): array {
                $mapped = [];
                foreach ($indexToProperty as $index => $property) {
                    $mapped[$property] = $row[$index] ?? '';
                }
                return $mapped;
            };
        }

        if ($columns !== []) {
            // Legacy positional mapping: first N values are associated with the given column names.
            $columnCount = count($columns);
            return static function (array $row) use ($columns, $columnCount): array {
                return array_combine($columns, array_slice(array_pad($row, $columnCount, ''), 0, $columnCount));
            };
        }

        // Auto: use CSV headers as property keys directly.
        $headerCount = count($headerRow);
        return static function (array $row) use ($headerRow, $headerCount): array {
            return array_combine($headerRow, array_slice(array_pad($row, $headerCount, ''), 0, $headerCount));
        };
    }
}
