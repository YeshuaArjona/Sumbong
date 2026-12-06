<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    protected $table = 'department';
    protected $primaryKey = 'department_Code';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['department_Code', 'department_Name'];

    public function responders(): HasMany
    {
        return $this->hasMany(Responder::class, 'department_Code', 'department_Code');
    }
}
