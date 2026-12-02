<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Services\AccountingService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AccountController extends MasterController
{
    protected function cfg(): array
    {
        return [
            'model' => Account::class, 'route' => 'accounts', 'manage' => 'finance.manage', 'title' => 'Bagan Akun (COA)', 'singular' => 'akun',
            'subtitle' => 'Daftar akun untuk pembukuan double-entry. Akun sistem dipakai jurnal otomatis dan tidak dapat dihapus.', 'icon' => 'book-open',
            'orderBy' => 'code', 'perPage' => 100, 'search' => ['code', 'name', 'description'], 'withCount' => ['lines'],
            'fields' => [
                ['name' => 'code', 'label' => 'Kode Akun', 'type' => 'text', 'rules' => 'required|string|max:20', 'unique' => true, 'placeholder' => 'mis. 6-2100'],
                ['name' => 'name', 'label' => 'Nama Akun', 'type' => 'text', 'rules' => 'required|string|max:120'],
                ['name' => 'type', 'label' => 'Tipe Akun', 'type' => 'select', 'rules' => 'required|in:'.implode(',', array_keys(Account::TYPES)), 'options' => collect(Account::TYPES)->map(fn ($t) => $t[0])->all()],
                ['name' => 'category', 'label' => 'Sub-kelompok (opsional)', 'type' => 'text', 'rules' => 'nullable|string|max:40', 'placeholder' => 'cash / opex / ...'],
                ['name' => 'description', 'label' => 'Keterangan', 'type' => 'textarea', 'rules' => 'nullable|string|max:255', 'span' => 2],
                ['name' => 'is_cash', 'label' => 'Akun kas / bank (bisa dipakai untuk pembayaran)', 'type' => 'checkbox'],
                ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
            ],
            'columns' => [
                ['key' => 'code', 'label' => 'Kode', 'type' => 'code'],
                ['key' => 'name', 'label' => 'Nama Akun', 'type' => 'title', 'sub' => 'description'],
                ['key' => 'type', 'label' => 'Tipe', 'type' => 'acctype'],
                ['key' => 'balance', 'label' => 'Saldo', 'type' => 'balance'],
                ['key' => 'is_active', 'label' => 'Status', 'type' => 'status'],
            ],
        ];
    }

    public function update(Request $request, int $id)
    {
        $account = Account::findOrFail($id);
        if ($account->lines()->exists() && ($request->input('type') !== $account->type)) {
            return back()->with('error', 'Tipe akun tidak dapat diubah karena sudah memiliki transaksi.');
        }
        if ($account->is_system && $request->input('code') !== $account->code) {
            return back()->with('error', 'Kode akun sistem tidak dapat diubah.');
        }

        return parent::update($request, $id);
    }

    protected function cannotDelete(Model $model): ?string
    {
        if ($model->is_system) {
            return 'Akun sistem dipakai oleh jurnal otomatis dan tidak dapat dihapus.';
        }
        if ($model->lines()->exists()) {
            return 'Akun sudah memiliki transaksi; nonaktifkan saja akunnya.';
        }

        return null;
    }
}
