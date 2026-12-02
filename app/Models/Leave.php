<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Leave extends Model
{
    protected $guarded = [];

    public const TYPES = ['annual' => 'Cuti Tahunan', 'sick' => 'Sakit', 'permit' => 'Izin', 'maternity' => 'Cuti Melahirkan', 'unpaid' => 'Cuti Tanpa Gaji'];

    public const STATUSES = ['pending' => ['Menunggu', 'amber'], 'approved' => ['Disetujui', 'emerald'], 'rejected' => ['Ditolak', 'rose'], 'cancelled' => ['Dibatalkan', 'slate']];

    protected function casts(): array
    {
        return ['from_date' => 'date', 'to_date' => 'date'];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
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
