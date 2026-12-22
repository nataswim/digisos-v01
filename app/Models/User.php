<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasOne;      // <-- AJOUT
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'password', 'username', 'first_name', 'last_name',
        'role_id', 'avatar', 'bio', 'phone', 'date_of_birth', 'status',
        'last_login_at', 'last_login_ip', 'login_count', 'preferences',
        'locale', 'timezone',
    ];

    protected $hidden = [
        'password', 'remember_token', 'calendar_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
        'date_of_birth'     => 'date',
        'last_login_at'     => 'datetime',
        'preferences'       => 'array',
    ];

    protected $attributes = [
        'status'      => 'active',
        'locale'      => 'fr',
        'timezone'    => 'Europe/Paris',
        'login_count' => 0,
    ];

    // -------------------------------------------------------------------------
    // Relations existantes — inchangées
    // -------------------------------------------------------------------------

    /** « Prénom Nom », sinon le nom du compte. */
    public function getDisplayNameAttribute(): string
    {
        return trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? '')) ?: (string) $this->name;
    }

    /** Accès à l'espace comité directeur (donné par un administrateur). */
    public function committeeMembership(): HasOne
    {
        return $this->hasOne(CommitteeMember::class);
    }

    /** Administrateur ou membre du comité directeur, compte actif. */
    public function canViewCommittee(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        return $this->hasRole('admin') || $this->committeeMembership()->exists();
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'created_by');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class, 'created_by');
    }

    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class, 'created_by');
    }

    
    // -------------------------------------------------------------------------
    // AJOUT — Relation fiche utilisateur enrichie (One-to-One)
    // -------------------------------------------------------------------------

    /**
     * Fiche de profil enrichi de l'utilisateur.
     * Créée automatiquement par l'admin depuis UserProfileController.
     */
    public function userProfile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    // -------------------------------------------------------------------------
    // Méthodes métier existantes — inchangées
    // -------------------------------------------------------------------------

    /** Téléphones / navigateurs abonnés aux notifications de l'application. */
    public function pushSubscriptions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    /** Choix des notifications reçues (toutes cochées par défaut). @return array<string, bool> */
    public function pushPreferences(): array
    {
        $saved = (array) (($this->preferences ?? [])['push'] ?? []);
        $out = [];
        foreach (array_keys(\App\Services\WebPush\WebPush::TYPES) as $type) {
            $out[$type] = (bool) ($saved[$type] ?? true);
        }

        return $out;
    }

    public function wantsPush(string $type): bool
    {
        return $this->pushPreferences()[$type] ?? false;
    }

    /** Nageurs du planning suivis par ce compte (famille), avec le lien (Mère, Père, Nageur…). */
    public function planningSwimmers(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(PlanningSwimmer::class, 'planning_swimmer_user')->withPivot('relation')->withTimestamps();
    }

    /** Fiches adhérent sans fiche nageur rattachées à ce compte. */
    public function members(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'member_user')->withPivot('relation')->withTimestamps();
    }

    public function hasRole(string $roleSlug): bool
    {
        if (! $this->role) {
            return false;
        }

        return $this->role->slug === $roleSlug;
    }
}