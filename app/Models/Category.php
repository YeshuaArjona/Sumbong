<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $table = 'category';
    protected $primaryKey = 'category_Code';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['category_Code', 'category_Name'];

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'category_Code', 'category_Code');
    }
}
