<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use LogsActivity;

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret'];

    protected string $logLabelText = 'pengguna';

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'two_factor_enabled' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'last_login_at' => 'datetime',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function hasPermission(string $permission): bool
    {
        $allowed = config('permissions.matrix.'.$this->role, []);

        return in_array('*', $allowed, true) || in_array($permission, $allowed, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function roleLabel(): string
    {
        return config("permissions.roles.{$this->role}.label", ucfirst($this->role));
    }

    public function roleColor(): string
    {
        return config("permissions.roles.{$this->role}.color", 'slate');
    }

    public function avatarUrl(): ?string
    {
        return upload_url($this->avatar);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));

        return mb_strtoupper(mb_substr($parts[0] ?? '?', 0, 1).mb_substr($parts[1] ?? '', 0, 1));
    }
}
