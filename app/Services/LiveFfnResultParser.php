<?php

namespace App\Services;

use App\Models\SwimPerformance;
use App\Support\SwimTime;
use Illuminate\Support\Str;

/**
 * Lit la page « résultats d'un club » de liveFFN (copier-coller, ou texte extrait de la page par LiveFfnFetcher).
 *
 * Format reconnu (cellules séparées par des tabulations ou des espaces ; liens Markdown [texte](url) acceptés) :
 *   Résultats des relais                                   → les lignes suivantes, avant le 1er nageur, sont les relais du club
 *   ---  4x50 4 Nages Mixtes Séries  DSQ  ---               → relais du club
 *   NOM Prénom (1987) FRA                                  → nageur
 *   1er  50 Papillon Messieurs Séries  00:30.63  902 pts   → course (place, épreuve, temps ou DSQ, points)
 *   ---  4x50 4 Nages Mixtes Séries  [1er relayeur]  DSQ  --- → participation à un relais
 * Les autres lignes (nom du club, code de la structure, en-têtes) sont ignorées.
 */
class LiveFfnResultParser
{
    private const STROKES = [
        'nage libre' => 'NL', 'nl' => 'NL', 'dos' => 'Dos', 'brasse' => 'Brasse',
        'papillon' => 'Pap', 'pap' => 'Pap', '4 nages' => '4N', '4n' => '4N',
    ];

    private const RESULT = '/^(?<place>\d+\s*(?:er|re|ère|e|ème|è)|---|--|-|NC)\s+(?<event>.+?)\s+(?:\[?(?<leg>\d+\s*(?:er|re|ère|e|ème)\s+relay\w*)\]?\s+)?(?<perf>\d{1,2}:\d{2}[.,]\d{2}|\d{1,2}[.,]\d{2}|DSQ|DQ|DNS|DNF|ABD|ABS|NP|FORF\.?)\s*(?:(?<pts>\d+)\s*pts?|---|--|-)?\s*$/iu';

    private const SWIMMER = '/^(?<name>[^\d()]+?)\s*\((?<year>\d{4})\)(?:\s+[A-Z]{3})?\s*$/u';

    /**
     * @return array{relays: array<int, array>, swimmers: array<int, array{name: string, last_name: string, first_name: string, birth_year: int, results: array<int, array>}>, ignored: int}
     */
    public function parse(string $text): array
    {
        $relays = [];
        $swimmers = [];
        $ignored = 0;
        $inRelays = false;

        foreach (preg_split('/\r\n|\r|\n/', $text) as $raw) {
            [$line, $url] = $this->clean($raw);
            if ($line === '') {
                continue;
            }
            if (preg_match('/^r[ée]sultats des relais/iu', $line)) {
                $inRelays = true;
                continue;
            }
            if (preg_match(self::SWIMMER, $line, $m) && ! preg_match(self::RESULT, $line)) {
                [$last, $first] = $this->splitName($m['name']);
                $swimmers[] = ['name' => trim($m['name']), 'last_name' => $last, 'first_name' => $first, 'birth_year' => (int) $m['year'], 'results' => []];
                $inRelays = false;
                continue;
            }
            if (preg_match(self::RESULT, $line, $m)) {
                $row = $this->row($m, $url);
                if ($swimmers && ! $inRelays) {
                    $swimmers[array_key_last($swimmers)]['results'][] = $row;
                } else {
                    $row['is_relay'] = true;
                    $relays[] = $row;
                }
                continue;
            }
            $ignored++;
        }

        return ['relays' => $relays, 'swimmers' => $swimmers, 'ignored' => $ignored];
    }

    /** Code de l'épreuve pour le module Performances (« 50 Pap ») et tour, d'après « 50 Papillon Messieurs Séries ». */
    public static function eventInfo(string $label): array
    {
        $l = Str::lower(Str::ascii($label));
        $round = match (true) {
            str_contains($l, 'finale a') => 'finale_a',
            str_contains($l, 'finale b') => 'finale_b',
            str_contains($l, 'finale c') => 'finale_c',
            str_contains($l, 'demi') => 'demi',
            str_contains($l, 'finale') => 'finale',
            default => 'serie',
        };
        if (preg_match('/^\d+\s*x\s*\d+/', $l)) {
            return ['event' => null, 'round' => $round, 'relay' => true];
        }
        $code = null;
        if (preg_match('/^(\d+)\s+(.+)$/', $l, $m)) {
            foreach (self::STROKES as $mot => $nage) {
                if (str_starts_with($m[2], $mot)) {
                    $code = $m[1] . ' ' . $nage;
                    break;
                }
            }
        }

        return ['event' => in_array($code, SwimPerformance::EVENTS, true) ? $code : null, 'round' => $round, 'relay' => false];
    }

    private function row(array $m, ?string $url): array
    {
        $label = trim(preg_replace('/\s+/u', ' ', $m['event']));
        $info = self::eventInfo($label);
        $perf = strtoupper(rtrim($m['perf'], '.'));
        $status = match (true) {
            in_array($perf, ['DSQ', 'DQ'], true) => 'dsq',
            in_array($perf, ['DNF', 'ABD'], true) => 'dnf',
            in_array($perf, ['DNS', 'ABS', 'NP', 'FORF'], true) => 'dns',
            default => 'valid',
        };
        $time = $status === 'valid' ? SwimTime::parse(str_replace(',', '.', $m['perf'])) : null;

        return [
            'event_label' => $label,
            'event' => $info['event'],
            'round' => $info['round'],
            'place' => preg_match('/^(\d+)/', $m['place'], $p) ? (int) $p[1] : null,
            'time_cs' => $time,
            'status' => $time === null && $status === 'valid' ? 'dsq' : $status,
            'points' => isset($m['pts']) && $m['pts'] !== '' ? (int) $m['pts'] : null,
            'is_relay' => $info['relay'] || ! empty($m['leg']),
            'relay_leg' => ! empty($m['leg']) ? trim(preg_replace('/\s+/u', ' ', $m['leg'])) : null,
            'event_url' => $url,
        ];
    }

    /** Remplace les liens Markdown par leur texte, garde l'adresse de l'épreuve ; tabulations et espaces normalisés. */
    private function clean(string $raw): array
    {
        $url = null;
        $line = preg_replace_callback('/\[([^\]]*)\]\((https?:[^)\s]+)\)/u', function ($m) use (&$url) {
            if ($url === null && str_contains($m[2], 'go=epreuve')) {
                $url = $m[2];
            }

            return $m[1];
        }, str_replace("\u{00A0}", ' ', $raw));
        $line = trim(preg_replace('/\s+/u', ' ', $line));

        return [$line, $url];
    }

    /** « DE LA FONTAINE Jean-Marie » → nom (mots en majuscules) et prénom (le reste). */
    private function splitName(string $full): array
    {
        $last = [];
        $first = [];
        foreach (preg_split('/\s+/u', trim($full)) as $word) {
            $isUpper = preg_match('/\p{L}/u', $word) && mb_strtoupper($word) === $word;
            if ($isUpper && ! $first) {
                $last[] = $word;
            } else {
                $first[] = $word;
            }
        }

        return [implode(' ', $last), implode(' ', $first)];
    }
}
