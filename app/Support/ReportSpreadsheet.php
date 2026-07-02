<?php

namespace App\Support;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Writes any report (from ReportService::build) to a styled .xlsx file
 * using openspout — the same engine the thesis import/export uses, so no
 * extra package is required.
 */
class ReportSpreadsheet
{
    /**
     * @param  array{title:string, columns:array<int,string>, rows:array<int,array<int,mixed>>, summary:array<string,mixed>, meta:array<int,string>, generated_at:string}  $report
     */
    public static function write(array $report): string
    {
        $path = tempnam(sys_get_temp_dir(), 'report_') . '.xlsx';

        $writer = new Writer();
        $writer->openToFile($path);

        $titleStyle = (new Style())->setFontBold()->setFontSize(15);
        $metaStyle = (new Style())->setFontSize(10)->setFontColor('6B7280');
        $summaryStyle = (new Style())->setFontBold()->setFontSize(11);
        $headerStyle = (new Style())
            ->setFontBold()
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor('1F4E78');

        // Title + context block.
        $writer->addRow(Row::fromValues([$report['title']], $titleStyle));
        $writer->addRow(Row::fromValues(['Generated: ' . ($report['generated_at'] ?? '')], $metaStyle));

        foreach ($report['meta'] ?? [] as $line) {
            $writer->addRow(Row::fromValues([$line], $metaStyle));
        }

        $writer->addRow(Row::fromValues([''])); // spacer

        // Summary stats.
        foreach ($report['summary'] ?? [] as $label => $value) {
            $writer->addRow(Row::fromValues(["{$label}: {$value}"], $summaryStyle));
        }

        if (! empty($report['summary'])) {
            $writer->addRow(Row::fromValues([''])); // spacer
        }

        // Column headers.
        $writer->addRow(Row::fromValues($report['columns'], $headerStyle));

        // Data rows (openspout rejects null cells — coerce to empty string).
        foreach ($report['rows'] as $row) {
            $writer->addRow(Row::fromValues(array_map(fn ($v) => $v ?? '', $row)));
        }

        if (empty($report['rows'])) {
            $writer->addRow(Row::fromValues(['No data for this report.']));
        }

        $writer->close();

        return $path;
    }

    /** A safe, dated filename for the download. */
    public static function filename(array $report): string
    {
        $slug = preg_replace('/[^A-Za-z0-9]+/', '-', strtolower($report['title'] ?? 'report'));
        $slug = trim($slug, '-');
        $date = str_replace([' ', ':'], ['_', ''], $report['generated_at'] ?? '');

        return "{$slug}_{$date}.xlsx";
    }
}
