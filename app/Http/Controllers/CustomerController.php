<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Document;
use App\Models\User;

class CustomerController extends MasterController
{
    protected function cfg(): array
    {
        $sales = User::where('is_active', true)->whereIn('role', ['sales', 'manager', 'admin'])->orderBy('name')->pluck('name', 'id')->all();

        return [
            'model' => Customer::class, 'route' => 'customers', 'title' => 'Pelanggan', 'singular' => 'pelanggan',
            'subtitle' => 'Data pelanggan, limit kredit, dan termin pembayaran.', 'icon' => 'users', 'codePrefix' => 'CUS', 'orderBy' => 'name', 'show' => true, 'export' => 'customers.export',
            'search' => ['name', 'code', 'email', 'phone', 'city', 'contact_person'], 'withCount' => ['documents'], 'guard' => ['documents' => 'dokumen transaksi'],
            'fields' => [
                ['name' => 'code', 'label' => 'Kode (kosongkan = otomatis)', 'type' => 'text', 'rules' => 'nullable|string|max:20', 'unique' => true],
                ['name' => 'name', 'label' => 'Nama Pelanggan / Perusahaan', 'type' => 'text', 'rules' => 'required|string|max:150'],
                ['name' => 'contact_person', 'label' => 'Kontak Person', 'type' => 'text', 'rules' => 'nullable|string|max:100'],
                ['name' => 'phone', 'label' => 'Telepon', 'type' => 'text', 'rules' => 'nullable|string|max:40'],
                ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'rules' => 'nullable|email|max:120'],
                ['name' => 'city', 'label' => 'Kota', 'type' => 'text', 'rules' => 'nullable|string|max:80'],
                ['name' => 'address', 'label' => 'Alamat', 'type' => 'textarea', 'rules' => 'nullable|string|max:300', 'span' => 2],
                ['name' => 'npwp', 'label' => 'NPWP', 'type' => 'text', 'rules' => 'nullable|string|max:30'],
                ['name' => 'credit_limit', 'label' => 'Limit Kredit (Rp, 0 = tanpa batas)', 'type' => 'number', 'rules' => 'required|numeric|min:0', 'default' => 0],
                ['name' => 'term_days', 'label' => 'Termin Bayar (hari)', 'type' => 'number', 'rules' => 'required|integer|min:0|max:365', 'default' => 30],
                ['name' => 'sales_user_id', 'label' => 'Sales Penanggung Jawab', 'type' => 'select', 'rules' => 'nullable|exists:users,id', 'options' => $sales],
                ['name' => 'notes', 'label' => 'Catatan', 'type' => 'textarea', 'rules' => 'nullable|string|max:500', 'span' => 2],
                ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
            ],
            'columns' => [
                ['key' => 'name', 'label' => 'Pelanggan', 'type' => 'title', 'sub' => 'code', 'link' => 'customers.show'],
                ['key' => 'contact_person', 'label' => 'Kontak', 'type' => 'text', 'sub' => 'phone'],
                ['key' => 'city', 'label' => 'Kota', 'type' => 'text'],
                ['key' => 'credit_limit', 'label' => 'Limit Kredit', 'type' => 'money'],
                ['key' => 'is_active', 'label' => 'Status', 'type' => 'status'],
            ],
        ];
    }

    public function show(Customer $customer)
    {
        $invoices = Document::where('type', 'sales_invoice')->where('customer_id', $customer->id)->latest('date')->limit(15)->get();
        $orders = Document::where('type', 'sales_order')->where('customer_id', $customer->id)->latest('date')->limit(10)->get();
        $activities = \App\Models\CrmActivity::where('customer_id', $customer->id)->latest('id')->limit(8)->get();
        $stats = [
            'receivable' => $customer->receivable(),
            'revenue' => (float) Document::where('type', 'sales_invoice')->where('customer_id', $customer->id)->where('status', '!=', 'void')->sum('subtotal'),
            'orders' => Document::where('type', 'sales_order')->where('customer_id', $customer->id)->count(),
            'overdue' => (float) Document::where('type', 'sales_invoice')->where('customer_id', $customer->id)->whereIn('status', ['open', 'partial'])->whereDate('due_date', '<', today())->sum(\DB::raw('total - paid - credited')),
        ];

        return view('partners.show', ['partner' => $customer, 'kind' => 'customer', 'invoices' => $invoices, 'orders' => $orders, 'activities' => $activities, 'stats' => $stats]);
    }

    public function export()
    {
        return $this->csvExport('pelanggan', ['Kode', 'Nama', 'Kontak', 'Telepon', 'Email', 'Kota', 'NPWP', 'Limit Kredit', 'Termin (hari)', 'Piutang'],
            Customer::orderBy('name')->get()->map(fn ($c) => [$c->code, $c->name, $c->contact_person, $c->phone, $c->email, $c->city, $c->npwp, $c->credit_limit, $c->term_days, $c->receivable()])->all());
    }
}
