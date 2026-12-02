<?php

namespace App\Http\Controllers;

use App\Models\Unit;

class UnitController extends MasterController
{
    protected function cfg(): array
    {
        return [
            'model' => Unit::class, 'route' => 'units', 'title' => 'Satuan', 'singular' => 'satuan',
            'subtitle' => 'Satuan ukur produk (pcs, box, kg, jam, dll).', 'icon' => 'ruler',
            'search' => ['name', 'short'], 'withCount' => ['products'], 'guard' => ['products' => 'data produk'],
            'fields' => [
                ['name' => 'name', 'label' => 'Nama Satuan', 'type' => 'text', 'rules' => 'required|string|max:60', 'unique' => true],
                ['name' => 'short', 'label' => 'Singkatan', 'type' => 'text', 'rules' => 'required|string|max:15'],
            ],
            'columns' => [
                ['key' => 'name', 'label' => 'Satuan', 'type' => 'title'],
                ['key' => 'short', 'label' => 'Singkatan', 'type' => 'code'],
                ['key' => 'products_count', 'label' => 'Jumlah Produk', 'type' => 'count'],
            ],
        ];
    }
}
