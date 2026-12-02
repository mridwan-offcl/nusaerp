<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

/** Data wajib (dipakai juga oleh instalasi bersih): admin, pengaturan, bagan akun, satuan, gudang utama. */
class BaseSeeder extends Seeder
{
    public const ACCOUNTS = [
        // kode, nama, tipe, kategori, is_cash, deskripsi
        ['1-1100', 'Kas Kecil', 'asset', 'cash', true, 'Uang tunai di kantor'],
        ['1-1200', 'Bank BCA', 'asset', 'cash', true, 'Rekening operasional utama'],
        ['1-1210', 'Bank Mandiri', 'asset', 'cash', true, 'Rekening cadangan / payroll'],
        ['1-1300', 'Piutang Usaha', 'asset', 'receivable', false, 'Tagihan kepada pelanggan'],
        ['1-1400', 'Persediaan Barang Dagang', 'asset', 'inventory', false, 'Nilai stok di gudang'],
        ['1-1500', 'PPN Masukan', 'asset', 'tax', false, 'Pajak pembelian yang dapat dikreditkan'],
        ['1-2100', 'Peralatan Kantor', 'asset', 'fixed', false, 'Aset tetap'],
        ['1-2200', 'Akumulasi Penyusutan Peralatan', 'asset', 'fixed', false, 'Kontra aset tetap'],
        ['2-1100', 'Hutang Usaha', 'liability', 'current', false, 'Kewajiban kepada pemasok'],
        ['2-1200', 'Barang Diterima Belum Ditagih', 'liability', 'current', false, 'Akun penampung penerimaan barang (GR/IR)'],
        ['2-1300', 'PPN Keluaran', 'liability', 'current', false, 'Pajak penjualan yang harus disetor'],
        ['2-1400', 'Hutang Gaji', 'liability', 'current', false, 'Gaji karyawan yang belum dibayar'],
        ['2-1500', 'Hutang BPJS', 'liability', 'current', false, 'Iuran BPJS yang belum disetor'],
        ['2-1600', 'Hutang PPh 21', 'liability', 'current', false, 'Pajak penghasilan karyawan'],
        ['3-1000', 'Modal Disetor', 'equity', 'capital', false, 'Modal pemilik'],
        ['3-2000', 'Laba Ditahan', 'equity', 'retained', false, 'Akumulasi laba tahun lalu'],
        ['4-1000', 'Penjualan', 'revenue', 'sales', false, 'Pendapatan penjualan barang & jasa'],
        ['4-1100', 'Retur Penjualan', 'revenue', 'sales', false, 'Kontra pendapatan'],
        ['4-2000', 'Pendapatan Lain-lain', 'revenue', 'other_income', false, 'Pendapatan di luar usaha utama'],
        ['5-1000', 'Harga Pokok Penjualan', 'expense', 'cogs', false, 'Biaya perolehan barang terjual'],
        ['5-1100', 'Selisih Persediaan', 'expense', 'cogs', false, 'Selisih opname & koreksi nilai persediaan'],
        ['6-1000', 'Beban Gaji & Tunjangan', 'expense', 'opex', false, 'Biaya SDM'],
        ['6-1100', 'Beban Sewa', 'expense', 'opex', false, 'Sewa kantor & gudang'],
        ['6-1200', 'Beban Listrik, Air & Internet', 'expense', 'opex', false, 'Utilitas'],
        ['6-1300', 'Beban Transportasi & Pengiriman', 'expense', 'opex', false, 'Ongkos kirim & perjalanan dinas'],
        ['6-1400', 'Beban ATK & Perlengkapan', 'expense', 'opex', false, 'Alat tulis dan keperluan kantor'],
        ['6-1500', 'Beban Pemasaran', 'expense', 'opex', false, 'Iklan & promosi'],
        ['6-1600', 'Beban Penyusutan', 'expense', 'opex', false, 'Penyusutan aset tetap'],
        ['6-1900', 'Beban Lain-lain', 'expense', 'opex', false, 'Beban operasional lainnya'],
    ];

    public function run(): void
    {
        foreach (self::ACCOUNTS as [$code, $name, $type, $category, $cash, $desc]) {
            Account::updateOrCreate(['code' => $code], [
                'name' => $name, 'type' => $type, 'category' => $category, 'is_cash' => $cash, 'is_system' => true, 'is_active' => true, 'description' => $desc,
            ]);
        }

        foreach ([['Pcs', 'pcs'], ['Unit', 'unit'], ['Box', 'box'], ['Rim', 'rim'], ['Lusin', 'lsn'], ['Kilogram', 'kg'], ['Liter', 'ltr'], ['Meter', 'm'], ['Paket', 'pkt'], ['Jam', 'jam']] as [$name, $short]) {
            Unit::firstOrCreate(['name' => $name], ['short' => $short]);
        }

        Warehouse::firstOrCreate(['code' => 'WH-001'], ['name' => 'Gudang Utama', 'address' => 'Kawasan Pergudangan Cakung, Jakarta Timur', 'pic' => 'Kepala Gudang', 'is_default' => true]);

        foreach (Setting::DEFAULTS as $key => $value) {
            Setting::put($key, $value);
        }

        User::updateOrCreate(['email' => 'admin@nusaerp.id'], [
            'name' => 'Administrator', 'password' => 'admin123', 'role' => 'admin', 'is_active' => true, 'phone' => '0812-0000-0001',
        ]);
    }
}
