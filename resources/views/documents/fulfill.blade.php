@extends('layouts.app')
@section('title', $label)

@section('content')
@php
    $backUrl = route('documents.show', ['slug' => $parentSlug, 'document' => $doc]);
    $isReturn = $mode === 'return';
    $isBill = $mode === 'bill';
    $defaults = $rows->mapWithKeys(fn ($r) => [$r->id => $isReturn ? 0 : $r->left])->all();
@endphp

<x-page-header :title="$label" :subtitle="'Berdasarkan '.$doc->typeLabel().' '.$doc->number" :back="$backUrl" />

<form method="POST" action="{{ route('documents.fulfill.store', ['slug' => $slug, 'parent' => $doc->id]) }}" x-data='{ qty: @json(old("qty", $defaults)), left: @json($rows->pluck("left", "id")) , all() { Object.keys(this.left).forEach(k => this.qty[k] = this.left[k]); }, none() { Object.keys(this.left).forEach(k => this.qty[k] = 0); } }' class="grid gap-6 xl:grid-cols-[1fr_20rem]">
    @csrf
    <div class="card">
        <div class="flex items-center justify-between border-b border-slate-100 p-5 dark:border-white/[0.06]">
            <div><h2 class="card-title">Pilih Jumlah</h2><p class="prose-sm-muted">
                @if ($mode === 'receive') Isi jumlah yang {{ $target === 'goods_receipt' ? 'diterima' : 'dikirim' }} sekarang (boleh sebagian). @elseif ($isBill) Hanya jumlah yang sudah {{ $target === 'purchase_invoice' ? 'diterima' : 'dikirim' }} yang dapat ditagihkan. @else Isi jumlah yang diretur. @endif</p></div>
            <div class="flex gap-2"><button type="button" class="btn btn-secondary btn-sm" @click="all()">Isi semua sisa</button><button type="button" class="btn btn-ghost btn-sm" @click="none()">Kosongkan</button></div>
        </div>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Produk</th><th class="num">Dipesan</th><th class="num">{{ $mode === 'receive' ? ($target === 'goods_receipt' ? 'Sudah Diterima' : 'Sudah Dikirim') : ($isBill ? 'Sudah Ditagih' : 'Sudah Diretur') }}</th><th class="num">Sisa</th><th class="num w-36">Jumlah</th></tr></thead>
            <tbody>
            @foreach ($rows as $r)
                <tr class="{{ $r->left <= 0 ? 'opacity-50' : '' }}">
                    <td><div class="flex items-center gap-3"><x-product-thumb :product="$r->product" size="size-9" /><div><p class="font-medium text-slate-900 dark:text-white">{{ $r->product?->name }}</p><p class="font-mono text-xs text-slate-500">{{ $r->product?->sku }}@if ($r->product?->isGoods()) · stok {{ qty($r->product->totalStock()) }}@endif</p></div></div></td>
                    <td class="num">{{ qty($r->quantity) }}</td>
                    <td class="num">{{ qty($isBill ? $r->qty_billed : ($isReturn ? $r->qty_returned : $r->qty_done)) }}</td>
                    <td class="num font-semibold">{{ qty($r->left) }}</td>
                    <td class="num"><input type="number" step="any" min="0" max="{{ $r->left }}" name="qty[{{ $r->id }}]" x-model="qty[{{ $r->id }}]" @disabled($r->left <= 0) class="input num py-1.5"></td>
                </tr>
            @endforeach
            </tbody></table></div>
        @foreach ($errors->get('qty.*') as $msgs)@foreach ($msgs as $m)<p class="error-text px-5 pb-3">{{ $m }}</p>@endforeach @endforeach
    </div>

    <aside class="card card-pad space-y-4 xl:sticky xl:top-24 xl:self-start">
        <h2 class="card-title">Detail {{ $tcfg['label'] }}</h2>
        <x-input name="date" type="date" label="Tanggal" :value="today()->toDateString()" :max="today()->toDateString()" required />
        @if ($needsWarehouse)
            <x-select name="warehouse_id" :label="$mode === 'receive' && $target === 'goods_receipt' ? 'Gudang Penerima' : ($isReturn ? 'Gudang' : 'Gudang Asal')" required>
                @foreach ($warehouses as $w)<option value="{{ $w->id }}" @selected(old('warehouse_id') == $w->id)>{{ $w->code }} — {{ $w->name }}</option>@endforeach</x-select>
        @endif
        @if ($isBill)
            <x-input name="due_date" type="date" label="Jatuh Tempo (kosong = sesuai termin)" />
        @endif
        <x-input name="reference" :label="$target === 'goods_receipt' ? 'No. Surat Jalan Pemasok' : ($target === 'purchase_invoice' ? 'No. Faktur Pemasok' : 'Referensi')" maxlength="80" />
        <x-textarea name="notes" label="Catatan" rows="2" maxlength="500" />
        <button class="btn btn-primary w-full py-3"><x-icon name="check" class="size-4" /> {{ $label }}</button>
        <a href="{{ $backUrl }}" class="btn btn-secondary w-full">Batal</a>
    </aside>
</form>
@endsection
