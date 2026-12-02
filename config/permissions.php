<?php

/*
|--------------------------------------------------------------------------
| Role & Hak Akses (Permission)
|--------------------------------------------------------------------------
| Seluruh hak akses aplikasi dipusatkan di file ini. Tambah / ubah hak akses
| setiap role pada bagian 'matrix'. Tanda '*' = semua hak akses.
| Setiap permission otomatis didaftarkan sebagai Gate (lihat AppServiceProvider).
*/

return [

    'roles' => [
        'admin' => ['label' => 'Administrator', 'color' => 'rose', 'desc' => 'Akses penuh: pengguna, pengaturan, keamanan, cadangan data, seluruh modul & laporan.'],
        'manager' => ['label' => 'Manajer / Direktur', 'color' => 'indigo', 'desc' => 'Melihat semua modul, menyetujui PO / pesanan / opname / cuti, serta dasbor analitik & laporan.'],
        'finance' => ['label' => 'Keuangan & Akuntansi', 'color' => 'emerald', 'desc' => 'Jurnal, kas & bank, faktur, pembayaran, biaya, anggaran, laporan keuangan, dan payroll.'],
        'purchasing' => ['label' => 'Staf Pengadaan', 'color' => 'sky', 'desc' => 'Pemasok, permintaan pembelian, purchase order, dan pemantauan penerimaan barang.'],
        'warehouse' => ['label' => 'Staf Gudang', 'color' => 'amber', 'desc' => 'Penerimaan barang, surat jalan, transfer antar gudang, stok opname, dan kartu stok.'],
        'sales' => ['label' => 'Sales & CRM', 'color' => 'violet', 'desc' => 'Pelanggan, pipeline CRM, penawaran, pesanan penjualan, dan pemantauan piutang.'],
        'hr' => ['label' => 'HRD', 'color' => 'pink', 'desc' => 'Data karyawan, absensi, cuti, dan penggajian (payroll) beserta slip gaji.'],
        'employee' => ['label' => 'Karyawan (Self Service)', 'color' => 'teal', 'desc' => 'Absen mandiri, pengajuan cuti, dan melihat slip gaji milik sendiri.'],
        'viewer' => ['label' => 'Auditor / Viewer', 'color' => 'slate', 'desc' => 'Hanya melihat (read-only): dasbor, dokumen, dan laporan. Tidak bisa mengubah data.'],
    ],

    'permissions' => [
        'masters.view' => 'Melihat data master (pelanggan, pemasok, kategori, satuan, gudang)',
        'masters.manage' => 'Kelola data master',
        'products.view' => 'Melihat data produk',
        'products.manage' => 'Tambah / ubah / hapus produk',
        'products.import' => 'Import & ekspor produk (CSV)',
        'inventory.view' => 'Melihat stok, kartu stok, dan mutasi',
        'inventory.manage' => 'Membuat transfer gudang & stok opname',
        'inventory.approve' => 'Menyetujui stok opname',
        'purchasing.view' => 'Melihat dokumen pengadaan (PR, PO, penerimaan, faktur beli)',
        'purchasing.create' => 'Membuat permintaan pembelian & purchase order',
        'purchasing.approve' => 'Menyetujui PR & PO',
        'purchasing.receive' => 'Menerima barang (GRN) & retur pembelian',
        'sales.view' => 'Melihat dokumen penjualan (penawaran, SO, surat jalan, faktur)',
        'sales.create' => 'Membuat penawaran & pesanan penjualan',
        'sales.approve' => 'Menyetujui pesanan yang tertahan (limit kredit)',
        'sales.deliver' => 'Membuat surat jalan & retur penjualan',
        'billing.manage' => 'Membuat faktur penjualan & faktur pembelian',
        'crm.view' => 'Melihat pipeline & aktivitas CRM',
        'crm.manage' => 'Kelola lead & aktivitas CRM',
        'finance.view' => 'Melihat akun, jurnal, kas & bank, anggaran',
        'finance.manage' => 'Kelola jurnal, pembayaran, biaya, anggaran, bagan akun',
        'hr.view' => 'Melihat data karyawan, absensi, cuti & payroll',
        'hr.manage' => 'Kelola karyawan, absensi & payroll',
        'leaves.approve' => 'Menyetujui pengajuan cuti',
        'analytics.view' => 'Melihat dasbor analitik & business intelligence',
        'reports.view' => 'Melihat laporan',
        'reports.export' => 'Ekspor laporan (PDF / CSV)',
        'logs.view' => 'Melihat log aktivitas',
        'users.manage' => 'Kelola pengguna',
        'settings.manage' => 'Kelola pengaturan perusahaan',
        'security.manage' => 'Keamanan: cadangan data, API token, riwayat login',
    ],

    'matrix' => [
        'admin' => ['*'],
        'manager' => [
            'masters.view', 'masters.manage', 'products.view', 'products.manage', 'products.import',
            'inventory.view', 'inventory.approve', 'purchasing.view', 'purchasing.approve', 'sales.view', 'sales.approve',
            'crm.view', 'finance.view', 'hr.view', 'leaves.approve', 'analytics.view', 'reports.view', 'reports.export', 'logs.view',
        ],
        'finance' => [
            'masters.view', 'products.view', 'inventory.view', 'purchasing.view', 'sales.view', 'billing.manage',
            'finance.view', 'finance.manage', 'hr.view', 'analytics.view', 'reports.view', 'reports.export',
        ],
        'purchasing' => [
            'masters.view', 'masters.manage', 'products.view', 'products.manage', 'products.import',
            'inventory.view', 'purchasing.view', 'purchasing.create', 'reports.view',
        ],
        'warehouse' => [
            'masters.view', 'products.view', 'inventory.view', 'inventory.manage', 'purchasing.view', 'purchasing.receive',
            'sales.view', 'sales.deliver', 'reports.view',
        ],
        'sales' => [
            'masters.view', 'masters.manage', 'products.view', 'inventory.view', 'sales.view', 'sales.create',
            'crm.view', 'crm.manage', 'analytics.view', 'reports.view',
        ],
        'hr' => ['hr.view', 'hr.manage', 'leaves.approve', 'reports.view', 'reports.export'],
        'employee' => [],
        'viewer' => [
            'masters.view', 'products.view', 'inventory.view', 'purchasing.view', 'sales.view', 'crm.view',
            'finance.view', 'hr.view', 'analytics.view', 'reports.view',
        ],
    ],
];
