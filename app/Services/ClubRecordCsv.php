<?php

namespace App\Services;

use App\Models\SwimRecord;

/**
 * Lecture d'une liste de records du club (CSV ou copier-coller d'un tableur).
 *
 * Colonnes, dans cet ordre : sexe ; bassin ; épreuve ; catégorie ; temps ; saison ; nageur
 *   F;25;50 NL;11;32"06;2011-2012;DUPONT A.
 * Séparateur : point-virgule, tabulation ou virgule. Ligne d'en-tête facultative.
 * Écritures acceptées : « Dames/Messieurs », « 50 BR », « 100 PAP », « 21 ans et + », « 1'05"43 », « 1:05.43 »…
 */
class ClubRecordCsv
{
    private const STROKES = [
        'NL' => 'NL', 'NAGE LIBRE' => 'NL', 'LIBRE' => 'NL', 'CRAWL' => 'NL',
        'DOS' => 'Dos',
        'BR' => 'Brasse', 'BRASSE' => 'Brasse',
        'PAP' => 'Pap', 'PAPILLON' => 'Pap',
        '4N' => '4N', '4 N' => '4N', '4 NAGES' => '4N', '4NAGES' => '4N',
    ];

    /**
     * @return array{records: array<int, array>, errors: array<int, string>}
     */
    public function parse(string $text): array
    {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        $records = [];
        $errors = [];
        $seen = [];

        foreach (preg_split('/\R/', $text) as $i => $line) {
            $n = $i + 1;
            if (trim($line) === '') {
                continue;
            }
            $sep = str_contains($line, ';') ? ';' : (str_contains($line, "\t") ? "\t" : ',');
            // Pas de str_getcsv : les temps contiennent des guillemets (1'05"43).
            $cols = array_map([$this, 'cell'], explode($sep, str_replace("\u{00A0}", ' ', $line)));

            // En-tête
            if ($n === 1 && preg_match('/^(sexe|sex|genre)$/i', $cols[0] ?? '')) {
                continue;
            }
            if (count($cols) < 7) {
                $errors[] = "Ligne {$n} : 7 colonnes attendues (sexe ; bassin ; épreuve ; catégorie ; temps ; saison ; nageur).";
                continue;
            }
            [$sexRaw, $poolRaw, $eventRaw, $catRaw, $timeRaw, $seasonRaw] = array_slice($cols, 0, 6);
            $swimmer = trim(implode(' ', array_slice($cols, 6)));

            $sex = $this->sex($sexRaw);
            $pool = (int) preg_replace('/\D/', '', $poolRaw);
            $event = $this->event($eventRaw);
            $category = $this->category($catRaw);
            $time = SwimRecord::parseTime(trim($timeRaw, " \t'"));
            $season = $this->season($seasonRaw);

            $problems = [];
            if (! $sex) {
                $problems[] = "sexe « {$sexRaw} »";
            }
            if (! isset(SwimRecord::POOLS[$pool])) {
                $problems[] = "bassin « {$poolRaw} »";
            }
            if (! $event) {
                $problems[] = "épreuve « {$eventRaw} »";
            }
            if ($category === null) {
                $problems[] = "catégorie « {$catRaw} »";
            }
            if ($time === null) {
                $problems[] = "temps « {$timeRaw} »";
            }
            if ($seasonRaw !== '' && ! $season) {
                $problems[] = "saison « {$seasonRaw} »";
            }
            if ($swimmer === '') {
                $problems[] = 'nageur manquant';
            }
            if ($event === '100 4N' && $pool === 50) {
                $problems[] = '100 4 nages en bassin de 50 m';
            }
            if ($problems) {
                $errors[] = "Ligne {$n} : " . implode(', ', $problems) . '.';
                continue;
            }

            $key = "{$sex}|{$pool}|{$event}|{$category}";
            if (isset($seen[$key])) {
                $errors[] = "Ligne {$n} : doublon de la ligne {$seen[$key]} ({$event}, {$pool} m, " . SwimRecord::CATEGORIES[$category] . ') — ligne ignorée.';
                continue;
            }
            $seen[$key] = $n;

            $records[] = [
                'sex' => $sex, 'pool' => $pool, 'event' => $event, 'category' => $category,
                'time_cs' => $time, 'season' => $season, 'swimmers' => $swimmer, 'line' => $n,
            ];
        }

        usort($records, fn ($a, $b) => [$a['sex'], $a['pool'], SwimRecord::eventOrder($a['event']), (int) $a['category']]
            <=> [$b['sex'], $b['pool'], SwimRecord::eventOrder($b['event']), (int) $b['category']]);

        return ['records' => $records, 'errors' => $errors];
    }

    /** Cellule nettoyée ; une cellule exportée entre guillemets par un tableur (« "1'05""43" ») est dépliée. */
    private function cell(string $c): string
    {
        $c = trim($c);
        if (strlen($c) >= 2 && $c[0] === '"' && str_ends_with($c, '"') && (substr_count($c, '"') !== 3)) {
            $c = str_replace('""', '"', substr($c, 1, -1));
        }

        return trim($c);
    }

    private function sex(string $v): ?string
    {
        $v = mb_strtoupper(trim($v));

        return match (true) {
            in_array($v, ['F', 'D', 'DAMES', 'DAME', 'FILLES', 'FEMMES'], true) => 'F',
            in_array($v, ['M', 'H', 'G', 'MESSIEURS', 'HOMMES', 'GARÇONS', 'GARCONS'], true) => 'M',
            default => null,
        };
    }

    private function event(string $v): ?string
    {
        $v = mb_strtoupper(preg_replace('/\s+/', ' ', trim($v)));
        if (! preg_match('/^(\d{2,4})\s*M?\s*(.+)$/u', $v, $m)) {
            return null;
        }
        $stroke = self::STROKES[trim($m[2])] ?? null;
        $event = $stroke ? $m[1] . ' ' . $stroke : null;

        return $event && in_array($event, SwimRecord::EVENTS, true) ? $event : null;
    }

    private function category(string $v): ?string
    {
        $v = mb_strtolower(trim($v));
        if (in_array($v, ['', 'all', 'toutes', 'toutes catégories', 'absolu'], true)) {
            return $v === '' ? null : 'all';
        }
        if (! preg_match('/^(\d{1,2})/', $v, $m)) {
            return null;
        }
        $age = (int) $m[1];
        if ($age > 21) {
            $age = 21;
        }

        return array_key_exists((string) $age, SwimRecord::CATEGORIES) ? (string) $age : null;
    }

    private function season(string $v): ?string
    {
        if (! preg_match('/^(\d{4})\s*[-\/–]\s*(\d{4})$/u', trim($v), $m) || (int) $m[2] !== (int) $m[1] + 1) {
            return null;
        }

        return "{$m[1]}-{$m[2]}";
    }
}
