<?php

namespace App\Models;

use App\Support\CoachHr;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demande de congé d'un salarié (coach suivi par le module RH), d'après le formulaire papier du club.
 * Le président seul approuve ou rejette. Visible au comité par les comptes « Accès RH » (et l'admin).
 */
class LeaveRequest extends Model
{
    public const DISK = 'local';   // storage/app/private

    /** type => [libellé, icône, justificatif demandé] — cases du formulaire du club, complétées selon la CCNS. */
    public const TYPES = [
        'annuel' => ['Congé annuel (congés payés)', 'fa-umbrella-beach', false],
        'maladie' => ['Congé maladie (arrêt de travail)', 'fa-briefcase-medical', false],
        'non_paye' => ['Congé non payé', 'fa-wallet', true],
        'personnel' => ['Congé personnel', 'fa-user', true],
        'mariage' => ['Mariage / PACS', 'fa-ring', true],
        'deces' => ['Décès (sépulture)', 'fa-dove', true],
        'parental' => ['Congé maternité ou paternité', 'fa-baby', true],
        'autre' => ['Autre (à préciser)', 'fa-ellipsis', true],
    ];

    public const STATUSES = [
        'en_attente' => ['En attente', 'warning'],
        'approuvee' => ['Demande approuvée', 'success'],
        'rejetee' => ['Demande rejetée', 'danger'],
    ];

    protected $fillable = ['user_id', 'type', 'other_label', 'starts_on', 'ends_on', 'days', 'reason', 'status', 'decided_by', 'decided_at', 'decision_comment'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'decided_at' => 'datetime', 'days' => 'integer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function files(): HasMany
    {
        return $this->hasMany(LeaveRequestFile::class)->orderBy('id');
    }

    // ------------------------------------------------------------ libellés

    public function getTypeLabelAttribute(): string
    {
        $label = self::TYPES[$this->type][0] ?? $this->type;

        return $this->type === 'autre' && $this->other_label ? 'Autre : ' . $this->other_label : $label;
    }

    public function getTypeIconAttribute(): string
    {
        return self::TYPES[$this->type][1] ?? 'fa-calendar';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function getStatusColorAttribute(): string
    {
        return self::STATUSES[$this->status][1] ?? 'secondary';
    }

    public function getPeriodLabelAttribute(): string
    {
        return $this->starts_on->equalTo($this->ends_on)
            ? 'le ' . $this->starts_on->translatedFormat('l j F Y')
            : 'du ' . $this->starts_on->translatedFormat('j F Y') . ' au ' . $this->ends_on->translatedFormat('j F Y');
    }

    public function isPending(): bool
    {
        return $this->status === 'en_attente';
    }

    /** Justificatif demandé (tous les congés sauf maladie et congé annuel) et aucun fichier joint. */
    public function proofMissing(): bool
    {
        return (self::TYPES[$this->type][2] ?? false) && ! ($this->files_count ?? $this->files()->count());
    }

    /** Demande faite moins de 2 jours avant le début (règle du formulaire pour le justificatif). */
    public function isLate(): bool
    {
        return (self::TYPES[$this->type][2] ?? false)
            && ($this->created_at ?? now())->copy()->startOfDay()->diffInDays($this->starts_on, false) < 2;
    }

    // ------------------------------------------------------------ calculs

    /** Jours ouvrables (lundi → samedi), jours fériés exclus. */
    public static function workingDays(\Carbon\CarbonInterface $from, \Carbon\CarbonInterface $to): int
    {
        $n = 0;
        $holidays = [];
        for ($d = $from->copy()->startOfDay(); $d->lte($to); $d->addDay()) {
            $holidays[$d->year] ??= CoachHr::holidays($d->year);
            if (! $d->isSunday() && ! isset($holidays[$d->year][$d->toDateString()])) {
                $n++;
            }
        }

        return $n;
    }

    /** Saison du club « AAAA-AAAA » (1er septembre → 31 août) d'une date. */
    public static function seasonOf(\Carbon\CarbonInterface $date): string
    {
        $y = $date->month >= 9 ? $date->year : $date->year - 1;

        return $y . '-' . ($y + 1);
    }

    /** [1er septembre, 31 août] */
    public static function seasonRange(string $season): array
    {
        $y = (int) substr($season, 0, 4);

        return [Carbon::create($y, 9, 1)->startOfDay(), Carbon::create($y + 1, 8, 31)->endOfDay()];
    }

    /** Demandes qui touchent la période (pour le calendrier et la semaine des heures). */
    public function scopeOverlapping($query, \Carbon\CarbonInterface $from, \Carbon\CarbonInterface $to)
    {
        return $query->whereDate('starts_on', '<=', $to->toDateString())->whereDate('ends_on', '>=', $from->toDateString());
    }

    // ------------------------------------------------------------ droits

    /** Le président (fonction « Président·e » au comité directeur, compte actif) : seul à répondre. */
    public static function isPresident(?User $user): bool
    {
        return $user && $user->status === 'active'
            && CommitteeMember::where('user_id', $user->id)->where('function', 'president')->exists();
    }

    /** @return Collection<User> */
    public static function presidents(): Collection
    {
        return User::whereIn('id', CommitteeMember::where('function', 'president')->pluck('user_id'))->where('status', 'active')->get();
    }

    // ------------------------------------------------------------ justificatifs

    public static function fileRules(): array
    {
        return [
            'files' => ['nullable', 'array', 'max:5'],
            'files.*' => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png'],
        ];
    }

    public static function fileMessages(): array
    {
        return [
            'files.*.mimes' => 'Justificatif : PDF, JPG ou PNG uniquement.',
            'files.*.mimetypes' => 'Justificatif : PDF, JPG ou PNG uniquement.',
            'files.*.max' => 'Un justificatif ne doit pas dépasser 10 Mo.',
            'files.max' => '5 justificatifs au plus à la fois.',
        ];
    }

    public function storeFiles(Request $request): int
    {
        $n = 0;
        foreach ((array) $request->file('files', []) as $upload) {
            $ext = strtolower($upload->getClientOriginalExtension()) === 'pdf' ? 'pdf' : ($upload->extension() ?: 'jpg');
            // Nom aléatoire, dossier privé : jamais d'adresse publique
            $path = $upload->storeAs("hr/leaves/{$this->id}", Str::random(40) . '.' . $ext, self::DISK);
            $this->files()->create(['path' => $path, 'original_name' => mb_substr($upload->getClientOriginalName(), 0, 200),
                'size' => $upload->getSize(), 'uploaded_by' => $request->user()->id]);
            $n++;
        }

        return $n;
    }

    public function fileResponse(LeaveRequestFile $file)
    {
        abort_unless($file->leave_request_id === $this->id && Storage::disk(self::DISK)->exists($file->path), 404);
        $ext = pathinfo($file->path, PATHINFO_EXTENSION);
        $mime = ['pdf' => 'application/pdf', 'png' => 'image/png'][$ext] ?? 'image/jpeg';

        return Storage::disk(self::DISK)->response($file->path, Str::slug(pathinfo($file->original_name, PATHINFO_FILENAME)) . '.' . $ext, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    protected static function booted(): void
    {
        static::deleting(function (LeaveRequest $leave) {
            foreach ($leave->files as $file) {
                Storage::disk(self::DISK)->delete($file->path);
            }
        });
    }
}
