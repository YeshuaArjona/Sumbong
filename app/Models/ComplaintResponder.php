<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class ComplaintResponder extends Pivot
{

    public const STATUSES = ['Assigned', 'Accepted', 'Active', 'Completed', 'Cancelled'];
    public const ROLES = ['Lead', 'Support'];
    protected $table = 'complaint_responder';
    public $incrementing = false;
    public $timestamps = false;

    protected $casts = [
        'assigned_at' => 'datetime',
        'active_lock' => 'integer',
    ];

    public static function lockFor(string $status): int
    {
        return in_array($status, ['Assigned', 'Accepted', 'Active'], true) ? 1 : 0;
    }
}
