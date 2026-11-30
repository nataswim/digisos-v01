<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Réunion du comité directeur : ordre du jour, présences et pouvoirs, compte rendu. */
class CommitteeMeeting extends Model
{
    public const STATUSES = ['planned' => 'Prévue', 'held' => 'Tenue', 'cancelled' => 'Annulée'];

    public const ATTENDANCE = ['present' => 'Présent', 'absent' => 'Absent', 'excuse' => 'Excusé'];

    protected $fillable = ['title', 'starts_at', 'location', 'visio_url', 'status', 'minutes', 'minutes_status', 'minutes_validated_at', 'created_by'];

    protected $casts = ['starts_at' => 'datetime', 'minutes_validated_at' => 'datetime'];

    public function agendaItems(): HasMany
    {
        return $this->hasMany(CommitteeAgendaItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(CommitteeMeetingAttendance::class);
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(CommitteeDecision::class)->orderBy('id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(CommitteeTask::class)->orderBy('id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeUpcoming(Builder $q): Builder
    {
        return $q->where('status', 'planned')->where('starts_at', '>=', now()->subHours(3))->orderBy('starts_at');
    }

    /**
     * Quorum : présents + pouvoirs reçus par des présents > moitié des membres du comité (règle courante des statuts ;
     * à adapter dans config/club.php → committee_quorum si les statuts du club disent autre chose).
     */
    public function quorum(): array
    {
        $members = CommitteeMember::activeUsers()->pluck('id');
        $atts = $this->attendances->whereIn('user_id', $members);
        $present = $atts->where('status', 'present')->pluck('user_id');
        $proxies = $atts->where('status', '!=', 'present')->whereNotNull('proxy_user_id')->whereIn('proxy_user_id', $present)->count();
        $needed = (int) floor($members->count() * (float) config('club.committee_quorum', 0.5)) + 1;

        return [
            'members' => $members->count(), 'present' => $present->count(), 'proxies' => $proxies,
            'voices' => $present->count() + $proxies, 'needed' => $members->isEmpty() ? 0 : $needed,
            'reached' => $members->isNotEmpty() && $present->count() + $proxies >= $needed,
            'answered' => $atts->count(),
        ];
    }
}
