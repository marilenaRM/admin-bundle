<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Service;

use Sensiolabs\LumineAdminBundle\DataProvider\DataProviderInterface;
use Sensiolabs\LumineAdminBundle\DataProvider\DataQueryInterface;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ExportService
{
    public function __construct(
        private readonly DataProviderInterface $dataProvider,
        private readonly PropertyAccessorInterface $accessor,
        private readonly TranslatorInterface $translator,
    ) {}

    /** @param iterable<\Sensiolabs\LumineAdminBundle\Field\FieldInterface> $fields */
    public function streamCsv(DataQueryInterface $query, iterable $fields, string $slug): StreamedResponse
    {
        $fields = is_array($fields) ? $fields : iterator_to_array($fields);
        $headers = array_map(fn ($f) => $this->translator->trans($f->getLabel()), $fields);

        $response = new StreamedResponse(function () use ($fields, $query, $headers): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);
            foreach ($this->dataProvider->findCollection($query) as $entity) {
                $row = [];
                foreach ($fields as $field) {
                    try {
                        $value = $this->accessor->getValue($entity, $field->getName());
                    } catch (\Throwable) {
                        $value = null;
                    }
                    $row[] = $this->sanitizeExportCellValue(html_entity_decode(strip_tags($field->renderValue($value)), ENT_QUOTES | ENT_HTML5));
                }
                fputcsv($handle, $row);
            }
            fclose($handle);
        });

        $filename = sprintf('%s-%s.csv', $slug, date('Y-m-d'));
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $filename));

        return $response;
    }

    /** @param iterable<\Sensiolabs\LumineAdminBundle\Field\FieldInterface> $fields */
    public function streamXlsx(DataQueryInterface $query, iterable $fields, string $slug): StreamedResponse
    {
        if (!class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            throw new \Symfony\Component\HttpKernel\Exception\HttpException(
                501,
                'phpoffice/phpspreadsheet is not installed. Run: composer require phpoffice/phpspreadsheet'
            );
        }

        $fields = is_array($fields) ? $fields : iterator_to_array($fields);
        $headers = array_map(fn ($f) => $this->translator->trans($f->getLabel()), $fields);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($headers as $col => $header) {
            $sheet->setCellValueExplicit([$col + 1, 1], $header, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        }

        $rowIndex = 2;
        foreach ($this->dataProvider->findCollection($query) as $entity) {
            $col = 1;
            foreach ($fields as $field) {
                try {
                    $value = $this->accessor->getValue($entity, $field->getName());
                } catch (\Throwable) {
                    $value = null;
                }
                $cellValue = $this->sanitizeExportCellValue(html_entity_decode(strip_tags($field->renderValue($value)), ENT_QUOTES | ENT_HTML5));
                $sheet->setCellValueExplicit([$col, $rowIndex], $cellValue, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                ++$col;
            }
            ++$rowIndex;
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $filename = sprintf('%s-%s.xlsx', $slug, date('Y-m-d'));

        $response = new StreamedResponse(static function () use ($writer): void {
            $writer->save('php://output');
        });
        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $filename));
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }

    private function sanitizeExportCellValue(string $value): string
    {
        if ($value === '') {
            return $value;
        }

        $value = str_replace(["\r\n", "\r", "\t"], [' ', ' ', ' '], $value);

        return in_array($value[0], ['=', '+', '-', '@'], true) ? '\'' . $value : $value;
    }
}
