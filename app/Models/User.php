<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';
    protected $primaryKey = 'userID';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    // The user table has no remember_token column.
    protected $rememberTokenName = '';

    protected $fillable = [
        'userID', 'name', 'birthdate', 'email', 'password', 'contactNo', 'address',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'birthdate' => 'date',
            'password'  => 'hashed',
        ];
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'userID', 'userID');
    }
}
