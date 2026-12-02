<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    use LogsActivity;

    protected $guarded = [];

    protected string $logLabelText = 'lead';

    public const STAGES = [
        'new' => ['Baru', 'slate', 10],
        'contacted' => ['Dihubungi', 'sky', 25],
        'proposal' => ['Penawaran', 'violet', 50],
        'negotiation' => ['Negosiasi', 'amber', 75],
        'won' => ['Menang', 'emerald', 100],
        'lost' => ['Kalah', 'rose', 0],
    ];

    public const SOURCES = ['website' => 'Website', 'referral' => 'Referensi', 'event' => 'Pameran / Event', 'cold_call' => 'Telepon Langsung', 'social' => 'Media Sosial', 'marketplace' => 'Marketplace'];

    protected function casts(): array
    {
        return ['expected_close' => 'date', 'value' => 'float'];
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function activities()
    {
        return $this->hasMany(CrmActivity::class)->latest('id');
    }

    public function stageLabel(): string
    {
        return self::STAGES[$this->stage][0];
    }

    public function stageColor(): string
    {
        return self::STAGES[$this->stage][1];
    }

    public function logName(): string
    {
        return $this->name.($this->company ? " ({$this->company})" : '');
    }
}
