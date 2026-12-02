@php
    $u = auth()->user();
    $slug = request()->route('slug');
    $routeIs = fn (...$n) => request()->routeIs(...$n);
    $doc = fn (string $s) => $slug === $s || (request()->routeIs('documents.fulfill*') && ($slug === $s));
    $pendingDocs = fn (array $types) => \App\Models\Document::whereIn('type', $types)->where('status', 'pending')->count();

    $pendPurchasing = $u->can('purchasing.approve') ? $pendingDocs(['purchase_request', 'purchase_order']) : 0;
    $pendSales = $u->can('sales.approve') ? $pendingDocs(['sales_order']) : 0;
    $pendAdj = $u->can('inventory.approve') ? $pendingDocs(['adjustment']) : 0;
    $pendLeave = $u->can('leaves.approve') ? \App\Models\Leave::where('status', 'pending')->count() : 0;
    $overdueAr = $u->can('sales.view') ? \App\Models\Document::where('type', 'sales_invoice')->whereIn('status', ['open', 'partial'])->whereDate('due_date', '<', today())->count() : 0;
    $overdueAp = $u->can('purchasing.view') ? \App\Models\Document::where('type', 'purchase_invoice')->whereIn('status', ['open', 'partial'])->whereDate('due_date', '<', today())->count() : 0;

    // [label, ikon, url, izin, aktif?, badge, warna badge]
    $groups = [
        'Utama' => [
            ['Dasbor', 'layout-dashboard', route('dashboard'), null, $routeIs('dashboard')],
            ['Analitik & BI', 'chart-pie', route('analytics.index'), 'analytics.view', $routeIs('analytics.*')],
            ['Portal Karyawan', 'user-round', route('self.index'), $u->employee_id ? null : '__none__', $routeIs('self.*')],
        ],
        'Penjualan & CRM' => [
            ['Lead & Pipeline', 'target', route('leads.index'), 'crm.view', $routeIs('leads.*')],
            ['Aktivitas CRM', 'check-check', route('activities.index'), 'crm.view', $routeIs('activities.*')],
            ['Penawaran Harga', 'file-text', route('documents.index', 'quotations'), 'sales.view', $doc('quotations')],
            ['Pesanan Penjualan', 'shopping-bag', route('documents.index', 'sales-orders'), 'sales.view', $doc('sales-orders'), $pendSales],
            ['Surat Jalan', 'truck', route('documents.index', 'deliveries'), 'sales.view', $doc('deliveries')],
            ['Faktur Penjualan', 'receipt', route('documents.index', 'sales-invoices'), 'sales.view', $doc('sales-invoices'), $overdueAr, 'rose'],
            ['Retur Penjualan', 'rewind', route('documents.index', 'sales-returns'), 'sales.view', $doc('sales-returns')],
            ['Piutang Usaha', 'wallet', route('documents.outstanding', ['kind' => 'ar']), 'sales.view', $routeIs('documents.outstanding') && request('kind') !== 'ap'],
        ],
        'Pengadaan (SCM)' => [
            ['Permintaan Pembelian', 'clipboard-check', route('documents.index', 'purchase-requests'), 'purchasing.view', $doc('purchase-requests')],
            ['Purchase Order', 'shopping-bag', route('documents.index', 'purchase-orders'), 'purchasing.view', $doc('purchase-orders'), $pendPurchasing],
            ['Penerimaan Barang', 'package-plus', route('documents.index', 'goods-receipts'), 'purchasing.view', $doc('goods-receipts')],
            ['Faktur Pembelian', 'receipt', route('documents.index', 'purchase-invoices'), 'purchasing.view', $doc('purchase-invoices'), $overdueAp, 'rose'],
            ['Retur Pembelian', 'rewind', route('documents.index', 'purchase-returns'), 'purchasing.view', $doc('purchase-returns')],
            ['Hutang Usaha', 'wallet', route('documents.outstanding', ['kind' => 'ap']), 'purchasing.view', $routeIs('documents.outstanding') && request('kind') === 'ap'],
        ],
        'Persediaan & Gudang' => [
            ['Produk', 'package', route('products.index'), 'products.view', $routeIs('products.*') || $routeIs('api.*')],
            ['Stok Gudang', 'warehouse', route('stock.index'), 'inventory.view', $routeIs('stock.index')],
            ['Kartu Stok', 'book-text', route('stock.card'), 'inventory.view', $routeIs('stock.card')],
            ['Mutasi Stok', 'arrow-up-down', route('stock.movements'), 'inventory.view', $routeIs('stock.movements')],
            ['Transfer Gudang', 'arrow-left-right', route('documents.index', 'transfers'), 'inventory.view', $doc('transfers')],
            ['Stok Opname', 'clipboard-check', route('documents.index', 'adjustments'), 'inventory.view', $doc('adjustments'), $pendAdj],
        ],
        'Keuangan & Akuntansi' => [
            ['Kas & Bank', 'landmark', route('cash.index'), 'finance.view', $routeIs('cash.*')],
            ['Pembayaran', 'currency', route('payments.index'), 'finance.view', $routeIs('payments.*')],
            ['Biaya Operasional', 'receipt', route('expenses.index'), 'finance.view', $routeIs('expenses.*')],
            ['Jurnal Umum', 'book-open', route('journals.index'), 'finance.view', $routeIs('journals.*')],
            ['Bagan Akun', 'list', route('accounts.index'), 'finance.view', $routeIs('accounts.*')],
            ['Anggaran', 'target', route('budgets.index'), 'finance.view', $routeIs('budgets.*')],
        ],
        'SDM & Payroll' => [
            ['Karyawan', 'users', route('employees.index'), 'hr.view', $routeIs('employees.*')],
            ['Absensi', 'clock', route('attendance.index'), 'hr.view', $routeIs('attendance.*')],
            ['Cuti', 'calendar', route('hr.leaves.index'), 'hr.view', $routeIs('hr.leaves.*'), $pendLeave],
            ['Payroll', 'wallet', route('payroll.index'), 'hr.view', $routeIs('payroll.*') || $routeIs('payslips.*')],
            ['Departemen', 'building-2', route('departments.index'), 'hr.view', $routeIs('departments.*')],
            ['Jabatan', 'briefcase-business', route('positions.index'), 'hr.view', $routeIs('positions.*')],
        ],
        'Data Master' => [
            ['Pelanggan', 'users', route('customers.index'), 'masters.view', $routeIs('customers.*')],
            ['Pemasok', 'truck', route('suppliers.index'), 'masters.view', $routeIs('suppliers.*')],
            ['Kategori', 'tags', route('categories.index'), 'masters.view', $routeIs('categories.*')],
            ['Satuan', 'ruler', route('units.index'), 'masters.view', $routeIs('units.*')],
            ['Gudang / Lokasi', 'building-2', route('warehouses.index'), 'masters.view', $routeIs('warehouses.*')],
        ],
        'Analisis' => [
            ['Pusat Laporan', 'chart-column', route('reports.index'), 'reports.view', $routeIs('reports.*')],
        ],
        'Administrasi' => [
            ['Pengguna & Role', 'shield-check', route('users.index'), 'users.manage', $routeIs('users.*')],
            ['Log Aktivitas', 'history', route('logs.index'), 'logs.view', $routeIs('logs.*')],
            ['Keamanan & Integrasi', 'lock-keyhole', route('security.index'), 'security.manage', $routeIs('security.*')],
            ['Pengaturan', 'settings', route('settings'), 'settings.manage', $routeIs('settings*')],
        ],
    ];
@endphp
@foreach ($groups as $heading => $links)
    @php $visible = collect($links)->filter(fn ($l) => $l[3] === null || ($l[3] !== '__none__' && $u->can($l[3]))); $hasActive = $visible->contains(fn ($l) => $l[4]); @endphp
    @if ($visible->isNotEmpty())
        <div x-data="{ open: {{ $hasActive || $heading === 'Utama' ? 'true' : 'false' }} }">
            <button type="button" @click="open = !open" class="nav-heading flex w-full items-center justify-between text-left hover:text-slate-300">
                <span>{{ $heading }}</span>
                <x-icon name="chevron-down" class="size-3 transition" ::class="open ? '' : '-rotate-90'" />
            </button>
            <div x-show="open" x-transition class="space-y-0.5">
                @foreach ($visible as $l)
                    <a href="{{ $l[2] }}" class="nav-link {{ $l[4] ? 'active' : '' }}" @click="sidebar = false">
                        <x-icon :name="$l[1]" class="size-[18px] shrink-0 {{ $l[4] ? 'text-indigo-300' : '' }}" />
                        <span class="flex-1 truncate">{{ $l[0] }}</span>
                        @if (! empty($l[5]))<span class="rounded-full {{ ($l[6] ?? 'amber') === 'rose' ? 'bg-rose-500' : 'bg-amber-500' }} px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $l[5] }}</span>@endif
                    </a>
                @endforeach
            </div>
        </div>
    @endif
@endforeach
