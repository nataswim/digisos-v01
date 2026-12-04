<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Fiche publique d'un nageur du ranking : photo et lien externe (ajoutés par l'admin). */
class ClubRankingProfile extends Model
{
    /** Libellé du bouton quand l'admin n'en a pas choisi. */
    public const DEFAULT_LABEL = 'En savoir plus';

    protected $fillable = ['swimmer_key', 'last_name', 'first_name', 'birth_year', 'photo_path', 'link_url', 'link_label'];

    protected $casts = ['birth_year' => 'integer'];

    public static function keyFor(string $last, string $first, ?int $year): string
    {
        return ClubRanking::normalize($last) . '|' . ClubRanking::normalize($first) . '|' . $year;
    }

    public static function findFor(string $last, string $first, ?int $year): ?self
    {
        return self::where('swimmer_key', self::keyFor($last, $first, $year))->first();
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? asset('storage/' . $this->photo_path) : null;
    }

    /**
     * Bouton de la fiche : le lien du nageur (libellé choisi, sinon « En savoir plus »),
     * à défaut le lien général décidé par l'admin. @return array{url: string, label: string}|null
     */
    public static function linkFor(?self $profile): ?array
    {
        if ($profile && $profile->link_url) {
            return ['url' => $profile->link_url, 'label' => $profile->link_label ?: (Setting::get('ranking_link_label') ?: self::DEFAULT_LABEL)];
        }
        $url = Setting::get('ranking_link_url');

        return $url ? ['url' => $url, 'label' => Setting::get('ranking_link_label') ?: self::DEFAULT_LABEL] : null;
    }

    public function deletePhoto(): void
    {
        if ($this->photo_path) {
            Storage::disk('public')->delete($this->photo_path);
            $this->photo_path = null;
        }
    }
}
