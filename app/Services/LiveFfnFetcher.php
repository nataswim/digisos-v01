<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Récupère la page « résultats d'un club » de liveFFN et la transforme en texte lisible par LiveFfnResultParser
 * (une ligne par ligne de tableau, cellules séparées par des tabulations, lien de l'épreuve en Markdown).
 * Option : si liveFFN change sa page ou ne répond pas, le copier-coller reste possible.
 */
class LiveFfnFetcher
{
    public static function isAllowed(?string $url): bool
    {
        $parts = parse_url((string) $url);
        $host = strtolower($parts['host'] ?? '');

        return in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            && ($host === 'liveffn.com' || str_ends_with($host, '.liveffn.com'));
    }

    public function fetchText(string $url): string
    {
        if (! self::isAllowed($url)) {
            throw new RuntimeException('Seules les adresses liveffn.com sont acceptées.');
        }

        try {
            $response = Http::timeout(20)->withHeaders(['User-Agent' => 'CNBB natation-bressuire.fr (résultats du club)'])->get($url);
        } catch (\Throwable $e) {
            throw new RuntimeException('liveFFN ne répond pas. Réessayez plus tard, ou utilisez le copier-coller.');
        }
        if (! $response->successful()) {
            throw new RuntimeException('liveFFN a répondu par une erreur (' . $response->status() . '). Utilisez le copier-coller.');
        }

        return $this->htmlToText($response->body(), $url, (string) $response->header('Content-Type'));
    }

    public function htmlToText(string $html, string $baseUrl, string $contentType = ''): string
    {
        // Encodage : liveFFN peut servir de l'ISO-8859-1
        $charset = preg_match('/charset=([\w-]+)/i', $contentType . ' ' . substr($html, 0, 2000), $m) ? strtoupper($m[1]) : null;
        if ($charset && ! in_array($charset, ['UTF-8', 'UTF8'], true)) {
            $html = mb_convert_encoding($html, 'UTF-8', $charset);
        } elseif (! mb_check_encoding($html, 'UTF-8')) {
            $html = mb_convert_encoding($html, 'UTF-8', 'ISO-8859-1');
        }

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        $lines = [];
        foreach ($xpath->query('//tr') as $tr) {
            $cells = [];
            foreach ($xpath->query('./td|./th', $tr) as $cell) {
                $text = trim(preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $cell->textContent)));
                if ($text === '') {
                    continue;
                }
                $link = $xpath->query('.//a[contains(@href, "go=epreuve")]', $cell)->item(0);
                $cells[] = $link ? '[' . $text . '](' . $this->absolute($link->getAttribute('href'), $baseUrl) . ')' : $text;
            }
            if ($cells) {
                $lines[] = implode("\t", $cells);
            }
        }
        // Titre « Résultats des relais » hors tableau
        if (preg_match('/r[ée]sultats des relais/iu', $dom->textContent) && ! preg_grep('/r[ée]sultats des relais/iu', $lines)) {
            array_unshift($lines, 'Résultats des relais');
        }

        return implode("\n", $lines);
    }

    private function absolute(string $href, string $base): string
    {
        if (preg_match('#^https?://#i', $href)) {
            return $href;
        }
        $p = parse_url($base);
        $root = ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? 'www.liveffn.com');
        if (str_starts_with($href, '/')) {
            return $root . $href;
        }
        $dir = isset($p['path']) ? rtrim(dirname($p['path']), '/') : '';

        return $root . $dir . '/' . $href;
    }
}
