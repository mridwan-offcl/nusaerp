<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Supplier;

class SupplierController extends MasterController
{
    protected function cfg(): array
    {
        return [
            'model' => Supplier::class, 'route' => 'suppliers', 'title' => 'Pemasok (Supplier)', 'singular' => 'pemasok',
            'subtitle' => 'Data pemasok, termin pembayaran, dan penilaian kinerja.', 'icon' => 'truck', 'codePrefix' => 'SUP', 'orderBy' => 'name', 'show' => true, 'export' => 'suppliers.export',
            'search' => ['name', 'code', 'email', 'phone', 'city', 'contact_person'], 'withCount' => ['documents'], 'guard' => ['documents' => 'dokumen transaksi'],
            'fields' => [
                ['name' => 'code', 'label' => 'Kode (kosongkan = otomatis)', 'type' => 'text', 'rules' => 'nullable|string|max:20', 'unique' => true],
                ['name' => 'name', 'label' => 'Nama Pemasok', 'type' => 'text', 'rules' => 'required|string|max:150'],
                ['name' => 'contact_person', 'label' => 'Kontak Person', 'type' => 'text', 'rules' => 'nullable|string|max:100'],
                ['name' => 'phone', 'label' => 'Telepon', 'type' => 'text', 'rules' => 'nullable|string|max:40'],
                ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'rules' => 'nullable|email|max:120'],
                ['name' => 'city', 'label' => 'Kota', 'type' => 'text', 'rules' => 'nullable|string|max:80'],
                ['name' => 'address', 'label' => 'Alamat', 'type' => 'textarea', 'rules' => 'nullable|string|max:300', 'span' => 2],
                ['name' => 'npwp', 'label' => 'NPWP', 'type' => 'text', 'rules' => 'nullable|string|max:30'],
                ['name' => 'term_days', 'label' => 'Termin Bayar (hari)', 'type' => 'number', 'rules' => 'required|integer|min:0|max:365', 'default' => 30],
                ['name' => 'rating', 'label' => 'Penilaian (1–5)', 'type' => 'number', 'rules' => 'required|integer|min:1|max:5', 'default' => 3],
                ['name' => 'notes', 'label' => 'Catatan', 'type' => 'textarea', 'rules' => 'nullable|string|max:500', 'span' => 2],
                ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => true],
            ],
            'columns' => [
                ['key' => 'name', 'label' => 'Pemasok', 'type' => 'title', 'sub' => 'code', 'link' => 'suppliers.show'],
                ['key' => 'contact_person', 'label' => 'Kontak', 'type' => 'text', 'sub' => 'phone'],
                ['key' => 'city', 'label' => 'Kota', 'type' => 'text'],
                ['key' => 'rating', 'label' => 'Rating', 'type' => 'rating'],
                ['key' => 'is_active', 'label' => 'Status', 'type' => 'status'],
            ],
        ];
    }

    public function show(Supplier $supplier)
    {
        $invoices = Document::where('type', 'purchase_invoice')->where('supplier_id', $supplier->id)->latest('date')->limit(15)->get();
        $orders = Document::where('type', 'purchase_order')->where('supplier_id', $supplier->id)->latest('date')->limit(10)->get();
        $stats = [
            'payable' => $supplier->payable(),
            'purchases' => (float) Document::where('type', 'purchase_invoice')->where('supplier_id', $supplier->id)->where('status', '!=', 'void')->sum('subtotal'),
            'orders' => Document::where('type', 'purchase_order')->where('supplier_id', $supplier->id)->count(),
            'overdue' => (float) Document::where('type', 'purchase_invoice')->where('supplier_id', $supplier->id)->whereIn('status', ['open', 'partial'])->whereDate('due_date', '<', today())->sum(\DB::raw('total - paid - credited')),
        ];

        return view('partners.show', ['partner' => $supplier, 'kind' => 'supplier', 'invoices' => $invoices, 'orders' => $orders, 'activities' => collect(), 'stats' => $stats]);
    }

    public function export()
    {
        return $this->csvExport('pemasok', ['Kode', 'Nama', 'Kontak', 'Telepon', 'Email', 'Kota', 'NPWP', 'Termin (hari)', 'Rating', 'Hutang'],
            Supplier::orderBy('name')->get()->map(fn ($s) => [$s->code, $s->name, $s->contact_person, $s->phone, $s->email, $s->city, $s->npwp, $s->term_days, $s->rating, $s->payable()])->all());
    }
}
