<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Position extends Model
{
    use LogsActivity;

    protected $guarded = [];

    protected string $logLabelText = 'jabatan';

    protected function casts(): array
    {
        return ['base_salary' => 'float'];
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }
}
