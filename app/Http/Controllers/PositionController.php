<?php

namespace App\Http\Controllers;

use App\Models\Position;

class PositionController extends MasterController
{
    protected function cfg(): array
    {
        return [
            'model' => Position::class, 'route' => 'positions', 'url' => 'hr/positions', 'manage' => 'hr.manage', 'title' => 'Jabatan', 'singular' => 'jabatan',
            'subtitle' => 'Daftar jabatan beserta gaji pokok acuan.', 'icon' => 'briefcase-business',
            'search' => ['name', 'level'], 'withCount' => ['employees'], 'guard' => ['employees' => 'data karyawan'],
            'fields' => [
                ['name' => 'name', 'label' => 'Nama Jabatan', 'type' => 'text', 'rules' => 'required|string|max:100', 'span' => 2],
                ['name' => 'level', 'label' => 'Level', 'type' => 'text', 'rules' => 'nullable|string|max:30', 'placeholder' => 'Staf / Supervisor / Manajer'],
                ['name' => 'base_salary', 'label' => 'Gaji Pokok Acuan (Rp)', 'type' => 'number', 'rules' => 'required|numeric|min:0'],
            ],
            'columns' => [
                ['key' => 'name', 'label' => 'Jabatan', 'type' => 'title', 'sub' => 'level'],
                ['key' => 'base_salary', 'label' => 'Gaji Pokok Acuan', 'type' => 'money'],
                ['key' => 'employees_count', 'label' => 'Karyawan', 'type' => 'count'],
            ],
        ];
    }
}
