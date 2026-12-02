<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use LogsActivity;

    protected $guarded = [];

    protected string $logLabelText = 'karyawan';

    public const STATUSES = ['permanent' => ['Tetap', 'emerald'], 'contract' => ['Kontrak', 'sky'], 'probation' => ['Percobaan', 'amber'], 'resigned' => ['Keluar', 'slate']];

    public const MARITAL = ['TK0' => 'TK/0', 'K0' => 'K/0', 'K1' => 'K/1', 'K2' => 'K/2', 'K3' => 'K/3'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date', 'join_date' => 'date', 'end_date' => 'date', 'is_active' => 'boolean',
            'basic_salary' => 'float', 'allowance_transport' => 'float', 'allowance_meal' => 'float', 'allowance_other' => 'float',
        ];
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    public function user()
    {
        return $this->hasOne(User::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaves()
    {
        return $this->hasMany(Leave::class);
    }

    public function payslips()
    {
        return $this->hasMany(Payslip::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? $this->status;
    }

    public function statusColor(): string
    {
        return self::STATUSES[$this->status][1] ?? 'slate';
    }

    public function allowanceTotal(): float
    {
        return $this->allowance_transport + $this->allowance_meal + $this->allowance_other;
    }

    public function initials(): string
    {
        $p = preg_split('/\s+/', trim($this->name));

        return mb_strtoupper(mb_substr($p[0] ?? '?', 0, 1).mb_substr($p[1] ?? '', 0, 1));
    }

    public function photoUrl(): ?string
    {
        return upload_url($this->photo);
    }

    /** Sisa jatah cuti tahunan pada tahun berjalan. */
    public function leaveBalance(?int $year = null): int
    {
        $year ??= (int) date('Y');
        $used = (int) $this->leaves()->where('type', 'annual')->where('status', 'approved')->whereYear('from_date', $year)->sum('days');

        return max(0, $this->leave_quota - $used);
    }
}
