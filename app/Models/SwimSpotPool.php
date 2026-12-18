<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un bassin d'un lieu « Où nager ». */
class SwimSpotPool extends Model
{
    public const KINDS = [
        'sportif' => 'Bassin sportif', 'ludique' => 'Bassin ludique', 'apprentissage' => 'Bassin d\'apprentissage',
        'mixte' => 'Bassin mixte', 'plongee' => 'Fosse / plongée', 'eau_libre' => 'Zone de baignade', 'autre' => 'Autre',
    ];

    public const SETTINGS = ['interieur' => 'Intérieur', 'exterieur' => 'Extérieur', 'decouvrable' => 'Découvrable'];

    protected $fillable = [
        'swim_spot_id', 'name', 'kind', 'setting', 'length', 'width', 'lanes', 'depth_min', 'depth_max', 'temperature', 'notes', 'data_es_id', 'sort_order',
    ];

    protected $casts = [
        'length' => 'float', 'width' => 'float', 'depth_min' => 'float', 'depth_max' => 'float', 'lanes' => 'integer', 'temperature' => 'integer',
    ];

    public function spot(): BelongsTo
    {
        return $this->belongsTo(SwimSpot::class, 'swim_spot_id');
    }

    public static function num(?float $v): string
    {
        return $v === null ? '' : rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',');
    }

    public function getSizeLabelAttribute(): string
    {
        if (! $this->length) {
            return '—';
        }

        return self::num($this->length) . ' m' . ($this->width ? ' × ' . self::num($this->width) . ' m' : '');
    }

    public function getDepthLabelAttribute(): string
    {
        if ($this->depth_min === null && $this->depth_max === null) {
            return '—';
        }
        if ($this->depth_min !== null && $this->depth_max !== null && $this->depth_min != $this->depth_max) {
            return self::num($this->depth_min) . ' à ' . self::num($this->depth_max) . ' m';
        }

        return self::num($this->depth_max ?? $this->depth_min) . ' m';
    }
}
