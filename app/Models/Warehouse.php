<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    use LogsActivity;

    protected $guarded = [];

    protected string $logLabelText = 'gudang';

    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'is_active' => 'boolean'];
    }

    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    public static function defaultId(): ?int
    {
        return static::where('is_active', true)->orderByDesc('is_default')->orderBy('id')->value('id');
    }
}
