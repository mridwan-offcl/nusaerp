<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoginLog extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['success' => 'boolean'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function record(?User $user, ?string $email, bool $success, ?string $reason = null): void
    {
        try {
            static::create([
                'user_id' => $user?->id, 'email' => $email, 'success' => $success, 'reason' => $reason,
                'ip_address' => request()?->ip(), 'user_agent' => mb_substr((string) request()?->userAgent(), 0, 250),
            ]);
        } catch (\Throwable) {
        }
    }
}
