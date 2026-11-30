<?php

namespace App\Http\Controllers\Committee;

use App\Http\Controllers\Controller;
use App\Models\CommitteeAgReport;
use App\Models\CommitteeDeadline;
use App\Models\CommitteeDocument;
use App\Models\CommitteeMember;
use App\Models\CommitteePost;
use App\Models\Membership;
use App\Services\CommitteeReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Outils du comité : documents privés, échéancier, préparation de l'AG, fil de discussion. */
class ToolsController extends Controller
{
    // ---------------------------------------------------------------- documents

    public function documents(): View
    {
        $docs = CommitteeDocument::with('uploader')->orderBy('folder')->orderByDesc('created_at')->get();

        return view('committee.work.documents', [
            'byFolder' => $docs->groupBy('folder')->sortKeys(),
            'folders' => collect(CommitteeDocument::FOLDERS)->merge($docs->pluck('folder'))->unique()->values(),
        ]);
    }

    public function storeDocument(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:20480', 'mimes:' . implode(',', CommitteeDocument::EXTENSIONS)],
            'title' => ['nullable', 'string', 'max:200'],
            'folder' => ['nullable', 'string', 'max:80'],
            'new_folder' => ['nullable', 'string', 'max:80'],
        ], ['file.max' => 'Le fichier ne doit pas dépasser 20 Mo.', 'file.mimes' => 'Formats acceptés : PDF, Word, Excel, PowerPoint, OpenDocument, texte, CSV, JPG, PNG.']);

        $file = $request->file('file');
        $path = $file->store('committee-documents', 'local');
        CommitteeDocument::create([
            'folder' => trim((string) ($data['new_folder'] ?? '')) ?: ($data['folder'] ?? 'Divers'),
            'title' => trim((string) ($data['title'] ?? '')) ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Document ajouté.');
    }

    public function downloadDocument(CommitteeDocument $document): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        $ext = pathinfo($document->original_name, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($document->path, Str::slug($document->title) . ($ext ? '.' . $ext : ''));
    }

    public function destroyDocument(CommitteeDocument $document): RedirectResponse
    {
        Storage::disk('local')->delete($document->path);
        $document->delete();

        return back()->with('success', 'Document supprimé.');
    }

    // ---------------------------------------------------------------- échéancier

    public function deadlines(): View
    {
        return view('committee.work.deadlines', [
            'pending' => CommitteeDeadline::with('responsible')->pending()->orderBy('due_on')->get(),
            'done' => CommitteeDeadline::with('responsible')->whereNotNull('done_at')->orderByDesc('done_at')->limit(30)->get(),
            'members' => CommitteeMember::activeUsers(),
        ]);
    }

    public function storeDeadline(Request $request): RedirectResponse
    {
        CommitteeDeadline::create($this->deadlineData($request) + ['created_by' => $request->user()->id]);

        return back()->with('success', 'Échéance ajoutée.');
    }

    public function editDeadline(CommitteeDeadline $deadline): View
    {
        return view('committee.work.deadline-edit', ['deadline' => $deadline, 'members' => CommitteeMember::activeUsers()]);
    }

    public function updateDeadline(Request $request, CommitteeDeadline $deadline): RedirectResponse
    {
        $deadline->update($this->deadlineData($request));

        return redirect()->route('committee.deadlines.index')->with('success', 'Échéance modifiée.');
    }

    public function toggleDeadline(CommitteeDeadline $deadline): RedirectResponse
    {
        $deadline->update(['done_at' => $deadline->done_at ? null : now()]);

        return back()->with('success', $deadline->done_at ? 'Échéance marquée comme faite.' : 'Échéance rouverte.');
    }

    public function destroyDeadline(CommitteeDeadline $deadline): RedirectResponse
    {
        $deadline->delete();

        return back()->with('success', 'Échéance supprimée.');
    }

    private function deadlineData(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'due_on' => ['required', 'date'],
            'details' => ['nullable', 'string', 'max:5000'],
            'responsible_id' => ['nullable', Rule::in(CommitteeMember::activeUsers()->pluck('id')->all())],
            'remind_days' => ['required', 'integer', 'min:0', 'max:365'],
        ]);
    }

    // ---------------------------------------------------------------- assemblée générale

    public function ag(Request $request, CommitteeReport $report): View
    {
        $season = CommitteeReport::isValid($request->query('saison')) ? $request->query('saison') : Membership::currentSeason();

        return view('committee.work.ag', [
            'season' => $season,
            'seasons' => $report->seasons(),
            'ag' => CommitteeAgReport::firstOrNew(['season' => $season]),
            'overview' => $report->overview($season),
            'members' => $report->members($season),
            'sport' => $report->sport($season),
            'attendance' => $report->attendance($season),
            'club' => $report->club($season),
        ]);
    }

    public function updateAg(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'season' => ['required', 'regex:/^\d{4}-\d{4}$/'],
            'ag_date' => ['nullable', 'date'],
            'moral' => ['nullable', 'string', 'max:100000'],
            'activity' => ['nullable', 'string', 'max:100000'],
            'perspectives' => ['nullable', 'string', 'max:100000'],
            'resolutions' => ['nullable', 'array', 'max:40'],
            'resolutions.*.title' => ['nullable', 'string', 'max:255'],
            'resolutions.*.for' => ['nullable', 'integer', 'min:0'],
            'resolutions.*.against' => ['nullable', 'integer', 'min:0'],
            'resolutions.*.abstain' => ['nullable', 'integer', 'min:0'],
        ]);

        $resolutions = collect($data['resolutions'] ?? [])->filter(fn ($r) => trim((string) ($r['title'] ?? '')) !== '')
            ->map(fn ($r) => ['title' => trim($r['title']), 'for' => $r['for'] ?? null, 'against' => $r['against'] ?? null, 'abstain' => $r['abstain'] ?? null])
            ->values()->all();

        CommitteeAgReport::updateOrCreate(['season' => $data['season']], [
            'ag_date' => $data['ag_date'] ?? null, 'moral' => $data['moral'] ?? null, 'activity' => $data['activity'] ?? null,
            'perspectives' => $data['perspectives'] ?? null, 'resolutions' => $resolutions, 'updated_by' => $request->user()->id,
        ]);

        return redirect()->route('committee.ag.index', ['saison' => $data['season']])->with('success', "Préparation de l'AG enregistrée.");
    }

    // ---------------------------------------------------------------- discussion

    public function discussion(): View
    {
        return view('committee.work.discussion', ['posts' => CommitteePost::with('user')->latest()->paginate(30)]);
    }

    public function storePost(Request $request): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        CommitteePost::create($data + ['user_id' => $request->user()->id]);

        return back()->with('success', 'Message publié.');
    }

    public function destroyPost(Request $request, CommitteePost $post): RedirectResponse
    {
        abort_unless($post->user_id === $request->user()->id || $request->user()->hasRole('admin'), 403);
        $post->delete();

        return back()->with('success', 'Message supprimé.');
    }
}
