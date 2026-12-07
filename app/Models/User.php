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

    /** All complaints the user has filed (shown as the sidebar badge). */
    public function complaintCount(): int
    {
        return $this->complaints()->count();
    }

    /** First letters of the first two words of the name, e.g. "Maria Clara Santos" -> "MC". */
    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    }
}
