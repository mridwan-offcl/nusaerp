<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    protected $table = 'notifications_app';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    /** Kirim notifikasi ke semua pengguna aktif yang punya permission tertentu (kecuali pengirim). */
    public static function toPermission(string $permission, string $title, ?string $body = null, ?string $url = null, string $type = 'info'): void
    {
        try {
            $users = User::where('is_active', true)->get()->filter(fn ($u) => $u->hasPermission($permission) && $u->id !== auth()->id());
            foreach ($users as $u) {
                static::create(['user_id' => $u->id, 'type' => $type, 'title' => $title, 'body' => $body, 'url' => $url]);
            }
        } catch (\Throwable) {
        }
    }

    public static function toUser(?int $userId, string $title, ?string $body = null, ?string $url = null, string $type = 'info'): void
    {
        if (! $userId || $userId === auth()->id()) {
            return;
        }
        try {
            static::create(['user_id' => $userId, 'type' => $type, 'title' => $title, 'body' => $body, 'url' => $url]);
        } catch (\Throwable) {
        }
    }
}
