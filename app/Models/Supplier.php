<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use LogsActivity;

    protected $guarded = [];

    protected string $logLabelText = 'pemasok';

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    public function payable(): float
    {
        return (float) $this->documents()->where('type', 'purchase_invoice')->whereIn('status', ['open', 'partial'])
            ->selectRaw('COALESCE(SUM(total - paid - credited),0) as s')->value('s');
    }
}
