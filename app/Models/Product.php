<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use LogsActivity;

    protected $guarded = [];

    protected string $logLabelText = 'produk';

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean', 'is_taxable' => 'boolean',
            'buy_price' => 'float', 'avg_cost' => 'float', 'sell_price' => 'float', 'min_stock' => 'float',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeWithTotals(Builder $q): Builder
    {
        return $q->withSum('stocks as total_stock', 'quantity');
    }

    public function isGoods(): bool
    {
        return $this->type === 'goods';
    }

    public function totalStock(): float
    {
        return (float) ($this->total_stock ?? $this->stocks()->sum('quantity'));
    }

    public function stockStatus(): string
    {
        if (! $this->isGoods()) {
            return 'ok';
        }
        $s = $this->totalStock();

        return $s <= 0 ? 'out' : ($s <= $this->min_stock ? 'low' : 'ok');
    }

    public function imageUrl(): ?string
    {
        return upload_url($this->image);
    }
}
