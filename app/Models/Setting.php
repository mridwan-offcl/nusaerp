<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $guarded = [];

    private static ?array $cache = null;

    public const DEFAULTS = [
        'company_name' => 'PT Nusantara Maju Bersama',
        'company_address' => 'Jl. Jenderal Sudirman Kav. 52, Jakarta Selatan',
        'company_phone' => '021-5550123',
        'company_email' => 'info@nusantaramaju.example',
        'company_npwp' => '01.234.567.8-012.000',
        'logo' => null,
        'currency' => 'Rp',
        'tax_rate' => '11',
        'allow_negative_stock' => '0',
        'default_min_stock' => '10',
        'per_page' => '15',
        'po_approval_threshold' => '0',
        'enforce_credit_limit' => '1',
        'lock_date' => null,
        'work_start' => '08:00',
        'work_end' => '17:00',
        'late_tolerance' => '10',
        'work_days_per_month' => '22',
        'overtime_rate' => '20000',
        'bpjs_health_rate' => '1',
        'bpjs_labor_rate' => '2',
        'force_https' => '0',
        'password_min_length' => '8',
        'realtime_refresh' => '60',
    ];

    public static function all_(): array
    {
        if (self::$cache === null) {
            try {
                self::$cache = static::query()->pluck('value', 'key')->all();
            } catch (\Throwable) {
                self::$cache = [];
            }
        }

        return self::$cache;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all_();
        if (array_key_exists($key, $all) && $all[$key] !== null) {
            return $all[$key];
        }

        return self::DEFAULTS[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        self::$cache = null;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
