<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Justificatif d'une demande de congé (PDF ou photo), disque privé, jamais public. */
class LeaveRequestFile extends Model
{
    protected $fillable = ['leave_request_id', 'path', 'original_name', 'size', 'uploaded_by'];

    public function leaveRequest(): BelongsTo
    {
        return $this->belongsTo(LeaveRequest::class);
    }
}
