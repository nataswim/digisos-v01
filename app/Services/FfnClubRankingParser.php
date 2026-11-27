<?php

namespace App\Services;

use App\Models\SwimRecord;

/**
 * Lit le copier-coller de la page extraNat « Ranking d'un club » (nat_rankings.php).
 *
 * Titre d'épreuve : « 50 Nage Libre Messieurs - Saison : 2013 - Bassin : 25m »
 * Ligne :           « 1.  NOM Prénom (1997/16 ans)  FRA  00:26.47  VILLE (FRA)  12/05/2013  1028 pts »
 *
 * Les menus et le pied de page sont ignorés. Les points FFN ne sont pas lus (choix du club).
 * Résultat : ['rows' => [...], 'scopes' => ['2013|M|25' => [...]], 'unread' => [lignes non lues]].
 */
class FfnClubRankingParser
{
    private const STROKES = [
        'nage libre' => 'NL', 'nl' => 'NL', 'dos' => 'Dos', 'brasse' => 'Brasse',
        'papillon' => 'Pap', 'pap' => 'Pap', '4 nages' => '4N', '4n' => '4N',
    ];

    public function parse(string $text): array
    {
        $rows = [];
        $scopes = [];
        $unread = [];
        $current = null;

        foreach (preg_split('/\R/u', $text) as $raw) {
            $line = trim(preg_replace('/[\t\x{00A0}\x{202F}]+/u', ' ', $raw));
            if ($line === '') {
                continue;
            }

            // Titre d'épreuve
            if (preg_match('/^(\d{2,4})\s+(nage libre|dos|brasse|papillon|4 nages)\s+(dames|messieurs)\s*-\s*saison\s*:\s*(\d{4})\s*-\s*bassin\s*:\s*(25|50)\s*m/iu', $line, $m)) {
                $event = $m[1] . ' ' . self::STROKES[mb_strtolower($m[2])];
                if (! in_array($event, SwimRecord::EVENTS, true)) {
                    $unread[] = $line;
                    $current = null;

                    continue;
                }
                $current = [
                    'season' => (int) $m[4],
                    'sex' => mb_strtolower($m[3]) === 'dames' ? 'F' : 'M',
                    'pool' => (int) $m[5],
                    'event' => $event,
                ];
                $scopes[$current['season'] . '|' . $current['sex'] . '|' . $current['pool']] = [
                    'season' => $current['season'], 'sex' => $current['sex'], 'pool' => $current['pool'],
                ];

                continue;
            }

            // Ligne de classement (seulement sous un titre d'épreuve)
            if (! preg_match('/^\d+\.\s/u', $line)) {
                continue;
            }
            if (! $current) {
                $unread[] = $line;

                continue;
            }

            $row = $this->parseLine($line);
            if ($row === null) {
                $unread[] = $line;

                continue;
            }
            $rows[] = $current + $row;
        }

        return ['rows' => $rows, 'scopes' => array_values($scopes), 'unread' => $unread];
    }

    private function parseLine(string $line): ?array
    {
        $pattern = '/^(\d+)\.\s+(.+?)\s*\((\d{4})\s*\/\s*\d+\s*ans?\)\s*(?:[A-Z]{3}\s+)?'
            . '((?:\d{1,2}:)?\d{1,2}[.:]\d{2}(?:\.\d{1,2})?)'
            . '(?:\s+(.+?)\s*\([A-Z]{3}\))?'
            . '(?:\s+(\d{2})\/(\d{2})\/(\d{4}))?/u';

        if (! preg_match($pattern, $line, $m)) {
            return null;
        }

        $time = SwimRecord::parseTime($this->normalizeTime($m[4]));
        [$last, $first] = $this->splitName(trim($m[2]));
        if ($time === null || $last === '') {
            return null;
        }

        $date = null;
        if (! empty($m[8]) && checkdate((int) $m[7], (int) $m[6], (int) $m[8])) {
            $date = sprintf('%04d-%02d-%02d', $m[8], $m[7], $m[6]);
        }

        return [
            'rank' => (int) $m[1],
            'last_name' => $last,
            'first_name' => $first,
            'birth_year' => (int) $m[3],
            'time_cs' => $time,
            'location' => isset($m[5]) && $m[5] !== '' ? $this->cityName($m[5]) : null,
            'swum_on' => $date,
        ];
    }

    /** « 00:26.47 » → « 0:26.47 » ; « 01:02:03.45 » (h:mm:ss) non prévu : les épreuves durent moins d'une heure. */
    private function normalizeTime(string $time): string
    {
        // « 26:47 » sans centièmes séparés par un point : on le laisse illisible
        return preg_replace('/^0+(\d):/', '$1:', $time);
    }

    /** « DE LA FONTAINE Jean-Marc » → ['DE LA FONTAINE', 'Jean-Marc'] : le nom est en capitales. */
    private function splitName(string $full): array
    {
        $tokens = preg_split('/\s+/u', $full);
        $last = [];
        while ($tokens && mb_strtoupper($tokens[0]) === $tokens[0] && preg_match('/\p{L}/u', $tokens[0])) {
            $last[] = array_shift($tokens);
        }
        if (! $tokens && count($last) > 1) {
            $tokens = [array_pop($last)];
        }

        return [implode(' ', $last), implode(' ', $tokens)];
    }

    /** « CHÂTELLERAULT » → « Châtellerault » */
    private function cityName(string $city): string
    {
        return mb_convert_case(mb_strtolower(trim($city)), MB_CASE_TITLE);
    }
}
