<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use LogsActivity;

    protected $guarded = [];

    protected string $logLabelText = 'pelanggan';

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'credit_limit' => 'float'];
    }

    public static function nextCode(): string
    {
        $last = static::where('code', 'like', 'CUS-%')->orderByDesc('code')->value('code');

        return 'CUS-'.str_pad((string) (($last ? (int) substr($last, 4) : 0) + 1), 3, '0', STR_PAD_LEFT);
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    public function salesUser()
    {
        return $this->belongsTo(User::class, 'sales_user_id');
    }

    /** Total piutang (faktur penjualan yang belum lunas). */
    public function receivable(): float
    {
        return (float) $this->documents()->where('type', 'sales_invoice')->whereIn('status', ['open', 'partial'])
            ->selectRaw('COALESCE(SUM(total - paid - credited),0) as s')->value('s');
    }
}
