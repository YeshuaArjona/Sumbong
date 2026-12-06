<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class ComplaintResponder extends Pivot
{
    protected $table = 'complaint_responder';
    public $incrementing = false;
    public $timestamps = false;

    protected $casts = [
        'assigned_at' => 'datetime',
        'active_lock' => 'integer',
    ];
}
