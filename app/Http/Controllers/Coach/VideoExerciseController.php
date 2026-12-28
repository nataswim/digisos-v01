<?php

namespace App\Http\Controllers\Coach;

use App\Http\Controllers\Controller;
use App\Models\TrainingExercise;
use App\Models\TrainingList;
use App\Models\VideoExercise;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Espace coachs → Séances → Bibliothèque vidéos : vidéos importées (cnbb:import-videos),
 * filtres matériel / muscle / nageurs, fiche, ajout à la bibliothèque d'exercices des séances.
 */
class VideoExerciseController extends Controller
{
    public function index(Request $request): View
    {
        $folder = array_key_exists($request->query('materiel'), VideoExercise::FOLDERS) ? $request->query('materiel') : null;
        $muscle = trim((string) $request->query('muscle', ''));
        $strong = $request->boolean('fort');
        $swim = $request->boolean('nageurs');
        $search = trim((string) $request->query('q', ''));

        $query = VideoExercise::active()
            ->when($folder, fn ($q) => $q->where('folder', $folder))
            ->when($swim, fn ($q) => $q->where('for_swimmers', true))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$search}%")->orWhere('title_en', 'like', "%{$search}%")));

        // Filtre fin sur le muscle (note) : en PHP, la liste reste raisonnable (≈ 1 700 fiches)
        if ($muscle !== '') {
            $ids = $query->get(['id', 'muscles'])->filter(fn ($v) => collect($v->muscles)->contains(fn ($m) => $m['name'] === $muscle && (! $strong || $m['score'] >= 4)))->pluck('id');
            $query = VideoExercise::whereIn('id', $ids);
        }

        $videos = $query->withCount('trainingExercises')->orderBy('title')->paginate(24)->withQueryString();

        return view('coach.videos.index', [
            'videos' => $videos,
            'folders' => VideoExercise::active()->selectRaw('folder, count(*) as n')->groupBy('folder')->pluck('n', 'folder'),
            'muscles' => VideoExercise::active()->pluck('muscles')->flatten(1)->pluck('name')->filter()->unique()->sort()->values(),
            'total' => VideoExercise::active()->count(),
            'swimCount' => VideoExercise::active()->where('for_swimmers', true)->count(),
            'filters' => compact('folder', 'muscle', 'strong', 'swim', 'search'),
        ]);
    }

    public function show(VideoExercise $video): View
    {
        $video->load('trainingExercises');

        return view('coach.videos.show', [
            'video' => $video,
            'categories' => collect(TrainingList::labels('categories'))
                ->merge(TrainingExercise::whereNotNull('category')->distinct()->pluck('category'))->unique()->values(),
            'others' => VideoExercise::active()->where('title_en', $video->title_en)->where('id', '!=', $video->id)->get(),
        ]);
    }

    /** Coche / décoche « Spécial nageurs ». */
    public function swimmers(VideoExercise $video): RedirectResponse
    {
        $video->update(['for_swimmers' => ! $video->for_swimmers]);

        return back()->with('success', $video->for_swimmers ? '« ' . $video->title . ' » ajouté à la sélection Spécial nageurs.' : 'Retiré de la sélection Spécial nageurs.');
    }

    /** Crée un exercice de la bibliothèque des séances à partir de la vidéo. */
    public function adopt(Request $request, VideoExercise $video): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['nullable', 'string', 'max:100'],
            'level' => ['nullable', 'integer', 'between:1,5'],
        ]);
        $exercise = TrainingExercise::create([
            'name' => $video->title,
            'category' => $data['category'] ?? null,
            'level' => $data['level'] ?? null,
            'equipment' => [$video->equipmentLabel()],
            'description' => $video->mainText() ?: null,
            'tips' => $video->otherText() ?: null,
            'video_exercise_id' => $video->id,
            'is_active' => true,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('coach.exercises.show', $exercise)
            ->with('success', "« {$exercise->name} » est dans votre bibliothèque d'exercices : il peut être ajouté aux séances, avec sa vidéo.");
    }
}
