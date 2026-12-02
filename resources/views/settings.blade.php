@extends('layouts.app')
@section('title', 'Pengaturan')

@section('content')
<x-page-header title="Pengaturan Aplikasi" subtitle="Identitas perusahaan, aturan transaksi, SDM, dan keamanan." />

<form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-3">
    @csrf @method('PUT')
    <div class="space-y-6 lg:col-span-2">
        <div class="card card-pad">
            <h2 class="card-title mb-5">Identitas Perusahaan</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="company_name" label="Nama Perusahaan" :value="setting('company_name')" required span="2" />
                <x-textarea name="company_address" label="Alamat" :value="setting('company_address')" span="2" rows="2" />
                <x-input name="company_phone" label="Telepon" :value="setting('company_phone')" />
                <x-input name="company_email" type="email" label="Email" :value="setting('company_email')" />
                <x-input name="company_npwp" label="NPWP" :value="setting('company_npwp')" />
                <x-input name="currency" label="Simbol Mata Uang" :value="setting('currency')" required />
            </div>
            <p class="hint mt-3">Informasi ini tampil di sidebar, dokumen transaksi, slip gaji, dan laporan PDF.</p>
        </div>

        <div class="card card-pad">
            <h2 class="card-title mb-5">Aturan Transaksi & Akuntansi</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-input name="tax_rate" type="number" step="any" min="0" max="100" label="Tarif PPN (%)" :value="setting('tax_rate')" required />
                <x-input name="po_approval_threshold" type="number" step="any" min="0" label="PO perlu persetujuan bila total > (Rp)" :value="setting('po_approval_threshold')" required hint="0 = semua PO perlu persetujuan" span="2" />
                <x-input name="default_min_stock" type="number" step="any" min="0" label="Stok Minimum Default" :value="setting('default_min_stock')" required />
                <x-input name="per_page" type="number" min="5" max="100" label="Baris per Halaman" :value="setting('per_page')" required />
                <x-input name="lock_date" type="date" label="Kunci Periode s.d." :value="setting('lock_date')" hint="Tidak ada jurnal yang bisa diposting pada / sebelum tanggal ini" />
            </div>
            <div class="mt-5 space-y-3">
                <label class="flex cursor-pointer items-start gap-3 rounded-xl bg-slate-50 p-4 dark:bg-white/[0.04]"><input type="checkbox" name="enforce_credit_limit" value="1" class="check mt-0.5" @checked(setting('enforce_credit_limit') === '1')>
                    <span><span class="block text-sm font-semibold text-slate-900 dark:text-white">Terapkan limit kredit pelanggan</span><span class="text-xs text-slate-500">Pesanan penjualan yang membuat piutang melampaui limit akan tertahan dan menunggu persetujuan.</span></span></label>
                <label class="flex cursor-pointer items-start gap-3 rounded-xl bg-slate-50 p-4 dark:bg-white/[0.04]"><input type="checkbox" name="allow_negative_stock" value="1" class="check mt-0.5" @checked(setting('allow_negative_stock') === '1')>
                    <span><span class="block text-sm font-semibold text-slate-900 dark:text-white">Izinkan stok minus</span><span class="text-xs text-slate-500">Pengiriman tetap diproses walau stok tidak mencukupi. Tidak disarankan.</span></span></label>
            </div>
        </div>

        <div class="card card-pad">
            <h2 class="card-title mb-5">SDM & Payroll</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-input name="work_start" type="time" label="Jam Masuk" :value="setting('work_start')" required />
                <x-input name="work_end" type="time" label="Jam Pulang" :value="setting('work_end')" required />
                <x-input name="late_tolerance" type="number" min="0" max="120" label="Toleransi Telat (menit)" :value="setting('late_tolerance')" required />
                <x-input name="work_days_per_month" type="number" min="15" max="31" label="Hari Kerja / Bulan" :value="setting('work_days_per_month')" required hint="Dasar potongan absen" />
                <x-input name="overtime_rate" type="number" step="any" min="0" label="Upah Lembur / Jam (Rp)" :value="setting('overtime_rate')" required />
                <div></div>
                <x-input name="bpjs_health_rate" type="number" step="any" min="0" max="10" label="BPJS Kesehatan Karyawan (%)" :value="setting('bpjs_health_rate')" required />
                <x-input name="bpjs_labor_rate" type="number" step="any" min="0" max="10" label="BPJS Ketenagakerjaan Karyawan (%)" :value="setting('bpjs_labor_rate')" required />
            </div>
        </div>

        <div class="card card-pad">
            <h2 class="card-title mb-5">Keamanan & Real-time</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="password_min_length" type="number" min="6" max="32" label="Panjang Minimum Password" :value="setting('password_min_length')" required hint="Password baru wajib kombinasi huruf & angka" />
                <x-input name="realtime_refresh" type="number" min="15" max="600" label="Interval Pembaruan Dasbor (detik)" :value="setting('realtime_refresh')" required />
            </div>
            <label class="mt-5 flex cursor-pointer items-start gap-3 rounded-xl bg-slate-50 p-4 dark:bg-white/[0.04]"><input type="checkbox" name="force_https" value="1" class="check mt-0.5" @checked(setting('force_https') === '1')>
                <span><span class="block text-sm font-semibold text-slate-900 dark:text-white">Paksa HTTPS</span><span class="text-xs text-slate-500">Aktifkan hanya bila server sudah memakai sertifikat SSL (cloud / hosting).</span></span></label>
        </div>
    </div>

    <div class="space-y-6">
        <div class="card card-pad" x-data="{ preview: @js(upload_url(setting('logo'))), remove: false }">
            <h2 class="card-title mb-4">Logo</h2>
            <label class="flex aspect-video cursor-pointer items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50 transition hover:border-indigo-400 dark:border-white/10 dark:bg-white/[0.03]">
                <template x-if="preview && !remove"><img :src="preview" class="max-h-full max-w-full object-contain p-3" alt=""></template>
                <span x-show="!preview || remove" class="text-center text-sm text-slate-500"><x-icon name="image-plus" class="mx-auto mb-1 size-8 text-slate-400" />Unggah logo</span>
                <input type="file" name="logo" accept="image/*" class="sr-only" @change="const f = $event.target.files[0]; if (f) { preview = URL.createObjectURL(f); remove = false }">
            </label>
            @error('logo')<p class="error-text">{{ $message }}</p>@enderror
            @if (setting('logo'))<label class="mt-3 flex items-center gap-2 text-sm text-slate-500"><input type="checkbox" name="remove_logo" value="1" class="check" x-model="remove"> Hapus logo</label>@endif
        </div>
        <div class="card card-pad xl:sticky xl:top-24">
            <button class="btn btn-primary w-full py-3"><x-icon name="check" class="size-4" /> Simpan Pengaturan</button>
            <p class="hint mt-3 text-center">Perubahan berlaku segera untuk seluruh pengguna.</p>
        </div>
    </div>
</form>
@endsection
