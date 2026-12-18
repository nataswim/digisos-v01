<?php

namespace App\Http\Controllers\Admin\SwimSpots;

use App\Http\Controllers\Controller;
use App\Models\SwimSpot;
use App\Services\DataEsImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Import du recensement des équipements sportifs (Data ES) : récupération ou fichier, aperçu, puis enregistrement. */
class SwimSpotImportController extends Controller
{
    public function __construct(private DataEsImporter $importer)
    {
    }

    public function show(): View
    {
        return view('admin.swimspots.import', ['preview' => null]);
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $data = $request->validate([
            'source' => ['required', 'in:api,file'],
            'departments' => ['required', 'array', 'min:1'],
            'departments.*' => ['in:' . implode(',', array_keys(SwimSpot::DEPARTMENTS))],
            'file' => ['required_if:source,file', 'nullable', 'file', 'max:51200', 'mimes:json,csv,txt'],
        ], ['departments.required' => 'Choisissez au moins un département.', 'file.required_if' => 'Choisissez le fichier exporté du recensement (JSON ou CSV).']);
        $openWater = $request->boolean('open_water');

        try {
            $records = $data['source'] === 'api'
                ? $this->importer->fetch($data['departments'], $openWater)
                : $this->importer->readFile($request->file('file')->getRealPath());
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['source' => $e->getMessage()]);
        }

        $spots = $this->importer->group($records, $data['departments'], $openWater);
        if ($spots->isEmpty()) {
            return back()->withInput()->withErrors(['source' => 'Aucune piscine ni lieu de baignade trouvé dans ces données (' . count($records) . ' ligne(s) lue(s)).']);
        }
        $token = Str::random(32);
        Cache::put('swimspot-import:' . $token, $spots, now()->addHour());

        return view('admin.swimspots.import', ['preview' => $spots, 'token' => $token, 'read' => count($records)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'size:32'], 'keys' => ['nullable', 'array'], 'keys.*' => ['integer']]);
        $spots = Cache::pull('swimspot-import:' . $data['token']);
        if (! $spots) {
            return redirect()->route('admin.swimspots.import.show')->withErrors(['source' => 'L\'aperçu a expiré : relancez l\'import.']);
        }
        $chosen = $spots->only($data['keys'] ?? []);
        if ($chosen->isEmpty()) {
            return redirect()->route('admin.swimspots.import.show')->withErrors(['source' => 'Aucun lieu coché : rien n\'a été importé.']);
        }
        $stats = $this->importer->save($chosen, $request->boolean('publish'), $request->user()->id);

        return redirect()->route('admin.swimspots.index')->with('success',
            "{$stats['created']} lieu(x) ajouté(s), {$stats['updated']} complété(s), {$stats['pools']} bassin(s) ajouté(s). Les informations saisies à la main n'ont pas été modifiées.");
    }
}
