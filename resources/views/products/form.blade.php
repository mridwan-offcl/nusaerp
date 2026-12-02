@extends('layouts.app')
@section('title', $product->exists ? 'Ubah Produk' : 'Tambah Produk')

@section('content')
<x-page-header :title="$product->exists ? 'Ubah Produk' : 'Tambah Produk'" :subtitle="$product->exists ? $product->sku : 'Lengkapi data produk. Stok awal dicatat lewat penerimaan barang atau stok opname.'" :back="$product->exists ? route('products.show', $product) : route('products.index')" />

<form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" enctype="multipart/form-data" class="grid gap-6 xl:grid-cols-[1fr_20rem]" x-data="{ type: '{{ old('type', $product->type) }}' }">
    @csrf
    @if ($product->exists)@method('PUT')@endif
    <div class="space-y-6">
        <div class="card card-pad">
            <h2 class="card-title mb-4">Informasi Dasar</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="name" label="Nama Produk" :value="$product->name" required span="2" maxlength="150" />
                <x-input name="sku" label="SKU" :value="$product->sku" hint="Kosongkan untuk dibuat otomatis" maxlength="40" />
                <x-input name="barcode" label="Barcode (opsional)" :value="$product->barcode" maxlength="60" />
                <x-select name="type" label="Jenis" required x-model="type"><option value="goods">Barang (stok dikelola)</option><option value="service">Jasa (tanpa stok)</option></x-select>
                <x-select name="unit_id" label="Satuan"><option value="">—</option>@foreach ($units as $u)<option value="{{ $u->id }}" @selected(old('unit_id', $product->unit_id) == $u->id)>{{ $u->name }} ({{ $u->short }})</option>@endforeach</x-select>
                <x-select name="category_id" label="Kategori" span="2"><option value="">—</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</x-select>
                <x-textarea name="description" label="Deskripsi" :value="$product->description" span="2" rows="3" maxlength="2000" />
            </div>
        </div>
        <div class="card card-pad">
            <h2 class="card-title mb-4">Harga & Stok</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="buy_price" type="number" step="any" min="0" label="Harga Beli Terakhir (Rp)" :value="$product->buy_price ?? 0" required hint="Biaya rata-rata dihitung otomatis dari penerimaan barang." />
                <x-input name="sell_price" type="number" step="any" min="0" label="Harga Jual (Rp)" :value="$product->sell_price ?? 0" required />
                <div x-show="type === 'goods'"><x-input name="min_stock" type="number" step="any" min="0" label="Stok Minimum" :value="$product->min_stock" hint="Peringatan muncul saat stok ≤ nilai ini" /></div>
            </div>
            <div class="mt-5 flex flex-wrap gap-6">
                <label class="flex cursor-pointer items-center gap-2.5 text-sm font-medium text-slate-700 dark:text-slate-300"><input type="checkbox" name="is_taxable" value="1" class="check" @checked(old('is_taxable', $product->is_taxable ?? true))> Kena PPN ({{ setting('tax_rate', 11) }}%)</label>
                <label class="flex cursor-pointer items-center gap-2.5 text-sm font-medium text-slate-700 dark:text-slate-300"><input type="checkbox" name="is_active" value="1" class="check" @checked(old('is_active', $product->is_active ?? true))> Produk aktif</label>
            </div>
        </div>
    </div>
    <aside class="space-y-4 xl:sticky xl:top-24 xl:self-start">
        <div class="card card-pad" x-data="{ preview: @js($product->imageUrl()) }">
            <h2 class="card-title mb-3">Foto Produk</h2>
            <div class="flex aspect-square items-center justify-center overflow-hidden rounded-2xl bg-slate-100 ring-1 ring-slate-200 dark:bg-white/5 dark:ring-white/10">
                <template x-if="preview"><img :src="preview" class="size-full object-cover" alt=""></template>
                <template x-if="!preview"><x-icon name="image-plus" class="size-10 text-slate-300" /></template>
            </div>
            <input type="file" name="image" accept="image/*" class="mt-3 block w-full text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 dark:file:bg-white/10 dark:file:text-indigo-300"
                @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : preview">
            @error('image')<p class="error-text">{{ $message }}</p>@enderror
            @if ($product->image)<label class="mt-3 flex items-center gap-2 text-sm text-slate-500"><input type="checkbox" name="remove_image" value="1" class="check"> Hapus foto</label>@endif
            <button class="btn btn-primary mt-5 w-full py-3"><x-icon name="check" class="size-4" /> Simpan</button>
            <a href="{{ $product->exists ? route('products.show', $product) : route('products.index') }}" class="btn btn-secondary mt-2 w-full">Batal</a>
        </div>
    </aside>
</form>
@endsection
