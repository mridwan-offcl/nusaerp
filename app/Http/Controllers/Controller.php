<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /** Unduh CSV (UTF-8 BOM, pemisah titik koma agar langsung terbaca Excel Indonesia). */
    protected function csvExport(string $name, array $headers, iterable $rows)
    {
        activity('other', "Mengekspor data {$name} (CSV)");

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ';');
            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }
            fclose($out);
        }, $name.'-'.date('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function perPage(): int
    {
        return (int) setting('per_page', 15);
    }
}
