@extends('layouts.app')
@section('title', 'Payroll')

@section('content')
<div x-data="{ modal: {{ $errors->any() ? 'true' : 'false' }} }">
<x-page-header title="Payroll" subtitle="Penggajian bulanan: hitung otomatis dari absensi, lembur, BPJS, dan PPh 21 (estimasi).">
    <x-slot:actions>
        <a href="{{ route('reports.show', 'payroll_summary') }}" class="btn btn-secondary"><x-icon name="chart-column" class="size-4" /> Rekap</a>
        @if ($canManage)<button type="button" class="btn btn-primary" @click="modal = true"><x-icon name="plus" class="size-4" /> Buat Payroll</button>@endif
    </x-slot:actions>
</x-page-header>

<div class="card"><div class="table-wrap"><table class="table">
    <thead><tr><th>Periode</th><th>Nomor</th><th>Tanggal Gaji</th><th>Status</th><th class="num">Bruto</th><th class="num">Potongan</th><th class="num">Gaji Bersih</th><th></th></tr></thead>
    <tbody>
    @forelse ($runs as $r)
        <tr><td class="font-semibold text-slate-900 dark:text-white">{{ $r->periodLabel() }}</td><td class="font-mono text-[13px]">{{ $r->number }}</td><td>{{ tgl($r->pay_date) }}</td><td><x-badge :tone="$r->statusColor()" dot>{{ $r->statusLabel() }}</x-badge></td>
            <td class="num">{{ rupiah($r->total_gross) }}</td><td class="num text-rose-600">{{ rupiah($r->total_deduction) }}</td><td class="num font-bold text-slate-900 dark:text-white">{{ rupiah($r->total_net) }}</td>
            <td class="text-right"><a href="{{ route('payroll.show', $r) }}" class="btn btn-secondary btn-sm">Rincian</a></td></tr>
    @empty
        <tr><td colspan="8"><x-empty icon="wallet" title="Belum ada payroll" text="Buat payroll untuk periode berjalan." /></td></tr>
    @endforelse
    </tbody></table></div>{{ $runs->links() }}</div>

@if ($canManage)
<x-modal show="modal" title="Buat Payroll Baru" width="max-w-md">
    <form method="POST" action="{{ route('payroll.store') }}" class="space-y-4">@csrf
        <x-input name="period" type="month" label="Periode" :value="$nextPeriod" required />
        <x-input name="pay_date" type="date" label="Tanggal Pembayaran Gaji" :value="now()->endOfMonth()->toDateString()" required />
        <x-input name="notes" label="Catatan" maxlength="250" />
        <p class="text-xs text-slate-500">Seluruh karyawan aktif akan dihitung. Absen (alpa) dan cuti tanpa gaji memotong gaji pokok; lembur dari absensi dihitung sesuai tarif di Pengaturan.</p>
        <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="modal = false">Batal</button><button class="btn btn-primary">Hitung Payroll</button></div>
    </form>
</x-modal>
@endif
</div>
@endsection
