<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;

/** Mencatat otomatis tambah / ubah / hapus data ke log aktivitas. */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(fn ($m) => ActivityLog::record('create', "Menambah {$m->logLabel()}: {$m->logName()}", $m));
        static::updated(function ($m) {
            $changes = array_diff(array_keys($m->getChanges()), ['updated_at', 'remember_token', 'last_login_at']);
            if ($changes) {
                ActivityLog::record('update', "Mengubah {$m->logLabel()}: {$m->logName()}", $m);
            }
        });
        static::deleted(fn ($m) => ActivityLog::record('delete', "Menghapus {$m->logLabel()}: {$m->logName()}", $m));
    }

    public function logLabel(): string
    {
        return property_exists($this, 'logLabelText') ? $this->logLabelText : strtolower(class_basename($this));
    }

    public function logName(): string
    {
        return (string) ($this->name ?? $this->getKey());
    }
}
