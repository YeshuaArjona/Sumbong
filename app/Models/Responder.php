<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Responder extends Model
{
    protected $table = 'responders';
    protected $primaryKey = 'responderID';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['responderID', 'department_Code', 'responder_Name', 'position', 'contactNo'];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_Code', 'department_Code');
    }

    public function complaints(): BelongsToMany
    {
        return $this->belongsToMany(
            Complaint::class,
            'complaint_responder',
            'responderID',
            'complaintID',
            'responderID',
            'complaintID'
        )->using(ComplaintResponder::class)
         ->withPivot(['role', 'assigned_at', 'assignment_status', 'active_lock']);
    }
}
