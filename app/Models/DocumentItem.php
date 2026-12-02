<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentItem extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'quantity' => 'float', 'qty_done' => 'float', 'qty_billed' => 'float', 'qty_returned' => 'float',
            'unit_price' => 'float', 'unit_cost' => 'float', 'discount_pct' => 'float', 'tax_rate' => 'float',
            'line_total' => 'float', 'tax_amount' => 'float',
        ];
    }

    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function remainingToDeliver(): float
    {
        return max(0, $this->quantity - $this->qty_done);
    }

    public function remainingToBill(): float
    {
        return max(0, $this->qty_done - $this->qty_billed);
    }
}
