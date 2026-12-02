<?php

namespace App\Http\Controllers;

use App\Models\Department;

class DepartmentController extends MasterController
{
    protected function cfg(): array
    {
        return [
            'model' => Department::class, 'route' => 'departments', 'url' => 'hr/departments', 'manage' => 'hr.manage', 'title' => 'Departemen', 'singular' => 'departemen',
            'subtitle' => 'Struktur departemen perusahaan.', 'icon' => 'building-2', 'orderBy' => 'code', 'codePrefix' => 'DEP',
            'search' => ['name', 'code'], 'withCount' => ['employees'], 'guard' => ['employees' => 'data karyawan'],
            'fields' => [
                ['name' => 'code', 'label' => 'Kode (kosongkan = otomatis)', 'type' => 'text', 'rules' => 'nullable|string|max:20', 'unique' => true],
                ['name' => 'name', 'label' => 'Nama Departemen', 'type' => 'text', 'rules' => 'required|string|max:100'],
                ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea', 'rules' => 'nullable|string|max:255', 'span' => 2],
            ],
            'columns' => [
                ['key' => 'name', 'label' => 'Departemen', 'type' => 'title', 'sub' => 'code'],
                ['key' => 'description', 'label' => 'Deskripsi', 'type' => 'text'],
                ['key' => 'employees_count', 'label' => 'Karyawan', 'type' => 'count'],
            ],
        ];
    }
}
