<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV compatible Excel : séparateur « ; », UTF-8 avec BOM, fins de ligne Windows.
 * Lecture tolérante : BOM, séparateur « ; », « , » ou tabulation, fichier enregistré en Windows-1252 par Excel.
 */
class CsvFile
{
    /** @param  array<string>  $header  @param  iterable<array>  $rows */
    public static function download(string $filename, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header, ';', '"', '', "\r\n");
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($v) => is_bool($v) ? ($v ? 'oui' : 'non') : (string) ($v ?? ''), $row), ';', '"', '', "\r\n");
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Lit un CSV : renvoie les lignes sous forme de tableaux associatifs (clés = en-têtes normalisés),
     * avec le numéro de ligne du fichier dans la clé « _ligne ».
     */
    public static function read(string $path): array
    {
        $content = (string) file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }
        $first = strtok($content, "\n") ?: '';
        $delimiter = collect([';' => substr_count($first, ';'), ',' => substr_count($first, ','), "\t" => substr_count($first, "\t")])->sortDesc()->keys()->first();

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);
        $header = null;
        $rows = [];
        $line = 0;
        while (($data = fgetcsv($stream, 0, $delimiter, '"', '')) !== false) {
            $line++;
            if ($header === null) {
                $header = array_map([self::class, 'key'], $data);
                continue;
            }
            if (count(array_filter($data, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $row = ['_ligne' => $line];
            foreach ($header as $i => $k) {
                if ($k !== '') {
                    $row[$k] = trim(str_replace("\r\n", "\n", (string) ($data[$i] ?? '')));
                }
            }
            $rows[] = $row;
        }
        fclose($stream);

        return ['header' => $header ?? [], 'rows' => $rows];
    }

    /** « Point d'attention » → point_d_attention ; « Spécial nageurs » → special_nageurs */
    public static function key(?string $label): string
    {
        $s = \Illuminate\Support\Str::ascii(mb_strtolower(trim((string) $label)));

        return trim(preg_replace('/[^a-z0-9]+/', '_', $s), '_');
    }

    /** oui / non, 1 / 0, vrai / faux, yes / no, x → booléen ; null si la valeur n'est pas comprise. */
    public static function bool(?string $value, bool $default): ?bool
    {
        $v = self::key($value);
        if ($v === '') {
            return $default;
        }

        return match ($v) {
            'oui', '1', 'vrai', 'yes', 'true', 'x', 'o' => true,
            'non', '0', 'faux', 'no', 'false', 'n' => false,
            default => null,
        };
    }

    /** Valeurs séparées par « | » (ou retour à la ligne). */
    public static function list(?string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[|\n]/', (string) $value)), fn ($v) => $v !== ''));
    }
}
