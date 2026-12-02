@extends('layouts.app')
@section('title', 'Jurnal Manual')

@section('content')
<x-page-header title="Jurnal Manual" subtitle="Untuk penyesuaian, koreksi, atau transaksi yang belum tercakup. Total debit harus sama dengan total kredit." :back="route('journals.index')" />
@php $initial = collect(old('lines', []))->map(fn ($l) => ['account_id' => $l['account_id'] ?? '', 'debit' => $l['debit'] ?? '', 'credit' => $l['credit'] ?? '', 'memo' => $l['memo'] ?? ''])->values()->all(); @endphp

<form method="POST" action="{{ route('journals.store') }}" x-data="journalForm(@js($initial))" class="space-y-6">
    @csrf
    <div class="card card-pad grid gap-4 sm:grid-cols-3">
        <x-input name="date" type="date" label="Tanggal" :value="today()->toDateString()" :max="today()->toDateString()" required />
        <x-input name="description" label="Keterangan" :value="old('description')" required span="2" maxlength="250" placeholder="mis. Koreksi salah klasifikasi biaya" />
    </div>
    <div class="card">
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Akun</th><th>Memo</th><th class="num w-44">Debit</th><th class="num w-44">Kredit</th><th class="w-24"></th></tr></thead>
            <tbody>
                <template x-for="(l, i) in lines" :key="i">
                    <tr>
                        <td><select :name="`lines[${i}][account_id]`" x-model="l.account_id" class="input py-2" required><option value="">— Pilih akun —</option>@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->code }} — {{ $a->name }}</option>@endforeach</select></td>
                        <td><input :name="`lines[${i}][memo]`" x-model="l.memo" class="input py-2" maxlength="255"></td>
                        <td><input type="number" step="any" min="0" :name="`lines[${i}][debit]`" x-model="l.debit" @input="if (l.debit) l.credit = ''" class="input num py-2"></td>
                        <td><input type="number" step="any" min="0" :name="`lines[${i}][credit]`" x-model="l.credit" @input="if (l.credit) l.debit = ''" class="input num py-2"></td>
                        <td class="text-right whitespace-nowrap"><button type="button" class="btn-icon" @click="balance(i)" title="Seimbangkan di baris ini"><x-icon name="scale" class="size-4" /></button><button type="button" class="btn-icon hover:!text-rose-600" @click="remove(i)"><x-icon name="trash-2" class="size-4" /></button></td>
                    </tr>
                </template>
            </tbody>
            <tfoot><tr class="bg-slate-50 font-bold dark:bg-white/[0.04]"><td colspan="2" class="px-4 py-3 text-right">TOTAL</td><td class="num px-4 py-3" x-text="fmt(debit)"></td><td class="num px-4 py-3" x-text="fmt(credit)"></td><td></td></tr></tfoot>
        </table></div>
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 p-4 dark:border-white/[0.06]">
            <button type="button" class="btn btn-secondary btn-sm" @click="add()"><x-icon name="plus" class="size-4" /> Tambah Baris</button>
            <p class="text-sm font-semibold" :class="balanced ? 'text-emerald-600' : 'text-rose-600'" x-text="balanced ? '✓ Seimbang' : 'Selisih: ' + fmt(Math.abs(diff))"></p>
        </div>
        @foreach ($errors->get('lines.*') as $msgs)@foreach ($msgs as $m)<p class="error-text px-5 pb-2">{{ $m }}</p>@endforeach @endforeach
    </div>
    <div class="flex justify-end gap-2"><a href="{{ route('journals.index') }}" class="btn btn-secondary">Batal</a><button class="btn btn-primary" :disabled="!balanced"><x-icon name="check" class="size-4" /> Posting Jurnal</button></div>
</form>
@endsection
