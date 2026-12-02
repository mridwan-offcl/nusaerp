<?php

namespace App\Http\Controllers;

use App\Models\Category;

class CategoryController extends MasterController
{
    protected function cfg(): array
    {
        return [
            'model' => Category::class, 'route' => 'categories', 'title' => 'Kategori Produk', 'singular' => 'kategori',
            'subtitle' => 'Kelompokkan produk agar mudah dicari dan dianalisis.', 'icon' => 'tags',
            'search' => ['name', 'description'], 'withCount' => ['products'], 'guard' => ['products' => 'data produk'],
            'fields' => [
                ['name' => 'name', 'label' => 'Nama Kategori', 'type' => 'text', 'rules' => 'required|string|max:100', 'unique' => true, 'span' => 2],
                ['name' => 'color', 'label' => 'Warna', 'type' => 'color', 'rules' => 'required|in:'.implode(',', Category::COLORS), 'options' => Category::COLORS, 'default' => 'indigo'],
                ['name' => 'icon', 'label' => 'Ikon', 'type' => 'icon', 'rules' => 'required|in:'.implode(',', Category::ICONS), 'options' => Category::ICONS, 'default' => 'package'],
                ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea', 'rules' => 'nullable|string|max:500', 'span' => 2],
            ],
            'columns' => [
                ['key' => 'name', 'label' => 'Kategori', 'type' => 'category'],
                ['key' => 'description', 'label' => 'Deskripsi', 'type' => 'text'],
                ['key' => 'products_count', 'label' => 'Jumlah Produk', 'type' => 'count'],
            ],
        ];
    }
}
