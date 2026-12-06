<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attachment extends Model
{
    protected $table = 'attachment';
    protected $primaryKey = 'attachment_Code';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['attachment_Code', 'complaintID', 'attachment_Name', 'attachment_Path', 'uploaded_at'];

    protected $casts = ['uploaded_at' => 'datetime'];

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class, 'complaintID', 'complaintID');
    }
}
