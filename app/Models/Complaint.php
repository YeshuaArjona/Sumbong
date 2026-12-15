<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Complaint extends Model
{
    public const STATUSES = ['Submitted','Under Review','Approved','Action in Progress','Resolved'];

    protected $table = 'complaint';
    protected $primaryKey = 'complaintID';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'complaintID', 'userID', 'category_Code', 'description', 'resolution',
        'date_submit', 'date_resolved', 'status', 'location', 'landmark', 'rating',
    ];

    protected $casts = [
        'date_submit'   => 'datetime',
        'date_resolved' => 'datetime',
        'rating'        => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'userID', 'userID');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_Code', 'category_Code');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'complaintID', 'complaintID');
    }

    public function responders(): BelongsToMany
    {
        return $this->belongsToMany(
            Responder::class,
            'complaint_responder',
            'complaintID',
            'responderID',
            'complaintID',
            'responderID'
        )->using(ComplaintResponder::class)
         ->withPivot(['role', 'assigned_at', 'assignment_status', 'active_lock']);
    }
}
