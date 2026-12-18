<?php

namespace App\Http\Controllers;

use App\Models\SwimSpot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** « Où nager » (/swimspot) : carte, liste filtrée et fiches des piscines et lieux de baignade. Pages publiques. */
class SwimSpotPublicController extends Controller
{
    public const RADIUS = [15 => 'à moins de 15 km', 30 => 'à moins de 30 km (le Bocage)', 60 => 'à moins de 60 km', 100 => 'à moins de 100 km'];

    public function index(Request $request): View
    {
        $f = [
            'q' => trim((string) $request->query('q', '')),
            'type' => array_key_exists((string) $request->query('type'), SwimSpot::TYPES) ? $request->query('type') : null,
            'dep' => array_key_exists((string) $request->query('dep'), SwimSpot::DEPARTMENTS) ? $request->query('dep') : null,
            'rayon' => array_key_exists((int) $request->query('rayon'), self::RADIUS) ? (int) $request->query('rayon') : null,
            'bassin50' => $request->boolean('bassin50'),
            'ete' => $request->boolean('ete'),
            'equip' => array_values(array_intersect((array) $request->query('equip', []), array_keys(SwimSpot::EQUIPMENT))),
        ];

        $all = SwimSpot::published()->with('pools')->get();
        $spots = $all
            ->when($f['q'] !== '', fn ($c) => $c->filter(fn ($s) => str_contains(\Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($s->name . ' ' . $s->city . ' ' . $s->postal_code)), \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($f['q'])))))
            ->when($f['type'], fn ($c, $v) => $c->where('type', $v))
            ->when($f['dep'], fn ($c, $v) => $c->where('department', $v))
            ->when($f['rayon'], fn ($c, $v) => $c->filter(fn ($s) => $s->distance !== null && $s->distance <= $v))
            ->when($f['bassin50'], fn ($c) => $c->filter(fn ($s) => $s->hasLongPool()))
            ->when($f['ete'], fn ($c) => $c->filter(fn ($s) => in_array($s->type, ['piscine_exterieure', 'eau_libre'], true) || $s->opening_period === 'ete'
                || $s->pools->contains(fn ($p) => in_array($p->setting, ['exterieur', 'decouvrable'], true))))
            ->when($f['equip'], fn ($c, $eq) => $c->filter(fn ($s) => ! array_diff($eq, $s->equipment ?? [])))
            ->sortBy([['is_club', 'desc'], fn ($a, $b) => ($a->distance ?? 9999) <=> ($b->distance ?? 9999)])
            ->values();

        return view('public.swimspots.index', [
            'spots' => $spots,
            'filters' => $f,
            'total' => $all->count(),
            'featured' => SwimSpot::featured()->with('pools')->get(),
            'markers' => $spots->filter->hasCoordinates()->map(fn ($s) => [
                'name' => $s->name, 'city' => $s->city, 'url' => route('swimspot.show', $s), 'lat' => $s->latitude, 'lon' => $s->longitude,
                'color' => $s->is_club ? '#efa525' : $s->type_color, 'type' => $s->type_label, 'club' => $s->is_club,
            ])->values(),
        ]);
    }

    public function show(SwimSpot $spot): View
    {
        abort_unless($spot->is_published, 404);

        return view('public.swimspots.show', [
            'spot' => $spot->load('pools'),
            'featured' => SwimSpot::featured()->with('pools')->where('id', '!=', $spot->id)->take(6)->get(),
            'nearby' => SwimSpot::published()->where('id', '!=', $spot->id)->whereNotNull('latitude')->get()
                ->map(fn ($s) => [$s, $spot->hasCoordinates() ? $this->km($spot, $s) : null])
                ->filter(fn ($x) => $x[1] !== null)->sortBy(fn ($x) => $x[1])->take(3)->values(),
        ]);
    }

    /** Anciennes adresses /installations/… : redirection permanente vers « Où nager ». */
    public function legacy(?string $slug = null): RedirectResponse
    {
        $spot = $slug ? SwimSpot::published()->where('slug', $slug)->first() : null;

        return redirect()->to($spot ? route('swimspot.show', $spot) : route('swimspot.index'), 301);
    }

    public function legacyIndex(): RedirectResponse
    {
        return redirect()->route('swimspot.index', [], 301);
    }

    private function km(SwimSpot $a, SwimSpot $b): float
    {
        $dLat = deg2rad($b->latitude - $a->latitude);
        $dLon = deg2rad($b->longitude - $a->longitude);
        $x = sin($dLat / 2) ** 2 + cos(deg2rad($a->latitude)) * cos(deg2rad($b->latitude)) * sin($dLon / 2) ** 2;

        return round(6371 * 2 * atan2(sqrt($x), sqrt(1 - $x)), 1);
    }
}
