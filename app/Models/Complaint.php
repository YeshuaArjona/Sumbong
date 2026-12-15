<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Complaint extends Model
{
    public const STATUSES = ['Submitted','Under Review','Approved','Action in Progress','Resolved'];

    /**
     * Admin labels -> the real values of the `status` enum.
     * The database enum is never changed, so the citizen side keeps working.
     */
    public const STATUS_GROUPS = [
        'Pending'  => ['Submitted', 'Under Review'],
        'Assigned' => ['Approved'],
        'Ongoing'  => ['Action in Progress'],
        'Resolved' => ['Resolved'],
    ];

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

    /** Real statuses behind an admin label, e.g. 'Pending' => ['Submitted', 'Under Review']. */
    public static function statusesIn(string $group): array
    {
        return self::STATUS_GROUPS[$group] ?? [];
    }

    /** Only complaints in one admin group, e.g. Complaint::inStatusGroup('Pending'). */
    public function scopeInStatusGroup(Builder $query, string $group): Builder
    {
        return $query->whereIn($this->qualifyColumn('status'), self::statusesIn($group));
    }

    /** Only complaints submitted between two moments (inclusive). */
    public function scopeSubmittedBetween(Builder $query, CarbonInterface $from, CarbonInterface $to): Builder
    {
        return $query->whereBetween($this->qualifyColumn('date_submit'), [$from, $to]);
    }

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