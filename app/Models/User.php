<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public const ROLE_RESIDENT = 'resident';
    public const ROLE_ADMIN    = 'admin';

    public const STATUS_ACTIVE    = 'Active';
    public const STATUS_SUSPENDED = 'Suspended';

    protected $table = 'users';
    protected $primaryKey = 'userID';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    // The user table has no remember_token column.
    protected $rememberTokenName = '';

    // 'role' and 'account_status' are intentionally NOT fillable.
    protected $fillable = [
        'userID', 'name', 'birthdate', 'email', 'password', 'contactNo', 'address',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'birthdate'       => 'date',
            'date_registered' => 'datetime',
            'password'        => 'hashed',
        ];
    }

    /** Only registered residents (admin accounts are left out of User Management). */
    public function scopeResidents(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('role'), self::ROLE_RESIDENT);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'userID', 'userID');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isSuspended(): bool
    {
        return $this->account_status === self::STATUS_SUSPENDED;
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