<?php

namespace App\Http\Controllers\Coach;

use App\Http\Controllers\Controller;
use App\Models\TrainingSession;
use App\Models\TrainingTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Espace coachs → Séances → Modèles : programmes réutilisables (sans date ni nageurs).
 * Un modèle se crée depuis l'aperçu d'une séance ; « Utiliser » ouvre une nouvelle séance pré-remplie.
 */
class TrainingTemplateController extends Controller
{
    public function index(Request $request): View
    {
        $type = array_key_exists($request->query('type'), TrainingSession::TYPES) ? $request->query('type') : null;

        return view('coach.training.templates', [
            'templates' => TrainingTemplate::with('author')
                ->when($type, fn ($q) => $q->where('type', $type))
                ->orderBy('type')->orderBy('title')->get()->groupBy('type'),
            'type' => $type,
            'counts' => TrainingTemplate::selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type'),
        ]);
    }

    /** Aperçu d'un modèle, avec le rendu d'une séance (sans date ni nageurs). */
    public function show(TrainingTemplate $template): View
    {
        $session = $template->toSession();
        $siblings = TrainingTemplate::where('type', $template->type)->orderBy('title')->pluck('title', 'id');
        $ids = $siblings->keys()->values();
        $pos = $ids->search($template->id);

        return view('coach.training.template-show', [
            'template' => $template->load('author'),
            'session' => $session,
            'exercises' => $session->exercises(),
            'previous' => $pos > 0 ? $ids[$pos - 1] : null,
            'next' => $ids[$pos + 1] ?? null,
            'position' => [$pos + 1, $ids->count()],
        ]);
    }

    /** Enregistre le programme d'une séance comme modèle. */
    public function store(Request $request, TrainingSession $training): RedirectResponse
    {
        $data = $request->validate(['title' => ['nullable', 'string', 'max:255']]);
        $template = TrainingTemplate::fromSession($training, trim((string) ($data['title'] ?? '')) ?: $training->title, $request->user()->id);

        return redirect()->route('coach.templates.index', ['type' => $template->type])
            ->with('success', "Modèle « {$template->title} » enregistré : il est proposé à chaque nouvelle séance « {$training->type_label} ».");
    }

    public function update(Request $request, TrainingTemplate $template): RedirectResponse
    {
        $template->update($request->validate(['title' => ['required', 'string', 'max:255']]));

        return back()->with('success', 'Modèle renommé.');
    }

    public function destroy(TrainingTemplate $template): RedirectResponse
    {
        $template->delete();

        return back()->with('success', "Modèle « {$template->title} » supprimé (les séances déjà créées ne changent pas).");
    }
}
