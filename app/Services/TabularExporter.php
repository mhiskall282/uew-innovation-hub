<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ExportFormat;
use App\Support\Export\DataTable;
use InvalidArgumentException;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Writes DataTables as a CSV or Excel download.
 *
 * CSV: one table is plain rows; several tables are stacked, each under its
 * title with a blank line between. Excel: one sheet per table with a bold
 * heading row. User-entered text can never become a spreadsheet formula.
 */
final class TabularExporter
{
    private const SHEET_NAME_LIMIT = 31;

    /** @param list<DataTable> $tables */
    public function download(string $basename, array $tables, ExportFormat $format): Response
    {
        return match ($format) {
            ExportFormat::Csv => $this->csv($basename, $tables),
            ExportFormat::Xlsx => $this->xlsx($basename, $tables),
            ExportFormat::Pdf => throw new InvalidArgumentException('PDF exports are rendered from a view, not by TabularExporter.'),
        };
    }

    /** @param list<DataTable> $tables */
    private function csv(string $basename, array $tables): StreamedResponse
    {
        return response()->streamDownload(function () use ($tables) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel detects the encoding
            $stacked = count($tables) > 1;
            foreach ($tables as $i => $table) {
                if ($stacked) {
                    if ($i > 0) {
                        fputcsv($out, []);
                    }
                    fputcsv($out, [$this->csvCell($table->title)]);
                }
                fputcsv($out, array_map($this->csvCell(...), $table->headings));
                foreach ($table->rows as $row) {
                    fputcsv($out, array_map($this->csvCell(...), $row));
                }
                if (($totals = $table->totals()) !== null) {
                    fputcsv($out, array_map($this->csvCell(...), $totals));
                }
            }
            fclose($out);
        }, ExportFormat::Csv->filename($basename), [
            'Content-Type' => ExportFormat::Csv->mimeType(),
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * Built in a temporary file (the XLSX format is a zip archive), sent, then deleted.
     *
     * @param  list<DataTable>  $tables
     */
    private function xlsx(string $basename, array $tables): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'uew-xlsx-');
        $writer = new Writer;
        $writer->openToFile($path);

        $bold = (new Style)->setFontBold();
        $heading = (new Style)->setFontBold()->setFontColor('FFFFFF')->setBackgroundColor('102A72');
        $names = [];

        foreach ($tables as $i => $table) {
            if ($i > 0) {
                $writer->addNewSheetAndMakeItCurrent();
            }
            $writer->getCurrentSheet()->setName($this->sheetName($table->title, $names));
            $writer->addRow(new Row(array_map(fn ($h) => new StringCell((string) $h, null), $table->headings), $heading));
            foreach ($table->rows as $row) {
                $writer->addRow(new Row(array_map($this->xlsxCell(...), $row), null));
            }
            if (($totals = $table->totals()) !== null) {
                $writer->addRow(new Row(array_map($this->xlsxCell(...), $totals), $bold));
            }
        }
        $writer->close();

        return response()->download($path, ExportFormat::Xlsx->filename($basename), [
            'Content-Type' => ExportFormat::Xlsx->mimeType(),
            'Cache-Control' => 'no-store',
        ])->deleteFileAfterSend();
    }

    /** Numbers stay numbers; text is always a text cell, never a formula. */
    private function xlsxCell(string|int|float|null $value): Cell
    {
        return is_int($value) || is_float($value)
            ? Cell::fromValue($value)
            : new StringCell((string) $value, null);
    }

    /** Prevents spreadsheet formula injection from user-entered text. */
    private function csvCell(string|int|float|null $value): string|int|float
    {
        if (! is_string($value)) {
            return $value ?? '';
        }

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'{$value}" : $value;
    }

    /**
     * Excel sheet names: at most 31 characters, none of : \ / ? * [ ], unique.
     *
     * @param  array<string, true>  $used
     */
    private function sheetName(string $title, array &$used): string
    {
        $base = mb_substr(trim((string) preg_replace('/[:\\\\\/?*\[\]]+/', ' ', $title)) ?: 'Sheet', 0, self::SHEET_NAME_LIMIT);
        $name = $base;
        for ($n = 2; isset($used[mb_strtolower($name)]); $n++) {
            $name = mb_substr($base, 0, self::SHEET_NAME_LIMIT - strlen(" ({$n})"))." ({$n})";
        }
        $used[mb_strtolower($name)] = true;

        return $name;
    }
}
