<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class ComplaintResponderController extends Pivot
{
    protected $table = 'complaint_responder';
    public $incrementing = false;
    public $timestamps = false;

    public const ROLES = ['Lead', 'Support'];
    public const STATUSES = ['Submitted','Under Review','Approved','Action in Progress','Resolved'];
    public const ACTIVE_STATUSES = ['Assigned', 'Accepted'];

    protected $fillable = [
        'complaintID', 'responderID', 'role', 'assigned_at', 'assignment_status', 'active_lock',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'active_lock' => 'integer',
    ];

    /** active_lock follows the status: 1 while Assigned/Accepted, 0 once Completed/Cancelled. */
    public static function lockFor(string $status): int
    {
        return in_array($status, self::ACTIVE_STATUSES, true) ? 1 : 0;
    }

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class, 'complaintID', 'complaintID');
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(Responder::class, 'responderID', 'responderID');
    }
}