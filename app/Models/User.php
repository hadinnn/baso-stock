<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public const ROLE_OWNER = 'owner';
    public const ROLE_PIC = 'pic';

    protected $fillable = [
        'name', 'username', 'email', 'password', 'role', 'branch_id', 'permissions',
        'is_active', 'must_change_password', 'created_by',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'permissions' => 'array',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    public function isPic(): bool
    {
        return $this->role === self::ROLE_PIC;
    }

    public function roleLabel(): string
    {
        return ['owner' => 'Owner', 'pic' => 'PIC'][$this->role] ?? ucfirst($this->role);
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }
}
