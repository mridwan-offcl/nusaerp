<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Budget extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    public function account()
    {
        return $this->belongsTo(Account::class);
    }
}
