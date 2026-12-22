<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\CommitteeSuggestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Espace adhérent → Mes suggestions : l'adhérent propose une idée pour améliorer le club (titre + texte).
 * Elle arrive dans « Comité directeur → Suggestions » (source « member ») ; l'adhérent voit le statut et la réponse.
 * Anonyme possible : le nom est caché au comité, mais pas à l'administrateur (abus).
 */
class MemberSuggestionController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->hasRole('visitor')) {
            return redirect()->route('visitor.dashboard');
        }
        $items = CommitteeSuggestion::where('author_id', $user->id)->where('source', 'member')->latest()->get();

        // Les réponses affichées sont marquées lues
        CommitteeSuggestion::whereIn('id', $items->whereNotNull('replied_at')->pluck('id'))->update(['reply_seen_at' => now()]);

        return view('user.suggestions.index', ['items' => $items]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_if($request->user()->hasRole('visitor'), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'min:10', 'max:5000'],
            'is_anonymous' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Donnez un titre à votre suggestion.',
            'body.required' => 'Décrivez votre idée.',
            'body.min' => 'Décrivez votre idée en quelques mots (10 caractères au moins).',
        ]);

        CommitteeSuggestion::create([
            'type' => 'suggestion', 'source' => 'member', 'is_anonymous' => $request->boolean('is_anonymous'),
            'title' => $data['title'], 'finding' => $data['body'], 'status' => 'new', 'author_id' => $request->user()->id,
        ]);

        return redirect()->route('user.suggestions.index')->with('success', 'Merci ! Votre suggestion est transmise au comité directeur. Vous verrez ici son suivi et la réponse.');
    }

    /** Retirer sa suggestion tant que le comité ne l'a pas prise en charge. */
    public function destroy(Request $request, CommitteeSuggestion $suggestion): RedirectResponse
    {
        abort_unless($suggestion->source === 'member' && $suggestion->author_id === $request->user()->id && $suggestion->status === 'new' && ! $suggestion->replied_at, 403);
        $suggestion->delete();

        return back()->with('success', 'Suggestion retirée.');
    }
}
