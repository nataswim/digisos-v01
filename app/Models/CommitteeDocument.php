<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Document privé du comité (statuts, PV d'AG, conventions…), téléchargeable par le comité seulement. */
class CommitteeDocument extends Model
{
    public const FOLDERS = ['Statuts et règlements', "Assemblées générales", 'Comptes rendus', 'Conventions et contrats', 'Assurances', 'Subventions', 'Partenaires', 'Divers'];

    public const EXTENSIONS = ['pdf', 'doc', 'docx', 'odt', 'xls', 'xlsx', 'ods', 'ppt', 'pptx', 'odp', 'txt', 'csv', 'jpg', 'jpeg', 'png'];

    protected $fillable = ['folder', 'title', 'path', 'original_name', 'mime', 'size', 'uploaded_by'];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getSizeLabelAttribute(): string
    {
        return $this->size >= 1048576 ? number_format($this->size / 1048576, 1, ',', ' ') . ' Mo' : max(1, (int) round($this->size / 1024)) . ' Ko';
    }
}
