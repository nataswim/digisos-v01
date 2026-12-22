<?php

namespace App\Support;

use App\Models\Membership;
use App\Models\MembershipPayment;
use App\Models\Spending;
use App\Models\TreasuryFile;
use App\Models\TreasuryLog;
use App\Services\CommitteeReport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Outils communs de la trésorerie (recettes, devis, synthèse) : saison, montants, justificatifs PDF privés. */
class Treasury
{
    public const DISK = 'local';   // storage/app/private

    public static function season(Request $request): string
    {
        return CommitteeReport::isValid($request->query('saison')) ? $request->query('saison') : Membership::currentSeason();
    }

    /** [1er septembre, 31 août] */
    public static function range(string $season): array
    {
        return [substr($season, 0, 4) . '-09-01', substr($season, 5, 4) . '-08-31'];
    }

    /** Saisons proposées : de la plus ancienne date trouvée à la saison en cours. */
    public static function seasons(string $current, ?string $minDate = null): Collection
    {
        $list = collect([$current, Membership::currentSeason()]);
        if ($minDate) {
            $start = (int) substr(Spending::seasonOf(Carbon::parse($minDate)), 0, 4);
            foreach (range($start, (int) substr(Membership::currentSeason(), 0, 4)) as $y) {
                $list->push($y . '-' . ($y + 1));
            }
        }

        return $list->unique()->sortDesc()->values();
    }

    public static function months(string $season): array
    {
        $out = [];
        for ($d = Carbon::parse(substr($season, 0, 4) . '-09-01'); $d->lte(Carbon::parse(substr($season, 5, 4) . '-08-01')); $d->addMonth()) {
            $out[$d->format('Y-m')] = ucfirst($d->locale('fr')->translatedFormat('F Y'));
        }

        return $out;
    }

    /** « 45 », « 45,90 » → centimes (> 0), sinon erreur sur le champ. */
    public static function cents(string $value, string $field = 'amount'): int
    {
        $cents = (int) round((float) str_replace(',', '.', $value) * 100);
        if ($cents <= 0) {
            throw ValidationException::withMessages([$field => 'Le montant doit être supérieur à 0.']);
        }

        return $cents;
    }

    public static function money(?int $cents): string
    {
        return Spending::money($cents);
    }

    /** Règles de validation des justificatifs PDF. */
    public static function fileRules(): array
    {
        return [
            'files' => ['nullable', 'array', 'max:5'],
            'files.*' => ['file', 'max:10240', 'mimes:pdf', 'mimetypes:application/pdf'],
        ];
    }

    public static function fileMessages(): array
    {
        return [
            'amount.regex' => 'Montant : en euros, par ex. 45 ou 45,90.',
            'files.*.mimes' => 'Justificatifs : PDF uniquement.',
            'files.*.mimetypes' => 'Justificatifs : PDF uniquement.',
            'files.*.max' => 'Un justificatif ne doit pas dépasser 10 Mo.',
            'files.max' => '5 justificatifs au plus à la fois.',
        ];
    }

    public static function storeFiles(Request $request, string $type, int $id): void
    {
        foreach ((array) $request->file('files', []) as $upload) {
            // Nom aléatoire, dossier privé : jamais d'adresse publique
            $path = $upload->storeAs("treasury/{$type}/{$id}", Str::random(40) . '.pdf', self::DISK);
            TreasuryFile::create(['subject_type' => $type, 'subject_id' => $id, 'path' => $path,
                'original_name' => mb_substr($upload->getClientOriginalName(), 0, 200), 'size' => $upload->getSize(), 'uploaded_by' => $request->user()->id]);
            TreasuryLog::add($type, $id, 'file_add', $upload->getClientOriginalName());
        }
    }

    public static function fileResponse(TreasuryFile $file, string $type, int $id): StreamedResponse
    {
        abort_unless($file->subject_type === $type && $file->subject_id === $id && Storage::disk(self::DISK)->exists($file->path), 404);
        TreasuryLog::add($type, $id, 'file_open', $file->original_name);

        return Storage::disk(self::DISK)->response($file->path, Str::slug(pathinfo($file->original_name, PATHINFO_FILENAME)) . '.pdf', [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public static function deleteFiles(Collection $files): void
    {
        foreach ($files as $file) {
            Storage::disk(self::DISK)->delete($file->path);
            $file->delete();
        }
    }

    /**
     * Cotisations des adhérents encaissées sur la saison : un seul total, sans aucun nom ni détail par adhérent.
     * (règlements marqués encaissés des adhésions de la saison, abandons compris : l'argent est reçu).
     */
    public static function membershipCashed(string $season): int
    {
        return (int) MembershipPayment::where('is_cashed', true)
            ->whereHas('membership', fn ($q) => $q->where('season', $season))
            ->sum('amount_cents');
    }

    /** Fichier CSV (séparateur ;, UTF-8 avec BOM). */
    public static function csv(array $header, iterable $rows, string $filename)
    {
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $header, ';');
        foreach ($rows as $row) {
            fputcsv($out, $row, ';');
        }
        rewind($out);

        return response(stream_get_contents($out), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
