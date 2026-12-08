<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ArrayExport implements FromArray, WithHeadings
{
    public function __construct(
        private readonly array $headings,
        private readonly array $rows
    ) {}

    public function array(): array
    {
        return array_map(
            fn (array $row) => array_map([$this, 'sanitizeCell'], $row),
            $this->rows
        );
    }

    public function headings(): array
    {
        return $this->headings;
    }

    /**
     * Neutralize spreadsheet formula injection in exported CSV cells.
     */
    private function sanitizeCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '' || is_numeric($value)) {
            return $value;
        }

        if (preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
