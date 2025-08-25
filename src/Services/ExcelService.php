<?php

declare(strict_types=1);

namespace App\Services;

use PhpOffice\PhpSpreadsheet\IOFactory;

final class ExcelService
{
    /**
     * Read the Excel file and return columns and rows.
     * Returns: [ 'columns' => string[], 'rows' => array<int, array<string, mixed>> ]
     */
    public function read(string $filePath): ?array
    {
        try {
            $spreadsheet = IOFactory::load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = [];
            $columns = [];

            foreach ($sheet->getRowIterator() as $rowIndex => $row) {
                $cellIterator = $row->getCellIterator();
                $cellIterator->setIterateOnlyExistingCells(false);
                $rowValues = [];
                foreach ($cellIterator as $cell) {
                    $rowValues[] = $cell->getValue();
                }
                if ($rowIndex === 1) {
                    // Header row
                    foreach ($rowValues as $value) {
                        $columns[] = is_null($value) ? '' : (string)$value;
                    }
                } else {
                    $assoc = [];
                    foreach ($columns as $idx => $colName) {
                        if ($colName === '') {
                            continue;
                        }
                        $assoc[$colName] = $rowValues[$idx] ?? null;
                    }
                    $rows[] = $assoc;
                }
            }
            return [
                'columns' => $columns,
                'rows' => $rows,
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Build combined text for a column starting from 1-based row index (default: 4)
     */
    public function prepareText(array $rows, array $columns, string $columnName, int $startRow = 4): ?string
    {
        if (!in_array($columnName, $columns, true)) {
            return null;
        }
        $colName = $columnName;
        $entries = [];
        foreach ($rows as $i => $row) {
            $rowNumber = $i + 2; // because rows[] starts after header, which is row 1
            if ($rowNumber < $startRow) {
                continue;
            }
            if (!array_key_exists($colName, $row)) {
                continue;
            }
            $value = $row[$colName];
            if ($value === null) {
                continue;
            }
            $str = trim((string)$value);
            if ($str !== '') {
                $entries[] = $str;
            }
        }
        if (count($entries) === 0) {
            return null;
        }
        $combined = implode('. ', $entries);
        $combined = str_replace('. ', '... ', $combined);
        return $combined;
    }
}
