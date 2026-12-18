<?php

namespace App\Services;

use App\Models\SwimSpot;
use App\Models\SwimSpotPool;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Import des piscines et lieux de baignade depuis le recensement des équipements sportifs (Data ES,
 * ministère des Sports, Licence Ouverte 2.0) : API equipements.sports.gouv.fr, ou fichier JSON / CSV exporté du site.
 *
 * Règles :
 *  - une installation (n° d'installation) devient un lieu « Où nager », chaque équipement (n° d'équipement) un bassin ;
 *  - un nouvel import ne remplace JAMAIS une information saisie ou corrigée à la main : il ne remplit que les champs vides ;
 *  - les noms de colonnes sont lus avec tolérance (l'export du site et l'API n'ont pas toujours les mêmes).
 */
class DataEsImporter
{
    public const API = 'https://equipements.sports.gouv.fr/api/explore/v2.1/catalog/datasets/data-es';

    /** Familles et types d'équipements retenus. */
    private const POOL_WORDS = ['natation', 'bassin', 'plongee', 'aquatique', 'baignade', 'plan d\'eau', 'plan d eau', 'piscine'];

    private const OPEN_WATER_WORDS = ['baignade', 'plan d\'eau', 'plan d eau', 'lac', 'mer', 'riviere', 'etang', 'eau libre'];

    /** Lieux probablement privés (campings, hôtels…) : décochés par défaut dans l'aperçu. */
    private const PRIVATE_WORDS = ['camping', 'hotel', 'village vacances', 'residence', 'gite', 'club med', 'mobil', 'chambre d\'hote'];

    // ------------------------------------------------------------------ récupération

    /** Enregistrements des départements choisis, depuis l'API (familles « natation / baignade » d'abord trouvées par facettes). */
    public function fetch(array $departments, bool $openWater): array
    {
        $records = [];
        foreach ($departments as $dep) {
            $where = 'dep_code="' . preg_replace('/\D/', '', $dep) . '"';
            $families = $this->families($where, $openWater);
            foreach ($families as $family) {
                $response = $this->get(self::API . '/exports/json', ['where' => $where, 'refine' => 'equip_type_famille:"' . $family . '"']);
                $data = $response->json();
                if (! is_array($data)) {
                    throw new RuntimeException('Réponse inattendue du recensement. Utilisez l\'import de fichier.');
                }
                array_push($records, ...array_values($data));
            }
        }

        return $records;
    }

    private function families(string $where, bool $openWater): array
    {
        try {
            $facets = $this->get(self::API . '/facets', ['facet' => 'equip_type_famille', 'where' => $where])->json('facets.0.facets') ?? [];
            $names = collect($facets)->pluck('name')->filter(fn ($n) => $this->matches($n, self::POOL_WORDS) && ($openWater || ! $this->matches($n, self::OPEN_WATER_WORDS)))->values()->all();
        } catch (RuntimeException $e) {
            $names = [];
        }

        return $names ?: ['Bassin de natation'];
    }

    private function get(string $url, array $query)
    {
        try {
            $response = Http::timeout(60)->withHeaders(['User-Agent' => 'CNBB natation-bressuire.fr (Où nager)'])->get($url, $query);
        } catch (\Throwable $e) {
            throw new RuntimeException('Le recensement des équipements sportifs ne répond pas. Réessayez plus tard, ou importez un fichier.');
        }
        if (! $response->successful()) {
            throw new RuntimeException('Le recensement a répondu par une erreur (' . $response->status() . '). Importez un fichier exporté du site.');
        }

        return $response;
    }

    /** Fichier exporté de equipements.sports.gouv.fr : JSON (liste d'enregistrements) ou CSV (séparateur ; ou ,). */
    public function readFile(string $path): array
    {
        $content = (string) file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $json = json_decode($content, true);
        if (is_array($json)) {
            return array_is_list($json) ? $json : ($json['results'] ?? $json['records'] ?? []);
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($content));
        $sep = substr_count($lines[0] ?? '', ';') >= substr_count($lines[0] ?? '', ',') ? ';' : ',';
        $head = str_getcsv(array_shift($lines) ?? '', $sep);
        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $cells = str_getcsv($line, $sep);
            $rows[] = array_combine($head, array_pad(array_slice($cells, 0, count($head)), count($head), null));
        }

        return $rows;
    }

    // ------------------------------------------------------------------ lecture

    /**
     * Regroupe les équipements par installation et garde les bassins et lieux de baignade des départements choisis.
     * @return Collection<int, array> lieux : data_es_id, name, type, adresse…, pools[], exists, private
     */
    public function group(array $records, array $departments, bool $openWater): Collection
    {
        $spots = [];
        foreach ($records as $raw) {
            $r = $this->flatten((array) $raw);
            $family = (string) $this->pick($r, ['equip_type_famille', 'famille', 'equipementfamille', 'type_famille']);
            $typeName = (string) $this->pick($r, ['equip_type_name', 'equip_type_lib', 'equipementtypelib', 'type_equipement', 'equip_type']);
            $label = $family . ' ' . $typeName;
            if (! $this->matches($label, self::POOL_WORDS)) {
                continue;
            }
            $isOpenWater = $this->matches($label, self::OPEN_WATER_WORDS);
            if ($isOpenWater && ! $openWater) {
                continue;
            }
            $dep = str_pad((string) $this->pick($r, ['dep_code', 'depcode', 'code_departement', 'dep']), 2, '0', STR_PAD_LEFT);
            if ($departments && ! in_array($dep, $departments, true)) {
                continue;
            }

            $instId = (string) ($this->pick($r, ['inst_numero', 'insnumeroinstall', 'numero_installation', 'inst_num']) ?? '');
            $instName = trim((string) $this->pick($r, ['inst_nom', 'insnom', 'nom_installation']));
            if ($instId === '' && $instName === '') {
                continue;
            }
            $key = $instId !== '' ? $instId : Str::slug($instName . ' ' . $this->pick($r, ['new_name', 'inst_com_nom', 'com_nom', 'comlib']));
            [$lat, $lon] = $this->coordinates($r);

            $spots[$key] ??= [
                'data_es_id' => $instId !== '' ? $instId : null,
                'name' => $this->title($instName ?: (string) $this->pick($r, ['equip_nom', 'equnom'])),
                'address' => $this->title((string) $this->pick($r, ['inst_adresse', 'insadresse', 'adresse'])) ?: null,
                'postal_code' => $this->pick($r, ['inst_cp', 'inscodepostal', 'code_postal', 'cp']),
                'city' => $this->title((string) $this->pick($r, ['new_name', 'inst_com_nom', 'com_nom', 'comlib', 'commune'])) ?: null,
                'department' => $dep,
                'latitude' => $lat,
                'longitude' => $lon,
                'website' => $this->url($r),
                'pmr' => false,
                'pools' => [],
            ];
            $s = &$spots[$key];
            $s['latitude'] ??= $lat;
            $s['longitude'] ??= $lon;
            $s['pmr'] = $s['pmr'] || $this->truthyAny($r, ['pmr', 'handi']);

            $nature = Str::lower(Str::ascii((string) $this->pick($r, ['equip_nature', 'nature', 'equnature'])));
            $s['pools'][] = [
                'data_es_id' => ($id = $this->pick($r, ['equip_numero', 'equipementid', 'equ_numero', 'numero_equipement'])) !== null ? (string) $id : null,
                'name' => $this->title((string) ($this->pick($r, ['equip_nom', 'equnom', 'nom_equipement']) ?: $typeName ?: 'Bassin')),
                'kind' => $this->kind($label, $isOpenWater),
                'setting' => match (true) {
                    str_contains($nature, 'decouvrable') => 'decouvrable',
                    str_contains($nature, 'interieur') || str_contains($nature, 'couvert') && ! str_contains($nature, 'decouvert') => 'interieur',
                    $nature !== '' || $isOpenWater => 'exterieur',
                    default => null,
                },
                'length' => $this->dimension($r, ['equip_long', 'equ_longueur', 'longueur', 'equlongueurevolution']),
                'width' => $this->dimension($r, ['equip_larg', 'equ_largeur', 'largeur', 'equlargeurevolution']),
                'lanes' => $this->intLike($r, 'couloir'),
                'depth_min' => $this->floatLike($r, ['prof', 'min']),
                'depth_max' => $this->floatLike($r, ['prof', 'max']),
                'open_water' => $isOpenWater,
            ];
            unset($s);
        }

        $existing = SwimSpot::whereIn('data_es_id', array_filter(array_column($spots, 'data_es_id')))->pluck('id', 'data_es_id');

        return collect($spots)->map(function ($s) use ($existing) {
            $s['type'] = $this->spotType($s['pools']);
            $s['exists'] = $s['data_es_id'] && isset($existing[$s['data_es_id']]);
            $s['private'] = $this->matches($s['name'], self::PRIVATE_WORDS);
            $s['distance'] = (new SwimSpot(['latitude' => $s['latitude'], 'longitude' => $s['longitude']]))->distance;

            return $s;
        })->sortBy(fn ($s) => $s['distance'] ?? 9999)->values();
    }

    // ------------------------------------------------------------------ enregistrement

    /** Crée les nouveaux lieux et bassins ; pour les lieux connus, ne remplit que les champs vides. */
    public function save(Collection $spots, bool $publish, ?int $userId): array
    {
        $stats = ['created' => 0, 'updated' => 0, 'pools' => 0];
        foreach ($spots as $s) {
            $spot = $s['data_es_id'] ? SwimSpot::where('data_es_id', $s['data_es_id'])->first() : null;
            $values = [
                'address' => $s['address'], 'postal_code' => $s['postal_code'], 'city' => $s['city'], 'department' => $s['department'],
                'latitude' => $s['latitude'], 'longitude' => $s['longitude'], 'website' => $s['website'],
            ];
            if (! $spot) {
                $spot = SwimSpot::create(array_filter($values, fn ($v) => $v !== null && $v !== '') + [
                    'name' => $s['name'], 'type' => $s['type'], 'is_published' => $publish, 'data_es_id' => $s['data_es_id'],
                    'opening_period' => $s['type'] === 'piscine_couverte' || $s['type'] === 'centre_aquatique' ? 'annee' : 'ete',
                    'equipment' => $s['pmr'] ? ['pmr'] : [], 'photos' => [], 'created_by' => $userId, 'updated_by' => $userId,
                ]);
                $stats['created']++;
            } else {
                $fill = [];
                foreach ($values as $k => $v) {
                    if (($spot->$k === null || $spot->$k === '') && $v !== null && $v !== '') {
                        $fill[$k] = $v;
                    }
                }
                if ($s['pmr'] && ! in_array('pmr', $spot->equipment ?? [], true) && empty($spot->equipment)) {
                    $fill['equipment'] = ['pmr'];
                }
                if ($fill) {
                    $spot->update($fill);
                    $stats['updated']++;
                }
            }

            $order = (int) $spot->pools()->max('sort_order');
            foreach ($s['pools'] as $p) {
                $pool = $p['data_es_id'] ? SwimSpotPool::where('data_es_id', $p['data_es_id'])->first() : null;
                $data = array_intersect_key($p, array_flip(['name', 'kind', 'setting', 'length', 'width', 'lanes', 'depth_min', 'depth_max', 'data_es_id']));
                if (! $pool) {
                    $spot->pools()->create(array_filter($data, fn ($v) => $v !== null) + ['sort_order' => ++$order]);
                    $stats['pools']++;
                } else {
                    $pool->update(collect($data)->filter(fn ($v, $k) => $v !== null && ($pool->$k === null || $pool->$k === ''))->all());
                }
            }
            $spot->forceFill(['data_es_synced_at' => now()])->save();
        }

        return $stats;
    }

    // ------------------------------------------------------------------ outils

    private function flatten(array $r): array
    {
        $out = [];
        foreach ($r as $k => $v) {
            $out[Str::lower(trim((string) $k))] = $v;
        }

        return $out;
    }

    private function pick(array $r, array $keys)
    {
        foreach ($keys as $k) {
            if (isset($r[$k]) && $r[$k] !== '' && ! is_array($r[$k])) {
                return is_string($r[$k]) ? trim($r[$k]) : $r[$k];
            }
        }

        return null;
    }

    private function matches(?string $text, array $words): bool
    {
        $t = Str::lower(Str::ascii((string) $text));
        foreach ($words as $w) {
            if (str_contains($t, Str::ascii($w))) {
                return true;
            }
        }

        return false;
    }

    private function coordinates(array $r): array
    {
        foreach (['equip_coordonnees', 'coordonnees', 'geo_point_2d', 'coordonnees_gps', 'equ_coordonnees'] as $k) {
            $v = $r[$k] ?? null;
            if (is_array($v) && isset($v['lat'], $v['lon'])) {
                return [(float) $v['lat'], (float) $v['lon']];
            }
            if (is_string($v) && preg_match('/(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)/', $v, $m)) {
                return $this->latLon((float) $m[1], (float) $m[2]);
            }
        }
        $lat = $this->pick($r, ['equip_y', 'latitude', 'lat', 'equgpsy']);
        $lon = $this->pick($r, ['equip_x', 'longitude', 'lon', 'equgpsx']);
        if (is_numeric($lat) && is_numeric($lon)) {
            return $this->latLon((float) $lat, (float) $lon);
        }

        return [null, null];
    }

    /** En France métropolitaine la latitude est entre 41 et 52 : remet dans l'ordre si besoin. */
    private function latLon(float $a, float $b): array
    {
        return $a >= 41 && $a <= 52 ? [$a, $b] : ($b >= 41 && $b <= 52 ? [$b, $a] : [null, null]);
    }

    private function dimension(array $r, array $keys): ?float
    {
        $v = $this->pick($r, $keys);
        $v = is_string($v) ? str_replace(',', '.', $v) : $v;

        return is_numeric($v) && (float) $v >= 3 && (float) $v <= 200 ? round((float) $v, 2) : null;
    }

    private function intLike(array $r, string $word): ?int
    {
        foreach ($r as $k => $v) {
            if (str_contains($k, $word) && is_numeric($v) && (int) $v > 0 && (int) $v <= 20) {
                return (int) $v;
            }
        }

        return null;
    }

    private function floatLike(array $r, array $words): ?float
    {
        foreach ($r as $k => $v) {
            $v = is_string($v) ? str_replace(',', '.', $v) : $v;
            if (collect($words)->every(fn ($w) => str_contains($k, $w)) && is_numeric($v) && (float) $v > 0 && (float) $v <= 30) {
                return round((float) $v, 2);
            }
        }

        return null;
    }

    private function truthyAny(array $r, array $words): bool
    {
        foreach ($r as $k => $v) {
            if (collect($words)->contains(fn ($w) => str_contains($k, $w)) && in_array(Str::lower((string) (is_bool($v) ? ($v ? 'true' : 'false') : $v)), ['1', 'true', 'oui', 'yes'], true)) {
                return true;
            }
        }

        return false;
    }

    private function url(array $r): ?string
    {
        foreach ($r as $k => $v) {
            if ((str_contains($k, 'url') || str_contains($k, 'site_web') || str_contains($k, 'web')) && is_string($v) && preg_match('#^https?://#i', trim($v))) {
                return mb_substr(trim($v), 0, 500);
            }
        }

        return null;
    }

    private function kind(string $label, bool $openWater): string
    {
        $l = Str::lower(Str::ascii($label));

        return match (true) {
            $openWater => 'eau_libre',
            str_contains($l, 'plong') || str_contains($l, 'fosse') => 'plongee',
            str_contains($l, 'ludique') => 'ludique',
            str_contains($l, 'apprentissage') || str_contains($l, 'pataug') => 'apprentissage',
            str_contains($l, 'mixte') => 'mixte',
            str_contains($l, 'sportif') => 'sportif',
            default => 'autre',
        };
    }

    private function spotType(array $pools): string
    {
        $p = collect($pools);
        if ($p->every(fn ($x) => $x['open_water'])) {
            return 'eau_libre';
        }
        if ($p->count() >= 3 || $p->where('kind', 'ludique')->isNotEmpty() && $p->count() >= 2) {
            return 'centre_aquatique';
        }
        if ($p->isNotEmpty() && $p->every(fn ($x) => $x['setting'] === 'exterieur')) {
            return 'piscine_exterieure';
        }

        return 'piscine_couverte';
    }

    /** « PISCINE MUNICIPALE » → « Piscine municipale » (les noms en minuscules restent tels quels). */
    private function title(string $text): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        if ($text !== '' && mb_strtoupper($text) === $text) {
            $text = mb_convert_case(mb_strtolower($text), MB_CASE_TITLE);
            $text = preg_replace_callback('/\b(De|Du|Des|La|Le|Les|Et|A|Au|Aux|D|L|En|Sur)\b/u', fn ($m) => mb_strtolower($m[1]), $text);
            $text = mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
        }

        return $text;
    }
}
