@extends('layouts.app')
@section('title', 'Biaya Operasional')

@section('content')
<div x-data="{ modal: {{ $errors->any() ? 'true' : 'false' }} }">
<x-page-header title="Biaya Operasional" :subtitle="'Total '.rupiah($total).' pada '.tgl($from).' – '.tgl($to)">
    <x-slot:actions>@can('finance.manage')<button type="button" class="btn btn-primary" @click="modal = true"><x-icon name="plus" class="size-4" /> Catat Biaya</button>@endcan</x-slot:actions>
</x-page-header>

<div class="mb-6 grid gap-6 lg:grid-cols-3">
    <div class="card card-pad"><h2 class="card-title mb-3">Biaya per Akun</h2>
        @if ($byAccount->isNotEmpty())
            <x-chart class="h-44" :config='["type" => "doughnut", "labels" => $byAccount->pluck("name"), "datasets" => [["data" => $byAccount->pluck("total")]]]' />
            <ul class="mt-3 space-y-1.5 text-sm">@foreach ($byAccount as $i => $b)<li class="flex justify-between gap-3"><span class="flex min-w-0 items-center gap-2"><span class="size-2.5 shrink-0 rounded-full" style="background: {{ ['#6366f1', '#10b981', '#f59e0b', '#ec4899', '#0ea5e9', '#8b5cf6', '#f97316'][$i % 7] }}"></span><span class="truncate text-slate-600 dark:text-slate-300">{{ $b['name'] }}</span></span><span class="font-semibold tabular-nums">{{ rupiah($b['total']) }}</span></li>@endforeach</ul>
        @else<x-empty icon="receipt" title="Belum ada biaya" />@endif
    </div>
    <div class="card lg:col-span-2">
        <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-5 dark:border-white/[0.06]">
            <div class="relative lg:col-span-2"><x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" /><input name="q" value="{{ request('q') }}" placeholder="Cari penerima / keterangan…" class="input pl-10"></div>
            <select name="account_id" class="input"><option value="">Semua akun</option>@foreach ($expenseAccounts as $a)<option value="{{ $a->id }}" @selected(request('account_id') == $a->id)>{{ $a->name }}</option>@endforeach</select>
            <input type="date" name="from" value="{{ $from }}" class="input"><div class="flex gap-2"><input type="date" name="to" value="{{ $to }}" class="input"><button class="btn btn-secondary" aria-label="Terapkan"><x-icon name="filter" class="size-4" /></button></div>
        </form>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Nomor</th><th>Tanggal</th><th>Akun Biaya</th><th>Penerima</th><th>Dibayar dari</th><th class="num">Jumlah</th><th></th></tr></thead>
            <tbody>
            @forelse ($expenses as $e)
                <tr class="{{ $e->status === 'void' ? 'opacity-50' : '' }}"><td class="font-mono text-[13px] font-semibold {{ $e->status === 'void' ? 'line-through' : '' }}">{{ $e->number }}</td><td class="whitespace-nowrap">{{ tgl($e->date) }}</td>
                    <td><p class="font-medium text-slate-800 dark:text-slate-100">{{ $e->expenseAccount->name }}</p><p class="max-w-[14rem] truncate text-xs text-slate-500">{{ $e->description }}</p></td>
                    <td>{{ $e->payee ?: '—' }}</td><td>{{ $e->paidFrom->name }}</td><td class="num font-semibold">{{ rupiah($e->amount) }}</td>
                    <td class="text-right whitespace-nowrap">@if ($e->attachment)<a href="{{ upload_url($e->attachment) }}" target="_blank" class="btn-icon" title="Bukti"><x-icon name="file" class="size-4" /></a>@endif
                        @if ($e->status === 'posted' && auth()->user()->can('finance.manage'))<form method="POST" action="{{ route('expenses.void', $e) }}" class="inline" data-confirm="Batalkan biaya {{ $e->number }}? Jurnal akan dibalik." data-confirm-title="Batalkan Biaya" data-confirm-button="Ya, batalkan">@csrf<button class="btn-icon hover:!text-rose-600" title="Batalkan"><x-icon name="ban" class="size-4" /></button></form>@elseif ($e->status === 'void')<x-badge tone="slate">Batal</x-badge>@endif</td></tr>
            @empty
                <tr><td colspan="7"><x-empty icon="receipt" title="Tidak ada biaya" text="Tidak ada biaya pada rentang & filter ini." /></td></tr>
            @endforelse
            </tbody></table></div>
        {{ $expenses->links() }}
    </div>
</div>

@can('finance.manage')
<x-modal show="modal" title="Catat Biaya Operasional" width="max-w-xl">
    <form method="POST" action="{{ route('expenses.store') }}" enctype="multipart/form-data" class="space-y-4">@csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <x-input name="date" type="date" label="Tanggal" :value="today()->toDateString()" :max="today()->toDateString()" required />
            <x-input name="amount" type="number" step="any" min="1" label="Jumlah (Rp)" required />
            <x-select name="expense_account_id" label="Akun Biaya" required><option value="">— Pilih —</option>@foreach ($expenseAccounts as $a)<option value="{{ $a->id }}" @selected(old('expense_account_id') == $a->id)>{{ $a->code }} — {{ $a->name }}</option>@endforeach</x-select>
            <x-select name="paid_from_account_id" label="Dibayar dari" required>@foreach ($cashAccounts as $a)<option value="{{ $a->id }}" @selected(old('paid_from_account_id') == $a->id)>{{ $a->name }}</option>@endforeach</x-select>
            <x-input name="payee" label="Penerima / Vendor" span="2" maxlength="150" />
            <x-input name="description" label="Keterangan" span="2" maxlength="255" />
            <div class="sm:col-span-2"><label class="label">Bukti (JPG / PNG / PDF, maks 3 MB)</label><input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf" class="input !py-2 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-indigo-700">@error('attachment')<p class="error-text">{{ $message }}</p>@enderror</div>
        </div>
        <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="modal = false">Batal</button><button class="btn btn-primary"><x-icon name="check" class="size-4" /> Simpan</button></div>
    </form>
</x-modal>
@endcan
</div>
@endsection
