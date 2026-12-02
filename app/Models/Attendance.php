<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $guarded = [];

    public const STATUSES = [
        'present' => ['Hadir', 'emerald'], 'late' => ['Terlambat', 'amber'], 'leave' => ['Cuti', 'sky'],
        'sick' => ['Sakit', 'violet'], 'permit' => ['Izin', 'indigo'], 'absent' => ['Alpa', 'rose'], 'off' => ['Libur', 'slate'],
    ];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function statusColor(): string
    {
        return self::STATUSES[$this->status][1] ?? 'slate';
    }
}
