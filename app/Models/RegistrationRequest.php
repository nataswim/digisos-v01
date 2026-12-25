<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Dossier d'inscription en ligne. Lien secret (token) pour le reprendre. Statuts suivis par le secrétariat.
 * Voir App\Support\Registration pour les étapes, le questionnaire de santé et la fiche sanitaire.
 */
class RegistrationRequest extends Model
{
    public const DISK = 'local';

    /** [libellé, couleur Bootstrap] */
    public const STATUSES = [
        'brouillon' => ['Brouillon', 'secondary'],
        'envoye' => ['Envoyé en ligne', 'primary'],
        'papier_recu' => ['Papier signé reçu', 'info'],
        'pieces_manquantes' => ['Pièces manquantes', 'warning'],
        'complet' => ['Complet', 'success'],
        'importe' => ['Enregistré dans les adhérents', 'dark'],
        'abandon' => ['Abandon', 'light'],
    ];

    protected $fillable = [
        'reference', 'token', 'season', 'status', 'contact_email', 'household', 'authorizations', 'payment', 'user_id',
        'submitted_at', 'paper_received_at', 'imported_at', 'handled_by', 'notes',
    ];

    protected $casts = [
        'household' => 'array', 'authorizations' => 'array', 'payment' => 'array',
        'submitted_at' => 'datetime', 'paper_received_at' => 'datetime', 'imported_at' => 'datetime',
    ];

    public function swimmers(): HasMany
    {
        return $this->hasMany(RegistrationSwimmer::class)->orderBy('position')->orderBy('id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(RegistrationFile::class)->orderBy('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function open(string $season, ?User $user = null): self
    {
        $year = substr($season, 0, 4);
        $n = self::where('season', $season)->count() + 1;
        do {
            $reference = 'INS-' . $year . '-' . str_pad((string) $n++, 4, '0', STR_PAD_LEFT);
        } while (self::where('reference', $reference)->exists());

        return self::create(['reference' => $reference, 'token' => Str::random(48), 'season' => $season, 'status' => 'brouillon',
            'user_id' => $user?->id, 'contact_email' => $user?->email, 'household' => [], 'authorizations' => [], 'payment' => []]);
    }

    public function h(string $key, $default = null)
    {
        return data_get($this->household, $key, $default);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function getStatusColorAttribute(): string
    {
        return self::STATUSES[$this->status][1] ?? 'secondary';
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['brouillon', 'envoye', 'pieces_manquantes'], true);
    }

    protected static function booted(): void
    {
        static::deleting(function (RegistrationRequest $r) {
            Storage::disk(self::DISK)->deleteDirectory('registrations/' . $r->id);
        });
    }
}
