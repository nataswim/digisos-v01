<?php

namespace App\Http\Controllers\Coach;

use App\Http\Controllers\Controller;
use App\Models\TrainingExercise;
use App\Models\TrainingList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Espace coachs → Séances → Bibliothèque d'exercices (PPG et séances à la maison).
 */
class TrainingExerciseController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->query('categorie');
        $search = trim((string) $request->query('q', ''));
        $level = in_array($request->integer('niveau'), array_keys(TrainingExercise::LEVELS), true) ? $request->integer('niveau') : null;
        $equipment = trim((string) $request->query('materiel', ''));

        // Les derniers exercices ajoutés en premier
        $exercises = TrainingExercise::query()
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($level, fn ($q) => $q->where('level', $level))
            ->when($equipment !== '', fn ($q) => $q->whereJsonContains('equipment', $equipment))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%")))
            ->with('videoExercise')->latest('id')
            ->paginate(24)->withQueryString();

        return view('coach.training.exercises.index', [
            'exercises' => $exercises,
            'categories' => $this->categories(),
            'equipmentList' => TrainingList::labels('exercise_equipment'),
            'category' => $category,
            'search' => $search,
            'level' => $level,
            'equipment' => $equipment,
        ]);
    }

    /** Fiche d'un exercice : image entière, description, posture, vidéo, séances qui l'utilisent. */
    public function show(TrainingExercise $exercise): View
    {
        $siblings = TrainingExercise::where('category', $exercise->category)->orderByDesc('is_active')->orderBy('name')->get(['id', 'name']);
        $pos = $siblings->search(fn ($e) => $e->id === $exercise->id);

        return view('coach.training.exercises.show', [
            'exercise' => $exercise,
            'sessions' => $exercise->sessions(),
            'previous' => $pos > 0 ? $siblings[$pos - 1] : null,
            'next' => $siblings[$pos + 1] ?? null,
            'position' => $pos + 1,
            'count' => $siblings->count(),
        ]);
    }

    public function create(): View
    {
        return view('coach.training.exercises.form', ['exercise' => new TrainingExercise(['is_active' => true]), 'categories' => $this->categories(), 'equipmentList' => TrainingList::labels('exercise_equipment')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $exercise = TrainingExercise::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('coach.exercises.index')->with('success', "Exercice « {$exercise->name} » ajouté à la bibliothèque.");
    }

    public function edit(TrainingExercise $exercise): View
    {
        return view('coach.training.exercises.form', ['exercise' => $exercise, 'categories' => $this->categories(), 'equipmentList' => TrainingList::labels('exercise_equipment')]);
    }

    public function update(Request $request, TrainingExercise $exercise): RedirectResponse
    {
        $exercise->update($this->validated($request));

        return redirect()->route('coach.exercises.show', $exercise)->with('success', "Exercice « {$exercise->name} » mis à jour.");
    }

    /** Un exercice utilisé dans des séances est seulement désactivé, pour ne pas casser ces séances. */
    public function destroy(TrainingExercise $exercise): RedirectResponse
    {
        if ($exercise->usageCount() > 0) {
            $exercise->update(['is_active' => false]);

            return redirect()->route('coach.exercises.index')
                ->with('success', "« {$exercise->name} » est utilisé dans des séances : il est désactivé (il n'est plus proposé) au lieu d'être supprimé.");
        }

        $exercise->delete();

        return redirect()->route('coach.exercises.index')->with('success', "Exercice « {$exercise->name} » supprimé.");
    }

    /** Catégories de la liste, plus celles déjà utilisées par des exercices. */
    private function categories(): array
    {
        return collect(TrainingList::labels('categories'))
            ->merge(TrainingExercise::whereNotNull('category')->where('category', '!=', '')->distinct()->orderBy('category')->pluck('category'))
            ->unique(fn ($c) => mb_strtolower($c))->values()->all();
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'new_category' => ['nullable', 'required_if:category,__new__', 'string', 'max:100'],
            'level' => ['nullable', 'integer', 'between:1,5'],
            'equipment' => ['nullable', 'array'],
            'equipment.*' => ['string', 'max:100'],
            'image' => ['nullable', 'string', 'max:500', 'regex:#^(https?://|/)#i'],
            'video_url' => ['nullable', 'url:http,https', 'max:500'],
            'description' => ['nullable', 'string', 'max:3000'],
            'tips' => ['nullable', 'string', 'max:3000'],
            'is_active' => ['nullable', 'boolean'],
        ], ['image.regex' => "L'image doit être choisie dans la médiathèque.", 'new_category.required_if' => 'Indiquez le nom de la nouvelle catégorie.']);

        // Nouvelle catégorie : ajoutée à la liste des catégories (Séances → Listes)
        if (($data['category'] ?? null) === '__new__') {
            $data['category'] = mb_substr(trim($data['new_category']), 0, 100);
        }
        unset($data['new_category']);
        if (filled($data['category'] ?? null)) {
            $existing = collect(TrainingList::labels('categories'))->first(fn ($c) => mb_strtolower($c) === mb_strtolower($data['category']));
            if ($existing) {
                $data['category'] = $existing;
            } else {
                TrainingList::create(['list' => 'categories', 'label' => $data['category'], 'sort_order' => (int) TrainingList::where('list', 'categories')->max('sort_order') + 1]);
            }
        }
        $data['is_active'] = $request->boolean('is_active');
        $data['equipment'] = array_values(array_filter($data['equipment'] ?? [])) ?: null;
        $data['level'] = $data['level'] ?? null;

        return $data;
    }
}
