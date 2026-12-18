<?php

namespace App\Http\Controllers\Admin\SwimSpots;

use App\Http\Controllers\Controller;
use App\Models\SwimSpot;
use App\Models\SwimSpotPool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** « Où nager » : gestion des lieux et de leurs bassins (administrateurs seulement). */
class SwimSpotController extends Controller
{
    public function index(Request $request): View
    {
        $f = [
            'q' => trim((string) $request->query('q', '')),
            'dep' => array_key_exists((string) $request->query('dep'), SwimSpot::DEPARTMENTS) ? $request->query('dep') : null,
            'type' => array_key_exists((string) $request->query('type'), SwimSpot::TYPES) ? $request->query('type') : null,
            'etat' => in_array($request->query('etat'), ['une', 'publie', 'masque', 'sans-gps', 'sans-photo'], true) ? $request->query('etat') : null,
        ];
        $spots = SwimSpot::withCount('pools')
            ->when($f['q'] !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%' . $f['q'] . '%')->orWhere('city', 'like', '%' . $f['q'] . '%')))
            ->when($f['dep'], fn ($q, $v) => $q->where('department', $v))
            ->when($f['type'], fn ($q, $v) => $q->where('type', $v))
            ->when($f['etat'] === 'une', fn ($q) => $q->where('is_featured', true))
            ->when($f['etat'] === 'publie', fn ($q) => $q->where('is_published', true))
            ->when($f['etat'] === 'masque', fn ($q) => $q->where('is_published', false))
            ->when($f['etat'] === 'sans-gps', fn ($q) => $q->whereNull('latitude'))
            ->get()
            ->when($f['etat'] === 'sans-photo', fn ($c) => $c->filter(fn ($s) => ! $s->cover))
            ->sortBy([['is_featured', 'desc'], ['is_club', 'desc'], fn ($a, $b) => ($a->distance ?? 9999) <=> ($b->distance ?? 9999)])
            ->values();

        return view('admin.swimspots.index', [
            'spots' => $spots,
            'filters' => $f,
            'counts' => ['total' => SwimSpot::count(), 'published' => SwimSpot::where('is_published', true)->count(), 'noGps' => SwimSpot::whereNull('latitude')->count(), 'featured' => SwimSpot::where('is_featured', true)->count()],
        ]);
    }

    public function create(): View
    {
        return view('admin.swimspots.form', ['spot' => new SwimSpot(['type' => 'piscine_couverte', 'department' => '79', 'is_published' => true, 'opening_period' => 'annee'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $spot = DB::transaction(function () use ($request) {
            $spot = SwimSpot::create($this->validated($request) + ['created_by' => $request->user()->id, 'updated_by' => $request->user()->id]);
            $this->savePools($request, $spot);

            return $spot;
        });

        return redirect()->route('admin.swimspots.edit', $spot)->with('success', 'Lieu ajouté.');
    }

    public function edit(SwimSpot $swimspot): View
    {
        return view('admin.swimspots.form', ['spot' => $swimspot->load('pools')]);
    }

    public function update(Request $request, SwimSpot $swimspot): RedirectResponse
    {
        DB::transaction(function () use ($request, $swimspot) {
            $swimspot->update($this->validated($request, $swimspot) + ['updated_by' => $request->user()->id]);
            $this->savePools($request, $swimspot);
        });

        return redirect()->route('admin.swimspots.edit', $swimspot)->with('success', 'Modifications enregistrées.');
    }

    public function destroy(SwimSpot $swimspot): RedirectResponse
    {
        $swimspot->delete();

        return redirect()->route('admin.swimspots.index')->with('success', 'Lieu supprimé. (Un nouvel import du recensement pourrait le recréer : préférez « Masquer » pour un lieu du recensement.)');
    }

    public function toggle(SwimSpot $swimspot): RedirectResponse
    {
        $swimspot->update(['is_published' => ! $swimspot->is_published]);

        return back()->with('success', $swimspot->is_published ? 'Lieu publié.' : 'Lieu masqué.');
    }

    private function validated(Request $request, ?SwimSpot $spot = null): array
    {
        // Nombres saisis à la française (1,20) : virgule → point avant la validation
        $request->merge(['pools' => collect((array) $request->input('pools', []))->map(fn ($row) => collect((array) $row)
            ->map(fn ($v, $k) => in_array($k, ['length', 'width', 'depth_min', 'depth_max'], true) && is_string($v) ? str_replace(',', '.', trim($v)) : $v)->all())->all()]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180', 'regex:/^[a-z0-9-]+$/', Rule::unique('swim_spots', 'slug')->ignore($spot?->id)],
            'type' => ['required', Rule::in(array_keys(SwimSpot::TYPES))],
            'address' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:120'],
            'department' => ['nullable', Rule::in(array_keys(SwimSpot::DEPARTMENTS))],
            'coordinates' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'url', 'max:500'],
            'description' => ['nullable', 'string', 'max:5000'],
            'opening_period' => ['required', Rule::in(array_keys(SwimSpot::PERIODS))],
            'period_note' => ['nullable', 'string', 'max:255'],
            'opening_hours' => ['nullable', 'string', 'max:3000'],
            'prices' => ['nullable', 'string', 'max:3000'],
            'rules' => ['nullable', 'string', 'max:3000'],
            'access' => ['nullable', 'string', 'max:3000'],
            'equipment' => ['nullable', 'array'],
            'equipment.*' => [Rule::in(array_keys(SwimSpot::EQUIPMENT))],
            'photos' => ['nullable', 'array', 'max:8'],
            'photos.*' => ['nullable', 'string', 'max:500'],
            'featured_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'clubs' => ['nullable', 'array', 'max:10'],
            'clubs.*.name' => ['nullable', 'string', 'max:160'],
            'clubs.*.url' => ['nullable', 'url', 'max:500'],
            'pools' => ['nullable', 'array', 'max:30'],
            'pools.*.name' => ['nullable', 'string', 'max:160'],
            'pools.*.kind' => ['nullable', Rule::in(array_keys(SwimSpotPool::KINDS))],
            'pools.*.setting' => ['nullable', Rule::in(array_keys(SwimSpotPool::SETTINGS))],
            'pools.*.length' => ['nullable', 'numeric', 'min:1', 'max:999'],
            'pools.*.width' => ['nullable', 'numeric', 'min:1', 'max:999'],
            'pools.*.lanes' => ['nullable', 'integer', 'min:1', 'max:30'],
            'pools.*.depth_min' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'pools.*.depth_max' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'pools.*.temperature' => ['nullable', 'integer', 'min:5', 'max:40'],
            'pools.*.notes' => ['nullable', 'string', 'max:1000'],
        ], ['slug.regex' => 'Adresse de la page : lettres minuscules, chiffres et tirets seulement.', 'website.url' => 'Site officiel : une adresse complète (https://…).', 'clubs.*.url.url' => 'Site internet d\'un club : une adresse complète (https://…).']);

        [$lat, $lon] = self::parseCoordinates($data['coordinates'] ?? null);
        if (($data['coordinates'] ?? '') !== '' && $lat === null) {
            throw \Illuminate\Validation\ValidationException::withMessages(['coordinates' => 'Coordonnées : collez « 46.84, -0.49 » ou un lien Google Maps.']);
        }
        unset($data['coordinates'], $data['pools']);
        $data['latitude'] = $lat;
        $data['longitude'] = $lon;
        $data['is_club'] = $request->boolean('is_club');
        $data['is_published'] = $request->boolean('is_published');
        $data['is_featured'] = $request->boolean('is_featured');
        $data['featured_order'] = (int) ($data['featured_order'] ?? 0);
        $data['equipment'] = array_values($data['equipment'] ?? []);
        $data['photos'] = array_values(array_filter($data['photos'] ?? []));
        $data['clubs'] = collect($data['clubs'] ?? [])->map(fn ($c) => ['name' => trim((string) ($c['name'] ?? '')), 'url' => trim((string) ($c['url'] ?? '')) ?: null])
            ->filter(fn ($c) => $c['name'] !== '')->values()->all();
        if (empty($data['slug'])) {
            unset($data['slug']);
        }

        return $data;
    }

    /** « 46.84, -0.49 », « 46,84 -0,49 » ou un lien Google Maps (…/@46.84,-0.49,15z ou ?q=46.84,-0.49). */
    public static function parseCoordinates(?string $text): array
    {
        $text = trim((string) $text);
        if ($text === '') {
            return [null, null];
        }
        if (preg_match('/@(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)/', $text, $m) || preg_match('/[?&](?:q|query|ll|destination)=(-?\d{1,2}\.\d+),\s*(-?\d{1,3}\.\d+)/', $text, $m)
            || preg_match('/^(-?\d{1,2}[.,]\d+)\s*[,; ]\s*(-?\d{1,3}[.,]\d+)$/', $text, $m)) {
            $lat = (float) str_replace(',', '.', $m[1]);
            $lon = (float) str_replace(',', '.', $m[2]);
            if ($lat >= -90 && $lat <= 90 && $lon >= -180 && $lon <= 180) {
                return [round($lat, 7), round($lon, 7)];
            }
        }

        return [null, null];
    }

    private function savePools(Request $request, SwimSpot $spot): void
    {
        $keep = [];
        $order = 0;
        foreach ((array) $request->input('pools', []) as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '' || ! empty($row['delete'])) {
                continue;
            }
            $values = [
                'name' => $name,
                'kind' => $row['kind'] ?? 'sportif',
                'setting' => $row['setting'] ?? null,
                'sort_order' => ++$order,
            ];
            foreach (['length', 'width', 'lanes', 'depth_min', 'depth_max', 'temperature'] as $k) {
                $values[$k] = isset($row[$k]) && $row[$k] !== '' ? str_replace(',', '.', $row[$k]) : null;
            }
            $values['notes'] = trim((string) ($row['notes'] ?? '')) ?: null;
            $pool = ! empty($row['id']) ? $spot->pools()->whereKey($row['id'])->first() : null;
            $pool ? $pool->update($values) : $pool = $spot->pools()->create($values);
            $keep[] = $pool->id;
        }
        $spot->pools()->whereNotIn('id', $keep)->delete();
    }
}
