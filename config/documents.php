<?php

/*
|--------------------------------------------------------------------------
| Jenis dokumen transaksi
|--------------------------------------------------------------------------
| Seluruh dokumen berbasis item (PR, PO, penerimaan, faktur, penawaran, SO,
| surat jalan, retur, transfer, opname) disimpan di tabel `documents`.
*/

return [

    'types' => [
        'purchase_request' => ['label' => 'Permintaan Pembelian', 'short' => 'PR', 'prefix' => 'PR', 'icon' => 'clipboard-check', 'color' => 'sky', 'module' => 'purchasing', 'party' => 'none', 'route' => 'purchase-requests'],
        'purchase_order' => ['label' => 'Purchase Order', 'short' => 'PO', 'prefix' => 'PO', 'icon' => 'shopping-bag', 'color' => 'indigo', 'module' => 'purchasing', 'party' => 'supplier', 'route' => 'purchase-orders'],
        'goods_receipt' => ['label' => 'Penerimaan Barang', 'short' => 'GRN', 'prefix' => 'GRN', 'icon' => 'package-plus', 'color' => 'emerald', 'module' => 'purchasing', 'party' => 'supplier', 'route' => 'goods-receipts'],
        'purchase_invoice' => ['label' => 'Faktur Pembelian', 'short' => 'BILL', 'prefix' => 'BILL', 'icon' => 'receipt', 'color' => 'orange', 'module' => 'purchasing', 'party' => 'supplier', 'route' => 'purchase-invoices'],
        'purchase_return' => ['label' => 'Retur Pembelian', 'short' => 'RB', 'prefix' => 'RTB', 'icon' => 'rewind', 'color' => 'rose', 'module' => 'purchasing', 'party' => 'supplier', 'route' => 'purchase-returns'],
        'quotation' => ['label' => 'Penawaran Harga', 'short' => 'QT', 'prefix' => 'QT', 'icon' => 'file-text', 'color' => 'sky', 'module' => 'sales', 'party' => 'customer', 'route' => 'quotations'],
        'sales_order' => ['label' => 'Pesanan Penjualan', 'short' => 'SO', 'prefix' => 'SO', 'icon' => 'shopping-bag', 'color' => 'violet', 'module' => 'sales', 'party' => 'customer', 'route' => 'sales-orders'],
        'delivery' => ['label' => 'Surat Jalan', 'short' => 'DO', 'prefix' => 'DO', 'icon' => 'truck', 'color' => 'amber', 'module' => 'sales', 'party' => 'customer', 'route' => 'deliveries'],
        'sales_invoice' => ['label' => 'Faktur Penjualan', 'short' => 'INV', 'prefix' => 'INV', 'icon' => 'receipt', 'color' => 'emerald', 'module' => 'sales', 'party' => 'customer', 'route' => 'sales-invoices'],
        'sales_return' => ['label' => 'Retur Penjualan', 'short' => 'RJ', 'prefix' => 'RTJ', 'icon' => 'rewind', 'color' => 'rose', 'module' => 'sales', 'party' => 'customer', 'route' => 'sales-returns'],
        'transfer' => ['label' => 'Transfer Gudang', 'short' => 'TRF', 'prefix' => 'TRF', 'icon' => 'arrow-left-right', 'color' => 'sky', 'module' => 'inventory', 'party' => 'none', 'route' => 'transfers'],
        'adjustment' => ['label' => 'Stok Opname', 'short' => 'OPN', 'prefix' => 'OPN', 'icon' => 'clipboard-check', 'color' => 'amber', 'module' => 'inventory', 'party' => 'none', 'route' => 'adjustments'],
    ],

    'statuses' => [
        'draft' => ['Draft', 'slate'],
        'pending' => ['Menunggu', 'amber'],
        'approved' => ['Disetujui', 'indigo'],
        'ordered' => ['Sudah Jadi PO', 'violet'],
        'partial' => ['Sebagian', 'sky'],
        'completed' => ['Selesai', 'emerald'],
        'rejected' => ['Ditolak', 'rose'],
        'cancelled' => ['Dibatalkan', 'slate'],
        'posted' => ['Terposting', 'emerald'],
        'open' => ['Belum Lunas', 'amber'],
        'paid' => ['Lunas', 'emerald'],
        'void' => ['Dibatalkan', 'slate'],
        'sent' => ['Terkirim', 'sky'],
        'accepted' => ['Diterima Klien', 'emerald'],
        'converted' => ['Jadi SO', 'violet'],
    ],
];
