<?php

namespace Database\Seeders;

use App\Exceptions\BusinessException;
use App\Models\Account;
use App\Models\Attendance;
use App\Models\Budget;
use App\Models\Category;
use App\Models\CrmActivity;
use App\Models\Customer;
use App\Models\Department;
use App\Models\Document;
use App\Models\Employee;
use App\Models\Lead;
use App\Models\Leave;
use App\Models\PayrollRun;
use App\Models\Position;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\AccountingService;
use App\Services\DocumentService;
use App\Services\HrService;
use App\Services\PayrollService;
use App\Services\PaymentService;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Data contoh yang realistis & sepenuhnya fiktif. Semua transaksi dibuat lewat service yang sama dengan aplikasi
 * (bukan insert mentah), tanggalnya relatif terhadap hari ini, dan dijalankan berurutan menurut waktu.
 */
class DemoSeeder extends Seeder
{
    private array $users = [];
    private array $events = [];
    private int $seq = 0;
    private Carbon $today;
    private DocumentService $docs;
    private PaymentService $pay;
    private AccountingService $acc;
    private StockService $stock;

    /** sku => [nama, kategori, satuan, harga beli, harga jual, stok minimum, kena pajak, tipe, pemasok] */
    private const PRODUCTS = [
        'LPT-001' => ['Laptop Bisnis 14" Core i5', 'Komputer & Elektronik', 'Unit', 9200000, 11500000, 5, true, 'goods', 'SEU'],
        'LPT-002' => ['Laptop Bisnis 15" Core i7', 'Komputer & Elektronik', 'Unit', 13500000, 16200000, 3, true, 'goods', 'SEU'],
        'MON-001' => ['Monitor LED 24" Full HD', 'Komputer & Elektronik', 'Unit', 1450000, 1850000, 8, true, 'goods', 'SEU'],
        'MON-002' => ['Monitor LED 27" QHD', 'Komputer & Elektronik', 'Unit', 2600000, 3250000, 4, true, 'goods', 'SEU'],
        'KBD-001' => ['Keyboard Nirkabel Slim', 'Komputer & Elektronik', 'Pcs', 185000, 265000, 15, true, 'goods', 'SEU'],
        'MSE-001' => ['Mouse Nirkabel Ergonomis', 'Komputer & Elektronik', 'Pcs', 95000, 149000, 20, true, 'goods', 'SEU'],
        'SSD-001' => ['SSD NVMe 512GB', 'Komputer & Elektronik', 'Pcs', 520000, 690000, 12, true, 'goods', 'SEU'],
        'PRN-001' => ['Printer Multifungsi Tinta', 'Komputer & Elektronik', 'Unit', 1750000, 2250000, 5, true, 'goods', 'TJP'],
        'RTR-001' => ['Router WiFi Dual Band', 'Komputer & Elektronik', 'Unit', 420000, 585000, 10, true, 'goods', 'TJP'],
        'UPS-001' => ['UPS 1200VA', 'Komputer & Elektronik', 'Unit', 1150000, 1490000, 5, true, 'goods', 'TJP'],
        'CBL-001' => ['Kabel LAN Cat6 (per meter)', 'Komputer & Elektronik', 'Meter', 4800, 8500, 300, true, 'goods', 'TJP'],
        'CHR-001' => ['Kursi Kantor Ergonomis', 'Furnitur Kantor', 'Unit', 780000, 1150000, 10, true, 'goods', 'FKM'],
        'DSK-001' => ['Meja Kerja 120 cm', 'Furnitur Kantor', 'Unit', 950000, 1390000, 6, true, 'goods', 'FKM'],
        'CAB-001' => ['Lemari Arsip 4 Laci', 'Furnitur Kantor', 'Unit', 1450000, 1950000, 4, true, 'goods', 'FKM'],
        'WBD-001' => ['Papan Tulis Putih 120x90', 'Furnitur Kantor', 'Unit', 340000, 485000, 6, true, 'goods', 'FKM'],
        'PPR-001' => ['Kertas A4 80gsm', 'Alat Tulis & Kertas', 'Rim', 48000, 62000, 60, true, 'goods', 'KNA'],
        'PEN-001' => ['Pulpen Gel Hitam', 'Alat Tulis & Kertas', 'Lusin', 36000, 52000, 30, true, 'goods', 'MPJ'],
        'FLD-001' => ['Map Folder Plastik', 'Alat Tulis & Kertas', 'Lusin', 24000, 38000, 25, true, 'goods', 'MPJ'],
        'STP-001' => ['Stapler Besar', 'Alat Tulis & Kertas', 'Pcs', 42000, 65000, 15, true, 'goods', 'MPJ'],
        'NTB-001' => ['Buku Catatan A5', 'Alat Tulis & Kertas', 'Pcs', 14000, 24500, 40, true, 'goods', 'MPJ'],
        'CLN-001' => ['Cairan Pembersih Lantai 5L', 'Kebersihan & Pantry', 'Pcs', 52000, 78000, 20, true, 'goods', 'SPI'],
        'TIS-001' => ['Tisu Wajah (karton)', 'Kebersihan & Pantry', 'Box', 185000, 245000, 15, true, 'goods', 'SPI'],
        'COF-001' => ['Kopi Bubuk Premium 1 kg', 'Kebersihan & Pantry', 'Kilogram', 135000, 185000, 12, true, 'goods', 'SPI'],
        'WTR-001' => ['Air Mineral Galon', 'Kebersihan & Pantry', 'Pcs', 16000, 24000, 50, false, 'goods', 'SPI'],
        'CAM-001' => ['Kamera CCTV Dome 2MP', 'Keamanan & Perlengkapan', 'Unit', 380000, 540000, 10, true, 'goods', 'ASS'],
        'FRE-001' => ['Alat Pemadam Api 3 kg', 'Keamanan & Perlengkapan', 'Unit', 310000, 440000, 6, true, 'goods', 'ASS'],
        'FAK-001' => ['Kotak P3K Kantor', 'Keamanan & Perlengkapan', 'Pcs', 95000, 145000, 8, true, 'goods', 'ASS'],
        'LMP-001' => ['Lampu LED Panel 18W', 'Keamanan & Perlengkapan', 'Pcs', 38000, 62000, 30, true, 'goods', 'ASS'],
        'SRV-001' => ['Jasa Instalasi & Konfigurasi', 'Jasa & Layanan', 'Jam', 0, 275000, 0, true, 'service', null],
        'SRV-002' => ['Kontrak Pemeliharaan IT (bulanan)', 'Jasa & Layanan', 'Paket', 0, 1500000, 0, true, 'service', null],
        'SRV-003' => ['Pelatihan Pengguna Sistem', 'Jasa & Layanan', 'Jam', 0, 350000, 0, true, 'service', null],
    ];

    public function run(): void
    {
        mt_srand(20261111);
        $this->today = today();
        $this->docs = app(DocumentService::class);
        $this->pay = app(PaymentService::class);
        $this->acc = app(AccountingService::class);
        $this->stock = app(StockService::class);

        $this->createUsersAndHr();
        $this->createMasters();
        $this->schedule();
        $this->runEvents();
        $this->hrData();
        $this->crm();
        $this->budgets();

        Auth::logout();
        Setting::put('lock_date', $this->today->copy()->subMonthsNoOverflow(3)->endOfMonth()->toDateString());
    }

    // ------------------------------------------------------------------ pengguna & SDM

    private function as(string $role): void
    {
        Auth::setUser($this->users[$role]);
    }

    private function d(int $daysAgo): string
    {
        return $this->today->copy()->subDays($daysAgo)->toDateString();
    }

    private function createUsersAndHr(): void
    {
        $depts = [['MNG', 'Manajemen'], ['FIN', 'Keuangan & Akuntansi'], ['PRC', 'Pengadaan'], ['WHS', 'Gudang & Logistik'], ['SLS', 'Penjualan & Pemasaran'], ['HRD', 'SDM & Umum'], ['ITD', 'Teknologi Informasi']];
        foreach ($depts as [$code, $name]) {
            Department::create(['code' => $code, 'name' => $name]);
        }
        $positions = [['Direktur Operasional', 'Direktur', 25000000], ['Manajer Keuangan', 'Manajer', 18000000], ['Akuntan', 'Staf', 9000000], ['Staf Pengadaan', 'Staf', 7000000],
            ['Kepala Gudang', 'Supervisor', 9500000], ['Staf Gudang', 'Staf', 5500000], ['Sales Executive', 'Staf', 7000000], ['Sales Manager', 'Manajer', 15000000],
            ['HR Officer', 'Staf', 8000000], ['Staf IT', 'Staf', 9000000], ['Staf Administrasi', 'Staf', 5000000]];
        foreach ($positions as [$name, $level, $salary]) {
            Position::create(['name' => $name, 'level' => $level, 'base_salary' => $salary]);
        }

        // kode, nama, L/P, dept, jabatan, status, gaji pokok, lama bergabung (hari), status pajak, role akun
        $emps = [
            ['EMP-001', 'Budi Santoso', 'L', 'MNG', 'Direktur Operasional', 'permanent', 25000000, 1800, 'K2', 'manager', 'manager@nusaerp.id'],
            ['EMP-002', 'Rina Kartika', 'P', 'FIN', 'Manajer Keuangan', 'permanent', 18000000, 1500, 'K1', 'finance', 'keuangan@nusaerp.id'],
            ['EMP-003', 'Dedi Firmansyah', 'L', 'PRC', 'Staf Pengadaan', 'permanent', 7500000, 1100, 'K1', 'purchasing', 'pengadaan@nusaerp.id'],
            ['EMP-004', 'Agus Prasetyo', 'L', 'WHS', 'Kepala Gudang', 'permanent', 9500000, 1400, 'K2', 'warehouse', 'gudang@nusaerp.id'],
            ['EMP-005', 'Maya Anggraini', 'P', 'SLS', 'Sales Manager', 'permanent', 15000000, 1250, 'K0', 'sales', 'sales@nusaerp.id'],
            ['EMP-006', 'Sari Wulandari', 'P', 'HRD', 'HR Officer', 'permanent', 8500000, 900, 'TK0', 'hr', 'hr@nusaerp.id'],
            ['EMP-007', 'Fajar Nugroho', 'L', 'WHS', 'Staf Gudang', 'contract', 5500000, 420, 'TK0', 'employee', 'karyawan@nusaerp.id'],
            ['EMP-008', 'Hendra Wijaya', 'L', 'FIN', 'Akuntan', 'permanent', 9000000, 800, 'K0', 'viewer', 'auditor@nusaerp.id'],
            ['EMP-009', 'Putri Ayu Lestari', 'P', 'SLS', 'Sales Executive', 'permanent', 7000000, 600, 'TK0', null, null],
            ['EMP-010', 'Rizky Maulana', 'L', 'SLS', 'Sales Executive', 'contract', 6500000, 300, 'TK0', null, null],
            ['EMP-011', 'Dewi Rahmawati', 'P', 'FIN', 'Akuntan', 'permanent', 8500000, 700, 'K1', null, null],
            ['EMP-012', 'Yoga Pratama', 'L', 'ITD', 'Staf IT', 'permanent', 9000000, 950, 'TK0', null, null],
            ['EMP-013', 'Nurul Hidayah', 'P', 'HRD', 'Staf Administrasi', 'probation', 4800000, 70, 'TK0', null, null],
            ['EMP-014', 'Eko Setiawan', 'L', 'WHS', 'Staf Gudang', 'permanent', 5500000, 1000, 'K1', null, null],
        ];

        $this->users['admin'] = User::where('email', 'admin@nusaerp.id')->first();
        foreach ($emps as [$code, $name, $g, $dept, $pos, $status, $salary, $joinDays, $marital, $role, $email]) {
            $e = Employee::create([
                'code' => $code, 'name' => $name, 'nik' => '3174'.str_pad((string) mt_rand(100000, 999999), 6, '0').str_pad((string) mt_rand(1000, 9999), 4, '0'),
                'gender' => $g, 'email' => strtolower(str_replace(' ', '.', $name)).'@nusantaramaju.example', 'phone' => '0812-'.mt_rand(1000, 9999).'-'.mt_rand(1000, 9999),
                'address' => 'Jl. Melati No. '.mt_rand(1, 99).', Jakarta', 'birth_date' => $this->today->copy()->subYears(mt_rand(24, 45))->subDays(mt_rand(0, 300)),
                'join_date' => $this->d($joinDays), 'department_id' => Department::where('code', $dept)->value('id'), 'position_id' => Position::where('name', $pos)->value('id'),
                'status' => $status, 'basic_salary' => $salary, 'allowance_transport' => $salary >= 9000000 ? 750000 : 500000, 'allowance_meal' => 600000, 'allowance_other' => $salary >= 15000000 ? 2000000 : 0,
                'marital_status' => $marital, 'bank_name' => ['BCA', 'Mandiri', 'BNI', 'BRI'][mt_rand(0, 3)], 'bank_account' => (string) mt_rand(1000000000, 9999999999),
                'leave_quota' => 12, 'is_active' => true,
            ]);
            if ($role) {
                $this->users[$role] = User::create(['name' => $name, 'email' => $email, 'password' => 'demo1234', 'role' => $role, 'is_active' => true, 'phone' => $e->phone, 'employee_id' => $e->id]);
            }
        }
        User::where('email', 'admin@nusaerp.id')->update(['employee_id' => null]);
    }

    // ------------------------------------------------------------------ master

    private function createMasters(): void
    {
        $wh2 = Warehouse::create(['code' => 'WH-002', 'name' => 'Gudang Cabang Bandung', 'address' => 'Jl. Soekarno-Hatta No. 210, Bandung', 'pic' => 'Eko Setiawan', 'is_default' => false]);

        $cats = ['Komputer & Elektronik' => ['sky', 'laptop'], 'Furnitur Kantor' => ['amber', 'home'], 'Alat Tulis & Kertas' => ['indigo', 'tag'],
            'Kebersihan & Pantry' => ['emerald', 'coffee'], 'Keamanan & Perlengkapan' => ['rose', 'hard-hat'], 'Jasa & Layanan' => ['violet', 'wrench']];
        foreach ($cats as $name => [$color, $icon]) {
            Category::create(['name' => $name, 'color' => $color, 'icon' => $icon, 'description' => 'Kelompok '.strtolower($name)]);
        }

        $suppliers = [
            'SEU' => ['PT Sinar Elektronika Utama', 'Hendri Gunawan', 'Jakarta', 4], 'TJP' => ['PT Teknologi Jaringan Prima', 'Linda Susanti', 'Surabaya', 4],
            'FKM' => ['PT Furnindo Karya Mandiri', 'Slamet Riyadi', 'Jepara', 3], 'KNA' => ['PT Kertas Nusantara Abadi', 'Ratna Dewi', 'Karawang', 5],
            'MPJ' => ['CV Mitra Perkantoran Jaya', 'Andri Kusuma', 'Bandung', 4], 'SPI' => ['PT Segar Pantry Indonesia', 'Wulan Sari', 'Tangerang', 3],
            'ASS' => ['CV Aman Sentosa Safety', 'Bambang Heru', 'Bekasi', 4],
        ];
        $i = 1;
        foreach ($suppliers as $key => [$name, $pic, $city, $rating]) {
            Supplier::create(['code' => 'SUP-'.str_pad((string) $i++, 3, '0', STR_PAD_LEFT), 'name' => $name, 'contact_person' => $pic, 'email' => 'sales@'.strtolower($key).'.example', 'phone' => '021-'.mt_rand(5000000, 5999999),
                'address' => 'Kawasan Industri '.$city, 'city' => $city, 'npwp' => mt_rand(10, 99).'.'.mt_rand(100, 999).'.'.mt_rand(100, 999).'.'.mt_rand(1, 9).'-'.mt_rand(100, 999).'.000', 'term_days' => [14, 30, 30, 45][mt_rand(0, 3)], 'rating' => $rating, 'notes' => 'Pemasok fiktif untuk demonstrasi.']);
        }

        $customers = [
            ['PT Bintang Logistik Nusantara', 'company', 'Jakarta', 400000000, 30], ['CV Maju Jaya Konstruksi', 'company', 'Bekasi', 120000000, 30], ['Yayasan Pendidikan Cahaya Bangsa', 'company', 'Depok', 150000000, 45],
            ['PT Mega Retail Indonesia', 'company', 'Tangerang', 500000000, 30], ['Klinik Sehat Sentosa', 'company', 'Bogor', 15000000, 14], ['PT Tirta Manufaktur Perkasa', 'company', 'Karawang', 300000000, 45],
            ['Hotel Pesona Bahari', 'company', 'Anyer', 200000000, 30], ['CV Digital Kreasi Media', 'company', 'Bandung', 80000000, 30], ['Koperasi Warga Sejahtera', 'company', 'Jakarta', 60000000, 21], ['PT Anugerah Properti Mandiri', 'company', 'Jakarta', 350000000, 30],
        ];
        $i = 1;
        foreach ($customers as [$name, $type, $city, $limit, $term]) {
            Customer::create(['code' => 'CUS-'.str_pad((string) $i++, 3, '0', STR_PAD_LEFT), 'name' => $name, 'type' => $type, 'contact_person' => ['Ibu Ratih', 'Bpk. Hadi', 'Ibu Mega', 'Bpk. Anwar'][mt_rand(0, 3)],
                'email' => 'purchasing@pelanggan'.$i.'.example', 'phone' => '021-'.mt_rand(6000000, 6999999), 'address' => 'Jl. Raya '.$city.' No. '.mt_rand(1, 120), 'city' => $city,
                'npwp' => mt_rand(10, 99).'.'.mt_rand(100, 999).'.'.mt_rand(100, 999).'.'.mt_rand(1, 9).'-'.mt_rand(100, 999).'.000', 'credit_limit' => $limit, 'term_days' => $term,
                'sales_user_id' => $this->users['sales']->id, 'notes' => 'Pelanggan fiktif untuk demonstrasi.']);
        }

        foreach (self::PRODUCTS as $sku => [$name, $cat, $unit, $buy, $sell, $min, $tax, $type]) {
            Product::create([
                'sku' => $sku, 'barcode' => $type === 'goods' ? '899'.str_pad((string) (100000000 + crc32($sku) % 899999999), 9, '0', STR_PAD_LEFT) : null, 'name' => $name,
                'category_id' => Category::where('name', $cat)->value('id'), 'unit_id' => Unit::where('name', $unit)->value('id'), 'type' => $type,
                'buy_price' => round($buy * 0.92, -2), 'avg_cost' => 0, 'sell_price' => round($sell * 1.2, -3), 'min_stock' => $min, 'is_taxable' => $tax, 'is_active' => true,
                'description' => $type === 'goods' ? 'Produk contoh fiktif untuk demonstrasi aplikasi.' : 'Layanan contoh fiktif.',
            ]);
        }
    }

    // ------------------------------------------------------------------ jadwal transaksi

    private function at(int $daysAgo, callable $fn): void
    {
        $this->events[] = [$daysAgo, $this->seq++, $fn];
    }

    private function runEvents(): void
    {
        // antrean peristiwa: yang tertua (hari lalu terbesar) dijalankan lebih dulu; peristiwa baru yang ditambahkan saat berjalan ikut diurutkan
        while ($this->events) {
            usort($this->events, fn ($a, $b) => [$b[0], $a[1]] <=> [$a[0], $b[1]]);
            [, , $fn] = array_shift($this->events);
            try {
                $fn();
            } catch (BusinessException $e) {
                // peristiwa yang tidak valid pada saat itu (mis. kas / stok belum cukup) dilewati, sama seperti di dunia nyata
                $this->command?->getOutput()->writeln('<comment>  dilewati: '.$e->getMessage().'</comment>');
            }
        }
    }

    private function items(array $pairs, string $mode): array
    {
        return collect($pairs)->map(function ($pair) use ($mode) {
            [$sku, $qty] = $pair;
            $p = Product::where('sku', $sku)->first();
            $price = $mode === 'buy' ? round($p->buy_price * (1 + mt_rand(-2, 3) / 100), -2) : $p->sell_price;

            return ['product_id' => $p->id, 'quantity' => $mode === 'buy' ? $qty : $qty, 'unit_price' => $price, 'discount_pct' => $mode === 'sell' && mt_rand(0, 3) === 0 ? [5, 10][mt_rand(0, 1)] : 0];
        })->all();
    }

    private function schedule(): void
    {
        // modal awal
        $this->at(125, function () {
            $this->as('finance');
            $this->acc->post($this->d(125), 'Setoran modal awal pemilik', [
                ['account' => '1-1200', 'debit' => 3400000000], ['account' => '1-1210', 'debit' => 900000000], ['account' => '1-1100', 'debit' => 50000000],
                ['account' => '1-2100', 'debit' => 150000000], ['account' => '3-1000', 'credit' => 4500000000],
            ], 'opening');
        });

        // gelombang pembelian awal per pemasok
        $initial = [
            'SEU' => [['LPT-001', 24], ['LPT-002', 10], ['MON-001', 30], ['MON-002', 12], ['KBD-001', 60], ['MSE-001', 70], ['SSD-001', 40]],
            'TJP' => [['PRN-001', 14], ['RTR-001', 30], ['UPS-001', 14], ['CBL-001', 1500]],
            'FKM' => [['CHR-001', 36], ['DSK-001', 20], ['CAB-001', 10], ['WBD-001', 14]],
            'KNA' => [['PPR-001', 400]],
            'MPJ' => [['PEN-001', 120], ['FLD-001', 100], ['STP-001', 50], ['NTB-001', 150]],
            'SPI' => [['CLN-001', 60], ['TIS-001', 40], ['COF-001', 36], ['WTR-001', 200]],
            'ASS' => [['CAM-001', 30], ['FRE-001', 18], ['FAK-001', 24], ['LMP-001', 100]],
        ];
        $day = 120;
        foreach ($initial as $supKey => $pairs) {
            $pairs = array_map(fn ($x) => [$x[0], $x[1] * 2], $pairs);
            $this->purchaseCycle($day, $supKey, $pairs, 'full');
            $day -= 2;
        }
        // transfer ke gudang cabang
        $this->at(95, function () {
            $this->as('warehouse');
            $wh1 = Warehouse::where('code', 'WH-001')->value('id');
            $wh2 = Warehouse::where('code', 'WH-002')->value('id');
            $this->docs->create('transfer', ['date' => $this->d(95), 'warehouse_id' => $wh1, 'warehouse_to_id' => $wh2, 'notes' => 'Penyediaan stok awal cabang Bandung'],
                $this->plain([['LPT-001', 4], ['MON-001', 6], ['KBD-001', 12], ['MSE-001', 15], ['PPR-001', 60], ['CHR-001', 6]]));
        });

        // penjualan: 38 siklus acak sepanjang 100 hari terakhir
        $goods = collect(self::PRODUCTS)->filter(fn ($p) => $p[7] === 'goods')->keys()->all();
        $custCount = count(Customer::all());
        for ($i = 0; $i < 70; $i++) {
            $day = (int) round(100 - ($i * 1.4) + mt_rand(-1, 1));
            $day = max(4, $day);
            $pairs = [];
            for ($k = 0, $n = mt_rand(1, 4); $k < $n; $k++) {
                $sku = $goods[mt_rand(0, count($goods) - 1)];
                $big = self::PRODUCTS[$sku][4] > 5000000;
                $qty = $big ? mt_rand(2, 6) : (self::PRODUCTS[$sku][4] < 100000 ? mt_rand(10, 60) : mt_rand(3, 18));
                $pairs[$sku] = [$sku, $qty];
            }
            if (mt_rand(0, 4) === 0) {
                $pairs['SRV-001'] = ['SRV-001', mt_rand(2, 8)];
            }
            if (mt_rand(0, 9) === 0) {
                $pairs['SRV-002'] = ['SRV-002', mt_rand(1, 3)];
            }
            $pay = [0 => 'full', 1 => 'full', 2 => 'full', 3 => 'full', 4 => 'full', 5 => 'full', 6 => 'partial', 7 => 'partial', 8 => 'none', 9 => 'none'][mt_rand(0, 9)];
            $this->salesCycle($day, mt_rand(1, $custCount), array_values($pairs), $pay, $i % 3 === 0);
        }

        // penjualan tambahan bernilai besar pada 10 hari terakhir agar dasbor bulan berjalan terlihat hidup
        for ($i = 0; $i < 9; $i++) {
            $pairs = [[['LPT-001', mt_rand(2, 4)], ['MON-001', mt_rand(3, 6)]], [['LPT-002', mt_rand(1, 3)], ['KBD-001', 6]], [['CHR-001', mt_rand(4, 8)], ['DSK-001', mt_rand(3, 6)]],
                [['PRN-001', mt_rand(2, 4)], ['SRV-001', 4]], [['MON-002', mt_rand(2, 4)], ['UPS-001', 2]]][$i % 5];
            $this->salesCycle(max(2, 10 - $i), [1, 4, 6, 7, 10, 2, 8, 3, 9][$i], $pairs, $i % 3 === 0 ? 'full' : 'none', false);
        }

        // pembelian ulang (replenishment) otomatis berdasarkan stok minimum
        foreach ([68, 40, 14] as $dayAgo) {
            $this->at($dayAgo, fn () => $this->replenish($dayAgo));
        }

        // biaya bulanan & penyusutan
        for ($m = 4; $m >= 0; $m--) {
            $day = max(1, 30 * $m + 3);
            $this->at($day, function () use ($day, $m) {
                $this->as('finance');
                $bank = Account::where('code', '1-1200')->value('id');
                foreach ([['6-1100', 'Sewa kantor & gudang', 'PT Graha Properti Asri', 28000000], ['6-1200', 'Listrik, air & internet', 'PLN & Penyedia Internet', mt_rand(5200000, 7400000)],
                    ['6-1300', 'Ongkos kirim & transportasi', 'Ekspedisi Kilat Nusantara', mt_rand(2800000, 4600000)], ['6-1400', 'ATK & perlengkapan kantor', 'Toko ATK Sentral', mt_rand(900000, 1800000)],
                    ['6-1500', 'Iklan & promosi digital', 'Agensi Digital Kreatif', mt_rand(5000000, 9500000)]] as [$code, $desc, $payee, $amt]) {
                    $this->pay->expense(['date' => $this->d($day), 'expense_account_id' => Account::where('code', $code)->value('id'), 'paid_from_account_id' => $bank, 'payee' => $payee, 'amount' => $amt, 'description' => $desc.' '.tgl($this->d($day), 'F Y')]);
                }
                $this->acc->post($this->d($day), 'Penyusutan peralatan kantor '.tgl($this->d($day), 'F Y'), [['account' => '6-1600', 'debit' => 2500000], ['account' => '1-2200', 'credit' => 2500000]], 'depreciation');
            });
        }

        // stok opname
        $this->at(22, function () {
            $this->as('warehouse');
            $wh = Warehouse::where('code', 'WH-001')->value('id');
            $rows = [];
            foreach (['PPR-001', 'WTR-001', 'PEN-001'] as $sku) {
                $p = Product::where('sku', $sku)->first();
                $rows[] = ['product_id' => $p->id, 'quantity' => max(0, $this->stock->quantity($p->id, $wh) - mt_rand(1, 3)), 'allow_zero' => true];
            }
            $doc = $this->docs->create('adjustment', ['date' => $this->d(22), 'warehouse_id' => $wh, 'notes' => 'Opname bulanan — selisih ditemukan saat penghitungan fisik'], $rows);
            $this->as('manager');
            $this->docs->approve($doc);
        });

        // opname terbaru yang masih menunggu persetujuan
        $this->at(2, function () {
            $this->as('warehouse');
            $wh = Warehouse::where('code', 'WH-001')->value('id');
            $p = Product::where('sku', 'TIS-001')->first();
            $this->docs->create('adjustment', ['date' => $this->d(2), 'warehouse_id' => $wh, 'notes' => 'Opname sudut pantry — menunggu persetujuan'], [['product_id' => $p->id, 'quantity' => max(0, $this->stock->quantity($p->id, $wh) - 2), 'allow_zero' => true]]);
        });

        // dokumen yang masih berjalan (status beragam)
        $this->at(6, function () {
            $this->as('purchasing');
            $sup = Supplier::where('name', 'like', 'PT Sinar%')->first();
            $pr = $this->docs->create('purchase_request', ['date' => $this->d(6), 'notes' => 'Kebutuhan laptop untuk karyawan baru'], $this->items([['LPT-001', 6], ['MON-001', 6]], 'buy'));
            $this->as('manager');
            $this->docs->approve($pr);
            $this->as('purchasing');
            $this->docs->create('purchase_order', ['date' => $this->d(5), 'supplier_id' => $sup->id, 'parent_id' => $pr->id, 'notes' => 'Dibuat dari '.$pr->number], $this->items([['LPT-001', 6], ['MON-001', 6]], 'buy'));
            $this->docs->create('purchase_request', ['date' => $this->d(2), 'notes' => 'Stok kertas & ATK menipis'], $this->items([['PPR-001', 200], ['NTB-001', 80]], 'buy'));
            $po = $this->docs->create('purchase_order', ['date' => $this->d(3), 'supplier_id' => Supplier::where('name', 'like', 'PT Furnindo%')->value('id'), 'notes' => 'Pengisian stok furnitur'], $this->items([['CHR-001', 12], ['DSK-001', 8]], 'buy'));
            $this->as('manager');
            $this->docs->approve($po);
        });
        $this->at(9, function () {
            $this->as('sales');
            $q1 = $this->docs->create('quotation', ['date' => $this->d(9), 'customer_id' => Customer::where('name', 'like', 'Hotel%')->value('id'), 'notes' => 'Berlaku 14 hari'], $this->items([['CAM-001', 12], ['SRV-001', 10]], 'sell'));
            $this->docs->setQuotationStatus($q1, 'sent');
            $q2 = $this->docs->create('quotation', ['date' => $this->d(8), 'customer_id' => Customer::where('name', 'like', 'PT Mega%')->value('id')], $this->items([['LPT-001', 10], ['MON-001', 10], ['KBD-001', 10], ['MSE-001', 10]], 'sell'));
            $this->docs->setQuotationStatus($q2, 'accepted');
            $q3 = $this->docs->create('quotation', ['date' => $this->d(12), 'customer_id' => Customer::where('name', 'like', 'CV Digital%')->value('id')], $this->items([['MON-002', 3]], 'sell'));
            $this->docs->setQuotationStatus($q3, 'rejected');
            $this->docs->create('quotation', ['date' => $this->d(1), 'customer_id' => Customer::where('name', 'like', 'Koperasi%')->value('id'), 'notes' => 'Draft — menunggu konfirmasi spesifikasi'], $this->items([['CHR-001', 6], ['DSK-001', 6]], 'sell'));
        });
        $this->at(3, function () {
            $this->as('sales');
            $q = Document::where('type', 'quotation')->where('status', 'accepted')->first();
            $this->docs->create('sales_order', ['date' => $this->d(3), 'customer_id' => $q->customer_id, 'parent_id' => $q->id, 'reference' => 'PO-MEGA-8841'], $this->items([['LPT-001', 10], ['MON-001', 10], ['KBD-001', 10], ['MSE-001', 10]], 'sell'));
            // pesanan tertahan limit kredit
            $this->docs->create('sales_order', ['date' => $this->d(1), 'customer_id' => Customer::where('name', 'like', 'Klinik%')->value('id')], $this->items([['PRN-001', 4], ['UPS-001', 4], ['SRV-001', 4]], 'sell'));
        });
    }

    private function plain(array $pairs): array
    {
        return collect($pairs)->map(fn ($p) => ['product_id' => Product::where('sku', $p[0])->value('id'), 'quantity' => $p[1]])->all();
    }

    private function purchaseCycle(int $day, string $supKey, array $pairs, string $pay): void
    {
        $ctx = new \stdClass;
        $this->at($day, function () use ($day, $supKey, $pairs, $ctx) {
            $this->as('purchasing');
            $sup = Supplier::where('code', 'SUP-'.str_pad((string) (array_search($supKey, ['SEU', 'TJP', 'FKM', 'KNA', 'MPJ', 'SPI', 'ASS']) + 1), 3, '0', STR_PAD_LEFT))->first();
            $ctx->po = $this->docs->create('purchase_order', ['date' => $this->d($day), 'supplier_id' => $sup->id, 'notes' => 'Pengadaan stok awal'], $this->items($pairs, 'buy'));
        });
        $this->at($day - 1, function () use ($ctx) {
            $this->as('manager');
            $this->docs->approve($ctx->po);
        });
        $this->at($day - 4, function () use ($day, $ctx) {
            $this->as('warehouse');
            $po = $ctx->po->fresh('items');
            $this->docs->receive($po, $po->items->pluck('quantity', 'id')->all(), ['date' => $this->d($day - 4), 'warehouse_id' => Warehouse::where('code', 'WH-001')->value('id'), 'reference' => 'SJ-'.mt_rand(10000, 99999)]);
        });
        $this->at($day - 5, function () use ($day, $ctx) {
            $this->as('finance');
            $po = $ctx->po->fresh('items');
            $ctx->bill = $this->docs->billPurchase($po, $po->items->mapWithKeys(fn ($i) => [$i->id => $i->qty_done - $i->qty_billed])->all(), ['date' => $this->d($day - 5), 'reference' => 'FP-'.mt_rand(100000, 999999)]);
        });
        $this->at(max(1, $day - 5 - 28), function () use ($day, $ctx, $pay) {
            if ($pay === 'none') {
                return;
            }
            $this->as('finance');
            $bill = $ctx->bill->fresh();
            $amount = $pay === 'full' ? $bill->outstanding() : round($bill->outstanding() * 0.5, -3);
            $this->pay->record($bill, ['date' => $this->d(max(1, $day - 33)), 'amount' => $amount, 'account_id' => Account::where('code', '1-1200')->value('id'), 'method' => 'transfer', 'reference' => 'TRF-'.mt_rand(100000, 999999)]);
        });
    }

    private function replenish(int $day): void
    {
        $this->as('purchasing');
        $bySupplier = [];
        foreach (Product::where('type', 'goods')->withTotals()->get() as $p) {
            if ($p->totalStock() < $p->min_stock * 2) {
                $sup = self::PRODUCTS[$p->sku][8];
                $bySupplier[$sup][] = [$p->sku, (int) max(5, ceil($p->min_stock * 3 - $p->totalStock()))];
            }
        }
        $keys = ['SEU', 'TJP', 'FKM', 'KNA', 'MPJ', 'SPI', 'ASS'];
        foreach ($bySupplier as $supKey => $pairs) {
            $sup = Supplier::where('code', 'SUP-'.str_pad((string) (array_search($supKey, $keys) + 1), 3, '0', STR_PAD_LEFT))->first();
            $po = $this->docs->create('purchase_order', ['date' => $this->d($day), 'supplier_id' => $sup->id, 'notes' => 'Pengisian ulang stok (di bawah batas minimum)'], $this->items($pairs, 'buy'));
            $ctx = new \stdClass;
            $ctx->po = $po;
            $this->at($day - 1, function () use ($ctx) {
                $this->as('manager');
                $this->docs->approve($ctx->po);
            });
            $this->at($day - 3, function () use ($day, $ctx) {
                $this->as('warehouse');
                $po = $ctx->po->fresh('items');
                $this->docs->receive($po, $po->items->pluck('quantity', 'id')->all(), ['date' => $this->d($day - 3), 'warehouse_id' => Warehouse::where('code', 'WH-001')->value('id'), 'reference' => 'SJ-'.mt_rand(10000, 99999)]);
            });
            $this->at($day - 4, function () use ($day, $ctx) {
                $this->as('finance');
                $po = $ctx->po->fresh('items');
                $ctx->bill = $this->docs->billPurchase($po, $po->items->mapWithKeys(fn ($i) => [$i->id => $i->qty_done - $i->qty_billed])->all(), ['date' => $this->d($day - 4)]);
            });
            if ($day - 4 - 21 > 1) {
                $this->at($day - 25, function () use ($day, $ctx) {
                    $this->as('finance');
                    $this->pay->record($ctx->bill->fresh(), ['date' => $this->d($day - 25), 'amount' => $ctx->bill->fresh()->outstanding(), 'account_id' => Account::where('code', '1-1200')->value('id'), 'method' => 'transfer']);
                });
            }
        }
    }

    private function salesCycle(int $day, int $customerIdx, array $pairs, string $pay, bool $withQuotation): void
    {
        $ctx = new \stdClass;
        $customer = fn () => Customer::orderBy('id')->skip($customerIdx - 1)->first();

        if ($withQuotation) {
            $this->at($day + 4, function () use ($day, $pairs, $customer, $ctx) {
                $this->as('sales');
                $ctx->q = $this->docs->create('quotation', ['date' => $this->d($day + 4), 'customer_id' => $customer()->id, 'notes' => 'Penawaran berlaku 14 hari'], $this->items($pairs, 'sell'));
                $this->docs->setQuotationStatus($ctx->q, 'accepted');
            });
        }
        $this->at($day, function () use ($day, $pairs, $customer, $ctx, $withQuotation) {
            $this->as('sales');
            $data = ['date' => $this->d($day), 'customer_id' => $customer()->id, 'reference' => 'PO-'.strtoupper(substr(md5((string) $day.$customer()->id), 0, 6))];
            if ($withQuotation && isset($ctx->q)) {
                $data['parent_id'] = $ctx->q->id;
            }
            $ctx->so = $this->docs->create('sales_order', $data, $this->items($pairs, 'sell'));
            if ($ctx->so->status === 'pending') {
                $this->as('manager');
                $this->docs->approve($ctx->so);
            }
        });
        $this->at(max(1, $day - 1), function () use ($day, $ctx) {
            $this->as('warehouse');
            $so = $ctx->so->fresh('items');
            $wh = Warehouse::where('code', 'WH-001')->value('id');
            $qtys = [];
            foreach ($so->items as $it) {
                $avail = $it->product->isGoods() ? $this->stock->quantity($it->product_id, $wh) : $it->quantity;
                $q = min($it->quantity, $avail);
                if ($q > 0) {
                    $qtys[$it->id] = $q;
                }
            }
            if ($qtys) {
                $ctx->delivered = true;
                $this->docs->deliver($so, $qtys, ['date' => $this->d(max(1, $day - 1)), 'warehouse_id' => $wh]);
            }
        });
        $this->at(max(1, $day - 2), function () use ($day, $ctx) {
            if (empty($ctx->delivered)) {
                return;
            }
            $this->as('finance');
            $so = $ctx->so->fresh('items');
            $qtys = $so->items->mapWithKeys(fn ($i) => [$i->id => $i->qty_done - $i->qty_billed])->all();
            $ctx->inv = $this->docs->invoiceSales($so, $qtys, ['date' => $this->d(max(1, $day - 2))]);
        });
        $payDay = $day - 2 - mt_rand(6, 38);
        if ($pay !== 'none' && $payDay >= 1) {
            $this->at($payDay, function () use ($payDay, $ctx, $pay) {
                if (empty($ctx->inv)) {
                    return;
                }
                $this->as('finance');
                $inv = $ctx->inv->fresh();
                $amount = $pay === 'full' ? $inv->outstanding() : max(1000, round($inv->outstanding() * 0.4, -3));
                $this->pay->record($inv, ['date' => $this->d($payDay), 'amount' => $amount, 'account_id' => Account::where('code', mt_rand(0, 4) === 0 ? '1-1100' : '1-1200')->value('id'),
                    'method' => ['transfer', 'transfer', 'cash', 'giro'][mt_rand(0, 3)], 'reference' => 'BKM-'.mt_rand(10000, 99999)]);
            });
        }
        // retur penjualan kecil pada beberapa faktur yang belum dibayar
        if ($pay === 'none' && $day > 30 && $day % 3 === 1) {
            $this->at(max(1, $day - 12), function () use ($day, $ctx) {
                if (empty($ctx->inv)) {
                    return;
                }
                $this->as('warehouse');
                $inv = $ctx->inv->fresh('items.product');
                $it = $inv->items->first(fn ($i) => $i->product->isGoods());
                if ($it) {
                    $this->docs->returnGoods($inv, [$it->id => 1], ['date' => $this->d(max(1, $day - 12)), 'warehouse_id' => Warehouse::where('code', 'WH-001')->value('id'), 'notes' => 'Barang tidak sesuai pesanan']);
                }
            });
        }
    }

    // ------------------------------------------------------------------ SDM, CRM, anggaran

    private function hrData(): void
    {
        $hr = app(HrService::class);
        $payroll = app(PayrollService::class);
        $employees = Employee::all();

        // absensi: 4 bulan terakhir hari kerja
        $start = $this->today->copy()->subMonthsNoOverflow(4)->startOfMonth();
        $rows = [];
        for ($d = $start->copy(); $d->lte($this->today); $d->addDay()) {
            if ($d->isWeekend()) {
                continue;
            }
            foreach ($employees as $e) {
                if ($e->join_date->gt($d)) {
                    continue;
                }
                $r = mt_rand(1, 100);
                $in = Carbon::parse('08:00')->addMinutes(mt_rand(-25, 8));
                $status = 'present';
                $late = 0;
                $out = Carbon::parse('17:00')->addMinutes(mt_rand(0, 25));
                $ot = 0;
                if ($r <= 5) {
                    $status = 'late';
                    $in = Carbon::parse('08:00')->addMinutes($late = mt_rand(15, 55));
                } elseif ($r <= 6) {
                    $status = 'absent';
                } elseif ($r <= 8) {
                    $status = 'sick';
                } elseif ($r <= 10) {
                    $status = 'permit';
                } elseif ($r <= 14) {
                    $out = Carbon::parse('17:00')->addMinutes(mt_rand(60, 180));
                    $ot = (int) abs(Carbon::parse('17:00')->diffInMinutes($out));
                }
                $off = in_array($status, ['absent', 'sick', 'permit'], true);
                if ($d->isToday() && mt_rand(0, 9) > 6) {
                    continue;
                }
                $rows[] = [
                    'employee_id' => $e->id, 'date' => $d->toDateString(), 'check_in' => $off ? null : $in->format('H:i:s'),
                    'check_out' => ($off || $d->isToday()) ? null : $out->format('H:i:s'), 'status' => $status, 'late_minutes' => $late, 'overtime_minutes' => $ot,
                    'notes' => null, 'created_at' => now(), 'updated_at' => now(),
                ];
            }
        }
        foreach (array_chunk($rows, 300) as $chunk) {
            Attendance::insert($chunk);
        }

        // cuti
        $leaves = [
            ['EMP-007', 'annual', 40, 42, 'Acara keluarga', 'approved'], ['EMP-004', 'annual', 25, 27, 'Liburan keluarga', 'approved'], ['EMP-009', 'sick', 18, 19, 'Demam & pemulihan', 'approved'],
            ['EMP-012', 'annual', -6, -8, 'Mudik akhir tahun', 'pending'], ['EMP-011', 'permit', -2, -2, 'Mengurus dokumen kependudukan', 'pending'], ['EMP-010', 'annual', 12, 12, 'Keperluan pribadi', 'rejected'],
        ];
        foreach ($leaves as [$code, $type, $from, $to, $reason, $status]) {
            $e = Employee::where('code', $code)->first();
            $f = Carbon::parse($this->d($from));
            $t = Carbon::parse($this->d($to));
            $days = max(1, $hr->workingDays($f, $t));
            $leave = Leave::create(['employee_id' => $e->id, 'type' => $type, 'from_date' => $f->toDateString(), 'to_date' => $t->toDateString(), 'days' => $days, 'reason' => $reason, 'status' => 'pending']);
            if ($status !== 'pending') {
                $this->as('hr');
                $hr->reviewLeave($leave, $status === 'approved', $status === 'rejected' ? 'Bertepatan dengan periode stok opname' : null);
            }
        }

        // payroll 3 bulan terakhir (dibayar) + bulan berjalan (draft)
        for ($k = 3; $k >= 1; $k--) {
            $month = $this->today->copy()->subMonthsNoOverflow($k);
            $this->as('hr');
            $run = $payroll->generate($month->format('Y-m'), $month->copy()->day(25)->toDateString(), 'Gaji bulan '.tgl($month, 'F Y'));
            $this->as('finance');
            $payroll->approve($run);
            try {
                $payroll->pay($run, Account::where('code', '1-1210')->value('id'));
            } catch (BusinessException) {
                $payroll->pay($run, Account::where('code', '1-1200')->value('id'));
            }
        }
        $this->as('hr');
        $payroll->generate($this->today->format('Y-m'), $this->today->copy()->endOfMonth()->toDateString(), 'Draft payroll bulan berjalan');
    }

    private function crm(): void
    {
        $this->as('sales');
        $sales = $this->users['sales'];
        $leads = [
            ['Ibu Anita Rahayu', 'PT Karya Cipta Gemilang', 'website', 'new', 85000000, 7], ['Bpk. Teguh Santoso', 'Rumah Sakit Harapan Kita Bersama', 'referral', 'contacted', 240000000, 21],
            ['Ibu Vina Maharani', 'Sekolah Tinggi Teknologi Nusa', 'event', 'proposal', 175000000, 14], ['Bpk. Irwan Hakim', 'PT Samudra Boga Lestari', 'cold_call', 'negotiation', 320000000, 10],
            ['Ibu Citra Dewanti', 'CV Kreasi Interior', 'social', 'contacted', 45000000, 30], ['Bpk. Joko Widodo Putra', 'Pabrik Plastik Sentosa', 'referral', 'proposal', 130000000, 18],
            ['Ibu Lestari Wulan', 'Kantor Notaris Wulan & Rekan', 'website', 'new', 28000000, 25], ['Bpk. Surya Atmaja', 'PT Cakrawala Digital', 'marketplace', 'negotiation', 210000000, 5],
            ['Ibu Mirna Septiani', 'Apotek Sehat Keluarga', 'event', 'won', 62000000, -10], ['Bpk. Fauzi Ramadhan', 'Bengkel Maju Motor', 'cold_call', 'lost', 18000000, -20],
            ['Ibu Desi Kurniasih', 'Hotel Melati Indah', 'referral', 'proposal', 98000000, 12], ['Bpk. Taufik Hidayat', 'PT Logam Perkasa', 'website', 'new', 150000000, 40],
            ['Ibu Rosa Amelia', 'Toko Buku Pelita', 'social', 'contacted', 22000000, 28], ['Bpk. Gilang Permana', 'Startup Teknologi Rintis', 'website', 'won', 74000000, -4],
        ];
        $stages = Lead::STAGES;
        foreach ($leads as [$name, $company, $source, $stage, $value, $close]) {
            $lead = Lead::create(['name' => $name, 'company' => $company, 'email' => strtolower(str_replace([' ', '.'], ['', ''], explode(' ', $name)[1] ?? 'kontak')).'@'.strtolower(substr(preg_replace('/[^a-z]/i', '', $company), 0, 10)).'.example',
                'phone' => '0813-'.mt_rand(1000, 9999).'-'.mt_rand(1000, 9999), 'source' => $source, 'stage' => $stage, 'value' => $value, 'probability' => $stages[$stage][2],
                'expected_close' => $this->d(-$close), 'owner_id' => $sales->id, 'lost_reason' => $stage === 'lost' ? 'Memilih pemasok dengan harga lebih rendah' : null, 'notes' => 'Prospek fiktif untuk demonstrasi.']);
            CrmActivity::create(['lead_id' => $lead->id, 'type' => 'call', 'subject' => 'Perkenalan & penggalian kebutuhan', 'notes' => 'Calon klien tertarik pada paket perangkat kantor.', 'due_at' => $this->d(mt_rand(5, 25)).' 10:00', 'done_at' => $this->d(mt_rand(1, 4)).' 11:00', 'user_id' => $sales->id]);
            if (in_array($stage, ['proposal', 'negotiation', 'contacted'], true)) {
                CrmActivity::create(['lead_id' => $lead->id, 'type' => ['meeting', 'email', 'visit'][mt_rand(0, 2)], 'subject' => 'Tindak lanjut penawaran', 'due_at' => $this->d(mt_rand(-5, 3)).' 14:00', 'done_at' => null, 'user_id' => $sales->id]);
            }
        }
    }

    private function budgets(): void
    {
        $plan = ['6-1000' => 215000000, '6-1100' => 28000000, '6-1200' => 7000000, '6-1300' => 4500000, '6-1400' => 2000000, '6-1500' => 8000000, '6-1600' => 2500000];
        $year = (int) $this->today->format('Y');
        foreach ($plan as $code => $amount) {
            $accId = Account::where('code', $code)->value('id');
            for ($m = 1; $m <= 12; $m++) {
                Budget::create(['account_id' => $accId, 'year' => $year, 'month' => $m, 'amount' => $amount]);
            }
        }
    }
}
