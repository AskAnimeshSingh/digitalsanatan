<?php

namespace App\Services;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/** Streams rows to CSV / Excel / PDF without loading the whole result set in memory. */
class Exporter
{
    public const PDF_ROW_LIMIT = 2000;

    public function download(string $name, string $format, array $headings, iterable $rows)
    {
        $format = in_array($format, ['csv', 'xlsx', 'pdf'], true) ? $format : 'csv';
        $filename = $name.'-'.now()->format('Ymd-His').'.'.$format;
        $path = tempnam(sys_get_temp_dir(), 'exp');

        if ($format === 'pdf') {
            $this->pdf($path, $name, $headings, $rows);
        } else {
            $writer = $format === 'xlsx' ? new XlsxWriter : new CsvWriter;
            $writer->openToFile($path);
            $writer->addRow(Row::fromValues($headings));
            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues(array_map($this->safe(...), array_values($row))));
            }
            $writer->close();
        }

        return response()->download($path, $filename)->deleteFileAfterSend();
    }

    /** Blocks spreadsheet formula injection from user supplied text. */
    private function safe(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) && ! is_numeric($value) ? "'".$value : $value;
    }

    private function pdf(string $path, string $name, array $headings, iterable $rows): void
    {
        $mpdf = app(ReceiptService::class)->mpdf('A4-L');
        $th = implode('', array_map(fn ($h) => '<th>'.e($h).'</th>', $headings));
        $body = '';
        $count = 0;
        foreach ($rows as $row) {
            if (++$count > self::PDF_ROW_LIMIT) {
                break;
            }
            $body .= '<tr>'.implode('', array_map(fn ($v) => '<td>'.e((string) $v).'</td>', $row)).'</tr>';
        }
        $note = $count > self::PDF_ROW_LIMIT ? '<p>Only the first '.self::PDF_ROW_LIMIT.' rows are included. Use CSV or Excel for the full data.</p>' : '';
        $mpdf->WriteHTML('<style>body{font-size:9pt}table{width:100%;border-collapse:collapse}th,td{border:1px solid #ccc;padding:3px 5px;text-align:left}th{background:#f7f0e5}</style>'
            .'<h3>'.e(site_name().' - '.ucwords(str_replace('-', ' ', $name))).'</h3>'.$note.'<table><thead><tr>'.$th.'</tr></thead><tbody>'.$body.'</tbody></table>');
        file_put_contents($path, $mpdf->Output('', 'S'));
    }
}
