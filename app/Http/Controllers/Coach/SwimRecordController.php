<?php

namespace App\Http\Controllers\Coach;

use App\Http\Controllers\Controller;
use App\Models\SwimRecord;
use App\Services\ClubRecordCsv;
use App\Services\FfnRecordParser;
use App\Services\RankingRecordSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Espace coachs → Records : records du club (saisie) et records officiels
 * (copier-coller d'un tableau extraNat, avec aperçu avant enregistrement).
 */
class SwimRecordController extends Controller
{
    public function index(Request $request): View
    {
        [$level, $pool, $category] = $this->filters($request);

        $records = SwimRecord::where(compact('level', 'pool', 'category'))->with('histories')->get()
            ->sortBy(fn ($r) => [array_search($r->sex, array_keys(SwimRecord::SEXES)), SwimRecord::eventOrder($r->event)])
            ->groupBy('sex');

        return view('coach.records.index', [
            'level' => $level, 'pool' => $pool, 'category' => $category, 'records' => $records,
            'counts' => SwimRecord::select('level', DB::raw('count(*) as total'))->groupBy('level')->pluck('total', 'level'),
            'updatedAt' => SwimRecord::where(compact('level', 'pool', 'category'))->max('updated_at'),
        ]);
    }

    public function create(Request $request): View
    {
        [$level, $pool, $category] = $this->filters($request);

        return view('coach.records.form', ['record' => new SwimRecord(['level' => $level, 'pool' => $pool, 'category' => $category, 'sex' => $request->query('sexe', 'F')])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $existant = SwimRecord::where(collect($data)->only(['level', 'pool', 'category', 'sex', 'event'])->all())->first();
        if ($existant) {
            return back()->withInput()->withErrors(['event' => 'Un record existe déjà pour cette épreuve : modifiez-le (' . $existant->time_label . ').']);
        }
        $record = SwimRecord::create($data + ['updated_by' => $request->user()->id]);

        return redirect()->route('coach.records.index', ['niveau' => $record->level, 'bassin' => $record->pool, 'categorie' => $record->category])
            ->with('success', "Record {$record->event} enregistré ({$record->time_label}).");
    }

    public function edit(SwimRecord $record): View
    {
        return view('coach.records.form', compact('record'));
    }

    public function update(Request $request, SwimRecord $record): RedirectResponse
    {
        $data = $this->validated($request, $record);
        $record->update($data + ['updated_by' => $request->user()->id]);

        return redirect()->route('coach.records.index', ['niveau' => $record->level, 'bassin' => $record->pool, 'categorie' => $record->category])
            ->with('success', "Record {$record->event} mis à jour ({$record->time_label}).");
    }

    public function destroy(SwimRecord $record): RedirectResponse
    {
        $record->delete();

        return redirect()->route('coach.records.index', ['niveau' => $record->level, 'bassin' => $record->pool, 'categorie' => $record->category])
            ->with('success', "Record {$record->event} supprimé.");
    }

    /** Import d'un tableau officiel : aperçu, puis confirmation. */
    public function importForm(Request $request): View
    {
        [$level, $pool, $category] = $this->filters($request, official: true);

        return view('coach.records.import', ['level' => $level, 'pool' => $pool, 'category' => $category, 'text' => '', 'parsed' => null]);
    }

    public function import(Request $request, FfnRecordParser $parser): View|RedirectResponse
    {
        $data = $request->validate([
            'level' => ['required', Rule::in(array_keys(SwimRecord::FFN_LEVELS))],
            'pool' => ['required', Rule::in(array_keys(SwimRecord::POOLS))],
            'category' => ['required', Rule::in(array_keys(SwimRecord::categoriesFor('france')))],
            'text' => ['required', 'string', 'max:200000'],
            'replace' => ['nullable', 'boolean'],
            'confirm' => ['nullable', 'boolean'],
        ], ['text.required' => "Collez le tableau des records copié depuis extraNat."]);

        $parsed = $parser->parse($data['text']);

        if (! $request->boolean('confirm') || ! $parsed['records']) {
            return view('coach.records.import', [
                'level' => $data['level'], 'pool' => (int) $data['pool'], 'category' => $data['category'],
                'text' => $data['text'], 'parsed' => $parsed,
            ]);
        }

        $cle = ['level' => $data['level'], 'pool' => (int) $data['pool'], 'category' => $data['category']];
        $source = SwimRecord::ffnUrl($data['level'], (int) $data['pool'], $data['category']);

        DB::transaction(function () use ($parsed, $cle, $source, $request) {
            $gardes = [];
            foreach ($parsed['records'] as $r) {
                $record = SwimRecord::updateOrCreate($cle + ['sex' => $r['sex'], 'event' => $r['event']], [
                    'time_cs' => $r['time_cs'],
                    'swimmers' => implode("\n", $r['swimmers']) ?: ($r['club'] ?? ''),
                    'birth_year' => $r['birth_year'],
                    'club' => $r['club'],
                    'record_date' => $r['record_date'],
                    'location' => $r['location'],
                    'source_url' => $source,
                    'updated_by' => $request->user()->id,
                ]);
                $record->touch();
                $gardes[] = $record->id;
            }
            if ($request->boolean('replace')) {
                SwimRecord::where($cle)->whereNotIn('id', $gardes)->delete();
            }
        });

        return redirect()->route('coach.records.index', ['niveau' => $cle['level'], 'bassin' => $cle['pool'], 'categorie' => $cle['category']])
            ->with('success', count($parsed['records']) . ' record(s) importé(s) : ' . SwimRecord::levelLabel($cle['level']) . ', ' . SwimRecord::POOLS[$cle['pool']] . ', ' . SwimRecord::CATEGORIES[$cle['category']] . '.');
    }

    /** Import des records du club depuis un CSV (archives) : aperçu, puis confirmation. */
    public function clubImportForm(): View
    {
        return view('coach.records.club-import', ['text' => '', 'rows' => null, 'errors_csv' => [], 'force' => false, 'updateAll' => true]);
    }

    public function clubImport(Request $request, ClubRecordCsv $parser): View|RedirectResponse
    {
        $request->validate([
            'file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048'],
            'text' => ['nullable', 'string', 'max:500000'],
        ]);
        $text = $request->hasFile('file') ? (string) file_get_contents($request->file('file')->getRealPath()) : (string) $request->input('text');
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }
        if (trim($text) === '') {
            return back()->withErrors(['text' => 'Choisissez un fichier CSV ou collez les lignes des records.']);
        }

        $force = $request->boolean('force');
        $updateAll = $request->boolean('update_all');
        $parsed = $parser->parse($text);
        $rows = $this->planClubImport($parsed['records'], $force);

        if (! $request->boolean('confirm') || ! $rows) {
            return view('coach.records.club-import', [
                'text' => $text, 'rows' => $rows, 'errors_csv' => $parsed['errors'], 'force' => $force, 'updateAll' => $updateAll,
            ]);
        }

        $userId = $request->user()->id;
        $stats = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'all' => 0];

        DB::transaction(function () use ($rows, $updateAll, $force, $userId, &$stats) {
            $touched = [];
            foreach ($rows as $row) {
                if ($row['status'] === 'skip') {
                    $stats['skipped']++;
                    continue;
                }
                SwimRecord::updateOrCreate(
                    ['level' => 'club', 'pool' => $row['pool'], 'category' => $row['category'], 'sex' => $row['sex'], 'event' => $row['event']],
                    ['time_cs' => $row['time_cs'], 'swimmers' => $row['swimmers'], 'season' => $row['season'], 'record_date' => null,
                        'birth_year' => null, 'location' => null, 'competition' => null, 'source_url' => null,
                        'club' => 'CNBB', 'updated_by' => $userId]
                );
                $stats[$row['status'] === 'new' ? 'created' : 'updated']++;
                $touched[$row['sex'] . '|' . $row['pool'] . '|' . $row['event']] = true;
            }

            if (! $updateAll) {
                return;
            }
            // « Toutes catégories » : meilleur temps toutes catégories d'âge confondues.
            foreach (array_keys($touched) as $key) {
                [$sex, $pool, $event] = explode('|', $key);
                $best = SwimRecord::where(['level' => 'club', 'pool' => (int) $pool, 'sex' => $sex, 'event' => $event])
                    ->where('category', '!=', 'all')->get()
                    ->sortBy(fn ($r) => [$r->time_cs, $r->season ?? '9999'])->first();
                if (! $best) {
                    continue;
                }
                $all = SwimRecord::firstOrNew(['level' => 'club', 'pool' => (int) $pool, 'category' => 'all', 'sex' => $sex, 'event' => $event]);
                if ($all->exists && $all->time_cs <= $best->time_cs && ! $force) {
                    continue;
                }
                $all->fill($best->only(['time_cs', 'swimmers', 'birth_year', 'club', 'record_date', 'season', 'location', 'competition', 'source_url']) + ['updated_by' => $userId])->save();
                $stats['all']++;
            }
        });

        $message = "{$stats['created']} record(s) ajouté(s), {$stats['updated']} mis à jour";
        $message .= $stats['skipped'] ? ", {$stats['skipped']} ignoré(s) (record actuel plus rapide)" : '';
        $message .= $updateAll ? ", {$stats['all']} record(s) « Toutes catégories » mis à jour." : '.';

        return redirect()->route('coach.records.index', ['niveau' => 'club', 'bassin' => 25, 'categorie' => 'all'])->with('success', $message);
    }

    /** Synchronisation avec le ranking du club : aperçu des records à créer ou battus. */
    public function syncForm(Request $request, RankingRecordSync $sync): View
    {
        $plan = $sync->plan();
        $show = $request->query('voir') === 'tout' ? 'all' : 'changes';

        return view('coach.records.sync', [
            'rows' => $show === 'all' ? $plan : $plan->where('status', '!=', 'keep'),
            'counts' => $plan->countBy('status'),
            'show' => $show,
        ]);
    }

    public function sync(Request $request, RankingRecordSync $sync): RedirectResponse
    {
        $data = $request->validate(['keys' => ['required', 'array'], 'keys.*' => ['string', 'max:40']],
            ['keys.required' => 'Cochez au moins un record à enregistrer.']);

        $stats = $sync->apply($data['keys'], $request->user()->id);

        return redirect()->route('coach.records.index', ['niveau' => 'club'])
            ->with('success', "Synchronisation avec le ranking : {$stats['created']} record(s) créé(s), {$stats['beaten']} record(s) battu(s) (anciens records gardés dans l'historique).");
    }

    /** Compare chaque ligne lue avec le record du club déjà enregistré. */
    private function planClubImport(array $records, bool $force): array
    {
        if (! $records) {
            return [];
        }
        $existing = SwimRecord::where('level', 'club')->get()->keyBy(fn ($r) => "{$r->sex}|{$r->pool}|{$r->event}|{$r->category}");

        return array_map(function ($r) use ($existing, $force) {
            $old = $existing->get("{$r['sex']}|{$r['pool']}|{$r['event']}|{$r['category']}");
            $r['old'] = $old ? $old->time_label . ' — ' . str_replace("\n", ', ', $old->swimmers) : null;
            $r['status'] = match (true) {
                ! $old => 'new',
                $old->time_cs < $r['time_cs'] && ! $force => 'skip',
                default => 'update',
            };

            return $r;
        }, $records);
    }

    // ------------------------------------------------------------------

    private function filters(Request $request, bool $official = false): array
    {
        $levels = $official ? array_keys(SwimRecord::FFN_LEVELS) : array_keys(SwimRecord::LEVELS);
        $level = in_array($request->query('niveau'), $levels, true) ? $request->query('niveau') : ($official ? 'france' : 'club');
        $pool = in_array((int) $request->query('bassin'), [25, 50], true) ? (int) $request->query('bassin') : 25;
        $category = SwimRecord::categoryFrom($request->query('categorie'), $level);

        return [$level, $pool, $category];
    }

    private function validated(Request $request, ?SwimRecord $record = null): array
    {
        $data = $request->validate([
            'level' => ['required', Rule::in(array_keys(SwimRecord::LEVELS))],
            'pool' => ['required', Rule::in(array_keys(SwimRecord::POOLS))],
            'category' => ['required', Rule::in(array_keys(SwimRecord::CATEGORIES))],
            'sex' => ['required', Rule::in(array_keys(SwimRecord::SEXES))],
            'event' => ['required', Rule::in(SwimRecord::EVENTS),
                Rule::unique('swim_records')->where(fn ($q) => $q->where($request->only(['level', 'pool', 'category', 'sex'])))->ignore($record?->id)],
            'time' => ['required', 'string', 'max:12', function ($attr, $value, $fail) {
                if (SwimRecord::parseTime($value) === null) {
                    $fail('Temps illisible : écrivez par exemple 28.45, 1:05.32 ou 17:02.10.');
                }
            }],
            'swimmers' => ['required', 'string', 'max:1000'],
            'birth_year' => ['nullable', 'integer', 'min:1900', 'max:' . now()->year],
            'club' => ['nullable', 'string', 'max:255'],
            'record_date' => ['nullable', 'date', 'before_or_equal:today'],
            'season' => ['nullable', 'string', 'regex:/^\d{4}-\d{4}$/'],
            'location' => ['nullable', 'string', 'max:255'],
            'competition' => ['nullable', 'string', 'max:255'],
            'source_url' => ['nullable', 'url:http,https', 'max:500'],
        ], [
            'event.unique' => 'Un record existe déjà pour cette épreuve : modifiez-le.',
            'swimmers.required' => 'Indiquez le nageur (ou les relayeurs, un par ligne).',
            'season.regex' => 'Saison au format 2014-2015.',
        ]);

        if ($data['level'] !== 'club' && in_array($data['category'], SwimRecord::CLUB_ONLY_CATEGORIES, true)) {
            abort(back()->withInput()->withErrors(['category' => 'Cette catégorie d\'âge n\'existe que pour les records du club.']));
        }

        if ((int) $data['pool'] === 50 && $data['event'] === '100 4N') {
            abort(back()->withInput()->withErrors(['event' => "Le 100 4 nages ne se nage qu'en bassin de 25 m."]));
        }
        if ($data['sex'] === 'X' && ! SwimRecord::isRelay($data['event'])) {
            abort(back()->withInput()->withErrors(['sex' => 'La catégorie « Mixtes » ne concerne que les relais.']));
        }

        $data['time_cs'] = SwimRecord::parseTime($data['time']);
        unset($data['time']);

        return $data;
    }
}
