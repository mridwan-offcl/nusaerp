<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollRun extends Model
{
    protected $guarded = [];

    public const STATUSES = ['draft' => ['Draft', 'slate'], 'approved' => ['Disetujui', 'indigo'], 'paid' => ['Dibayar', 'emerald']];

    protected function casts(): array
    {
        return ['pay_date' => 'date', 'total_gross' => 'float', 'total_deduction' => 'float', 'total_net' => 'float'];
    }

    public function payslips()
    {
        return $this->hasMany(Payslip::class);
    }

    public function paidFrom()
    {
        return $this->belongsTo(Account::class, 'paid_from_account_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0];
    }

    public function statusColor(): string
    {
        return self::STATUSES[$this->status][1];
    }

    public function periodLabel(): string
    {
        return tgl($this->period.'-01', 'F Y');
    }
}
