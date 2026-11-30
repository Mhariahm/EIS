<?php

namespace App\Support;

use Closure;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Csv
{
    /**
     * Empêche un tableur d'exécuter un texte saisi par un visiteur comme une formule.
     */
    public static function safe(mixed $value): string
    {
        $value = (string) $value;

        // Espaces et caractères invisibles ignorés ; variantes pleine largeur incluses.
        return preg_match('/\A[\s\p{C}\p{Z}]*[=+\-@＝＋－＠]/u', $value) === 1 || preg_match('/\A[\t\r\n]/', $value) === 1 || preg_match('//u', $value) !== 1
            ? "'".$value
            : $value;
    }

    /**
     * @param  array<int, string>  $headings
     * @param  Closure(): iterable<int, array<int, mixed>>  $rows
     */
    public static function download(string $name, array $headings, Closure $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows): void {
            $output = fopen('php://output', 'w');
            // Aide Excel à reconnaître les accents.
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $headings, ';', '"', '');

            foreach ($rows() as $row) {
                fputcsv($output, array_map(self::safe(...), $row), ';', '"', '');
            }

            fclose($output);
        }, $name.'-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
