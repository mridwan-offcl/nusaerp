<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CrmActivity extends Model
{
    protected $guarded = [];

    public const TYPES = [
        'call' => ['Telepon', 'phone', 'sky'],
        'meeting' => ['Meeting', 'users', 'violet'],
        'email' => ['Email', 'mail', 'amber'],
        'visit' => ['Kunjungan', 'map', 'emerald'],
        'task' => ['Tugas', 'check-check', 'slate'],
    ];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'done_at' => 'datetime'];
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isOverdue(): bool
    {
        return ! $this->done_at && $this->due_at && $this->due_at->isPast();
    }
}
