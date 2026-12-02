<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $guarded = [];

    public const METHODS = ['transfer' => 'Transfer Bank', 'cash' => 'Tunai', 'giro' => 'Giro / Cek', 'ewallet' => 'E-Wallet', 'card' => 'Kartu'];

    protected function casts(): array
    {
        return ['date' => 'date', 'amount' => 'float'];
    }

    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
