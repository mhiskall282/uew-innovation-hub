<?php

declare(strict_types=1);

namespace App\Enums;

/** File formats a staff export can be downloaded in. */
enum ExportFormat: string
{
    case Csv = 'csv';
    case Xlsx = 'xlsx';
    case Pdf = 'pdf';

    public function label(): string
    {
        return match ($this) {
            self::Csv => 'CSV',
            self::Xlsx => 'Excel (.xlsx)',
            self::Pdf => 'PDF',
        };
    }

    /** One line for the export menu, so people pick the right file. */
    public function hint(): string
    {
        return match ($this) {
            self::Csv => 'Plain rows for any spreadsheet or database',
            self::Xlsx => 'Formatted workbook, one sheet per table',
            self::Pdf => 'Branded document to print or share',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Csv => 'clipboard',
            self::Xlsx => 'chart',
            self::Pdf => 'document',
        };
    }

    public function mimeType(): string
    {
        return match ($this) {
            self::Csv => 'text/csv; charset=UTF-8',
            self::Xlsx => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            self::Pdf => 'application/pdf',
        };
    }

    public function filename(string $basename): string
    {
        return "{$basename}.{$this->value}";
    }
}
