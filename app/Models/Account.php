<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    use LogsActivity;

    protected $guarded = [];

    protected string $logLabelText = 'akun';

    public const TYPES = [
        'asset' => ['Aset', 'sky', 'debit'],
        'liability' => ['Kewajiban', 'amber', 'credit'],
        'equity' => ['Ekuitas', 'violet', 'credit'],
        'revenue' => ['Pendapatan', 'emerald', 'credit'],
        'expense' => ['Beban', 'rose', 'debit'],
    ];

    protected function casts(): array
    {
        return ['is_cash' => 'boolean', 'is_system' => 'boolean', 'is_active' => 'boolean'];
    }

    public function lines()
    {
        return $this->hasMany(JournalLine::class);
    }

    /** Saldo saat ini sesuai saldo normal akun (dipakai tampilan daftar akun). */
    public function getBalanceAttribute(): float
    {
        return app(\App\Services\AccountingService::class)->accountBalance($this->id);
    }

    public function normal(): string
    {
        return self::TYPES[$this->type][2];
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type][0];
    }

    public function typeColor(): string
    {
        return self::TYPES[$this->type][1];
    }

    public function logName(): string
    {
        return $this->code.' '.$this->name;
    }

    public static function byCode(string $code): self
    {
        static $cache = [];

        return $cache[$code] ??= static::where('code', $code)->firstOrFail();
    }
}
