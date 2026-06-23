<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use Sensiolabs\LumineAdminBundle\Action\ImportAction;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatableInterface;

final class ImportService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    /**
     * @return array{
     *     total: int,
     *     success: int,
     *     errors: list<array{line: int|null, message: string|TranslatableInterface}>
     * }
     */
    public function processCsvImport(ImportAction $importAction, string $filePath): array
    {
        $results = ['total' => 0, 'success' => 0, 'errors' => []];
        $columns = $importAction->getColumns();
        $handler = $importAction->getHandler();

        if ($handler === null || $columns === []) {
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
            fgetcsv($handle, length: 65536); // skip header row
            $lineNumber = 1;
            $pendingInBatch = 0;
            $chunkSize = $importAction->getChunkSize();
            $columnCount = count($columns);
            $aborted = false;

            while (!$aborted && ($row = fgetcsv($handle, length: 65536)) !== false) {
                ++$lineNumber;
                ++$results['total'];

                $mapped = array_combine($columns, array_slice(array_pad($row, $columnCount, ''), 0, $columnCount));

                try {
                    $error = $handler($mapped, $this->em);
                    if ($error !== null) {
                        if (!\is_string($error) && !$error instanceof TranslatableInterface) {
                            throw new \UnexpectedValueException(sprintf('Import handlers must return null, a string, or an instance of %s; %s returned.', TranslatableInterface::class, get_debug_type($error)));
                        }
                        $addError($error, $lineNumber);
                    } else {
                        ++$pendingInBatch;
                        if ($pendingInBatch >= $chunkSize) {
                            try {
                                $this->em->flush();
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
                try {
                    $this->em->flush();
                    $results['success'] += $pendingInBatch;
                } catch (\Exception $e) {
                    $addError(new TranslatableMessage('import.error.final_flush_failed', [
                        '%message%' => $e->getMessage(),
                    ], 'LumineAdminBundle'));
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
}
