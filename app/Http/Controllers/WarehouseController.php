<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class WarehouseController extends MasterController
{
    protected function cfg(): array
    {
        return [
            'model' => Warehouse::class, 'route' => 'warehouses', 'title' => 'Gudang / Lokasi', 'singular' => 'gudang',
            'subtitle' => 'Lokasi penyimpanan stok. Stok dicatat per gudang.', 'icon' => 'warehouse', 'orderBy' => 'code', 'codePrefix' => 'WH',
            'search' => ['name', 'code', 'address'], 'withCount' => ['documents'],
            'fields' => [
                ['name' => 'code', 'label' => 'Kode (kosongkan = otomatis)', 'type' => 'text', 'rules' => 'nullable|string|max:20', 'unique' => true],
                ['name' => 'name', 'label' => 'Nama Gudang', 'type' => 'text', 'rules' => 'required|string|max:100'],
                ['name' => 'pic', 'label' => 'Penanggung Jawab', 'type' => 'text', 'rules' => 'nullable|string|max:100'],
                ['name' => 'address', 'label' => 'Alamat', 'type' => 'textarea', 'rules' => 'nullable|string|max:300', 'span' => 2],
                ['name' => 'is_default', 'label' => 'Jadikan gudang utama', 'type' => 'checkbox'],
                ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
            ],
            'columns' => [
                ['key' => 'name', 'label' => 'Gudang', 'type' => 'title', 'sub' => 'code'],
                ['key' => 'pic', 'label' => 'PIC', 'type' => 'text', 'sub' => 'address'],
                ['key' => 'is_default', 'label' => 'Utama', 'type' => 'flag'],
                ['key' => 'is_active', 'label' => 'Status', 'type' => 'status'],
            ],
        ];
    }

    protected function afterSave(Model $model, Request $request): void
    {
        if ($model->is_default) {
            Warehouse::where('id', '!=', $model->id)->update(['is_default' => false]);
        } elseif (! Warehouse::where('is_default', true)->exists()) {
            $model->update(['is_default' => true]);
        }
    }

    protected function cannotDelete(Model $model): ?string
    {
        if ($model->stocks()->where('quantity', '!=', 0)->exists()) {
            return 'Gudang masih memiliki stok. Pindahkan stok terlebih dahulu.';
        }
        if ($model->documents()->exists() || \App\Models\StockMovement::where('warehouse_id', $model->id)->exists()) {
            return 'Gudang sudah dipakai pada transaksi; nonaktifkan saja gudangnya.';
        }
        if ($model->is_default) {
            return 'Gudang utama tidak dapat dihapus.';
        }

        return null;
    }
}
