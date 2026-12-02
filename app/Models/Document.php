<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'date' => 'date', 'due_date' => 'date', 'approved_at' => 'datetime',
            'subtotal' => 'float', 'tax_total' => 'float', 'total' => 'float', 'paid' => 'float', 'credited' => 'float',
        ];
    }

    public function items()
    {
        return $this->hasMany(DocumentItem::class)->orderBy('id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function warehouseTo()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_to_id');
    }

    public function parent()
    {
        return $this->belongsTo(Document::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Document::class, 'parent_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->orderBy('date');
    }

    public function cfg(): array
    {
        return config('documents.types.'.$this->type);
    }

    public function typeLabel(): string
    {
        return $this->cfg()['label'];
    }

    public function statusLabel(): string
    {
        return $this->displayStatus()[0];
    }

    public function statusColor(): string
    {
        return $this->displayStatus()[1];
    }

    /** Status untuk tampilan (faktur: terlambat / dibayar sebagian dihitung dinamis). */
    public function displayStatus(): array
    {
        $map = config('documents.statuses');
        if ($this->isInvoice() && in_array($this->status, ['open', 'partial'], true)) {
            if ($this->due_date && $this->due_date->lt(today())) {
                return ['Jatuh Tempo', 'rose'];
            }
            if ($this->paid > 0) {
                return ['Dibayar Sebagian', 'sky'];
            }
        }

        return $map[$this->status] ?? [ucfirst($this->status), 'slate'];
    }

    public function isInvoice(): bool
    {
        return in_array($this->type, ['sales_invoice', 'purchase_invoice'], true);
    }

    public function isSales(): bool
    {
        return $this->cfg()['module'] === 'sales';
    }

    public function party(): ?Model
    {
        return $this->cfg()['party'] === 'customer' ? $this->customer : ($this->cfg()['party'] === 'supplier' ? $this->supplier : null);
    }

    public function outstanding(): float
    {
        return max(0, round($this->total - $this->paid - $this->credited, 2));
    }

    public function isOverdue(): bool
    {
        return $this->isInvoice() && in_array($this->status, ['open', 'partial'], true) && $this->due_date && $this->due_date->lt(today());
    }

    public function logName(): string
    {
        return $this->number;
    }
}
