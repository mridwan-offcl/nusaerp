@extends('layouts.app')
@section('title', 'Payroll '.$run->periodLabel())

@section('content')
<div x-data="{ pay: false, bonus: null }">
<x-page-header :title="'Payroll '.$run->periodLabel()" :subtitle="$run->number.' · '.$run->payslips->count().' karyawan · dibayar '.tgl($run->pay_date)" :back="route('payroll.index')">
    <x-slot:actions>
        <x-badge :tone="$run->statusColor()" dot class="!px-3 !py-1.5 !text-sm">{{ $run->statusLabel() }}</x-badge>
        @if ($run->status === 'draft' && $canManage)
            <form method="POST" action="{{ route('payroll.approve', $run) }}" data-confirm="Setujui payroll {{ $run->periodLabel() }}? Jurnal beban gaji akan diposting dan payroll tidak dapat diubah lagi." data-confirm-title="Setujui Payroll" data-confirm-button="Ya, setujui" data-confirm-tone="primary">@csrf<button class="btn btn-success"><x-icon name="check" class="size-4" /> Setujui & Posting</button></form>
            <form method="POST" action="{{ route('payroll.destroy', $run) }}" data-confirm="Hapus payroll draft ini?" data-confirm-title="Hapus Payroll" data-confirm-button="Ya, hapus">@csrf @method('DELETE')<button class="btn btn-ghost text-rose-600"><x-icon name="trash-2" class="size-4" /></button></form>
        @endif
        @if ($run->status === 'approved' && $canFinance)<button type="button" class="btn btn-primary" @click="pay = true"><x-icon name="wallet" class="size-4" /> Bayar Gaji</button>@endif
    </x-slot:actions>
</x-page-header>

<div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat label="Total Bruto" :value="rupiah($run->total_gross)" icon="wallet" tone="indigo" /><x-stat label="Total Potongan" :value="rupiah($run->total_deduction)" icon="arrow-down" tone="rose" hint="BPJS + PPh 21 + absen" />
    <x-stat label="Gaji Bersih" :value="rupiah($run->total_net)" icon="sparkles" tone="emerald" /><x-stat label="PPh 21 (estimasi)" :value="rupiah($run->payslips->sum('tax'))" icon="receipt" tone="amber" />
</div>

<div class="card"><div class="table-wrap"><table class="table">
    <thead><tr><th>Karyawan</th><th class="num">Pokok</th><th class="num">Tunjangan</th><th class="num">Lembur</th><th class="num">Bonus</th><th class="num">Bruto</th><th class="num">BPJS</th><th class="num">PPh 21</th><th class="num">Pot. Absen</th><th class="num">Bersih</th><th></th></tr></thead>
    <tbody>
    @foreach ($run->payslips->sortBy(fn ($p) => $p->employee->code) as $p)
        <tr><td><p class="font-semibold text-slate-900 dark:text-white">{{ $p->employee->name }}</p><p class="text-xs text-slate-500">{{ $p->employee->code }} · {{ $p->employee->department?->name }}@if ($p->absent_days) · <span class="text-rose-500">{{ $p->absent_days }} hari absen</span>@endif</p></td>
            <td class="num">{{ rupiah($p->basic) }}</td><td class="num">{{ rupiah($p->allowance) }}</td><td class="num">{{ rupiah($p->overtime) }}</td><td class="num">{{ $p->bonus > 0 ? rupiah($p->bonus) : '—' }}</td><td class="num font-semibold">{{ rupiah($p->gross) }}</td>
            <td class="num">{{ rupiah($p->bpjs_health + $p->bpjs_labor) }}</td><td class="num">{{ rupiah($p->tax) }}</td><td class="num">{{ $p->absence_deduction > 0 ? rupiah($p->absence_deduction) : '—' }}</td><td class="num font-bold text-slate-900 dark:text-white">{{ rupiah($p->net) }}</td>
            <td class="text-right whitespace-nowrap">@if ($run->status === 'draft' && $canManage)<button type="button" class="btn-icon" title="Atur bonus" @click="bonus = {{ $p->id }}"><x-icon name="pencil" class="size-4" /></button>@endif<a href="{{ route('payslips.show', $p) }}" class="btn-icon" title="Slip gaji"><x-icon name="file-text" class="size-4" /></a></td></tr>
    @endforeach
    </tbody>
    <tfoot><tr class="bg-slate-50 font-bold dark:bg-white/[0.04]"><td class="px-4 py-3">TOTAL</td><td class="num px-4">{{ rupiah($run->payslips->sum('basic')) }}</td><td class="num px-4">{{ rupiah($run->payslips->sum('allowance')) }}</td><td class="num px-4">{{ rupiah($run->payslips->sum('overtime')) }}</td><td class="num px-4">{{ rupiah($run->payslips->sum('bonus')) }}</td><td class="num px-4">{{ rupiah($run->total_gross) }}</td><td class="num px-4">{{ rupiah($run->payslips->sum('bpjs_health') + $run->payslips->sum('bpjs_labor')) }}</td><td class="num px-4">{{ rupiah($run->payslips->sum('tax')) }}</td><td class="num px-4">{{ rupiah($run->payslips->sum('absence_deduction')) }}</td><td class="num px-4">{{ rupiah($run->total_net) }}</td><td></td></tr></tfoot>
    </table></div></div>
<p class="mt-3 text-xs text-slate-500">PPh 21 dihitung dengan tarif progresif UU HPP secara disederhanakan (biaya jabatan 5%, PTKP sesuai status) — perlakukan sebagai estimasi, bukan pengganti perhitungan pajak resmi.</p>

@if ($run->status === 'draft' && $canManage)
    @foreach ($run->payslips as $p)
        <x-modal :show="'bonus === '.$p->id" :title="'Bonus — '.$p->employee->name" width="max-w-sm" close="bonus = null">
            <form method="POST" action="{{ route('payslips.bonus', $p) }}" class="space-y-4">@csrf @method('PUT')
                <x-input name="bonus" type="number" step="any" min="0" label="Bonus / THR / Insentif (Rp)" :value="$p->bonus" required />
                <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="bonus = null">Batal</button><button class="btn btn-primary">Simpan & Hitung Ulang</button></div></form>
        </x-modal>
    @endforeach
@endif
@if ($run->status === 'approved' && $canFinance)
    <x-modal show="pay" title="Bayar Gaji {{ $run->periodLabel() }}" width="max-w-md">
        <form method="POST" action="{{ route('payroll.pay', $run) }}" class="space-y-4">@csrf
            <p class="text-sm text-slate-600 dark:text-slate-300">Total yang dibayarkan: <b class="tabular-nums">{{ rupiah($run->total_net) }}</b></p>
            <x-select name="account_id" label="Dibayar dari akun" required>@foreach ($cashAccounts as $a)<option value="{{ $a->id }}">{{ $a->name }} — saldo {{ rupiah($a->bal) }}</option>@endforeach</x-select>
            <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="pay = false">Batal</button><button class="btn btn-primary">Konfirmasi Pembayaran</button></div></form>
    </x-modal>
@endif
</div>
@endsection
