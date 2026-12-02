<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    protected $guarded = [];

    public const ACTIONS = [
        'login' => ['Login', 'sky'],
        'logout' => ['Logout', 'slate'],
        'create' => ['Tambah', 'emerald'],
        'update' => ['Ubah', 'amber'],
        'delete' => ['Hapus', 'rose'],
        'approve' => ['Setuju', 'indigo'],
        'reject' => ['Tolak', 'rose'],
        'import' => ['Import', 'violet'],
        'other' => ['Lainnya', 'slate'],
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $action, string $description, ?Model $subject = null): void
    {
        try {
            static::create([
                'user_id' => auth()->id(),
                'action' => $action,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'description' => mb_substr($description, 0, 250),
                'ip_address' => request()?->ip(),
            ]);
        } catch (\Throwable) {
            // pencatatan log tidak boleh mengganggu proses utama
        }
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action][0] ?? ucfirst($this->action);
    }

    public function actionColor(): string
    {
        return self::ACTIONS[$this->action][1] ?? 'slate';
    }
}
