<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    use LogsActivity;

    protected $guarded = [];

    protected string $logLabelText = 'departemen';

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }
}
