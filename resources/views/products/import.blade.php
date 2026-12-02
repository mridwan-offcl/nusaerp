@extends('layouts.app')
@section('title', 'Import Produk')

@section('content')
<x-page-header title="Import Produk (CSV)" subtitle="Tambah atau perbarui banyak produk sekaligus. SKU yang sudah ada akan diperbarui." :back="route('products.index')" />

<div class="grid gap-6 lg:grid-cols-2">
    <div class="card card-pad">
        <h2 class="card-title mb-1">1. Unduh template</h2>
        <p class="prose-sm-muted mb-4">Isi file CSV mengikuti kolom pada template. Pemisah titik koma (;) atau koma (,) sama-sama dikenali.</p>
        <a href="{{ route('products.template') }}" class="btn btn-secondary"><x-icon name="download" class="size-4" /> Unduh Template CSV</a>
        <div class="mt-5 rounded-xl bg-slate-50 p-4 text-xs text-slate-600 dark:bg-white/[0.04] dark:text-slate-300">
            <p class="mb-2 font-semibold">Kolom:</p>
            <p class="font-mono leading-relaxed">SKU · Barcode · Nama · Kategori · Satuan · Tipe (barang/jasa) · Harga Beli · Harga Jual · Stok Minimum · Kena Pajak (ya/tidak) · Deskripsi</p>
            <p class="mt-3">Kategori & satuan yang belum ada dibuat otomatis. Stok awal <b>tidak</b> diimpor — catat lewat penerimaan barang atau stok opname agar jurnal persediaan ikut terbentuk.</p>
        </div>
    </div>
    <div class="card card-pad">
        <h2 class="card-title mb-1">2. Unggah file</h2>
        <form method="POST" action="{{ route('products.import.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">@csrf
            <input type="file" name="file" accept=".csv,.txt" required class="block w-full text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-indigo-700 dark:file:bg-white/10 dark:file:text-indigo-300">
            @error('file')<p class="error-text">{{ $message }}</p>@enderror
            <button class="btn btn-primary"><x-icon name="upload" class="size-4" /> Import Sekarang</button>
        </form>
        @if (session('import_errors'))
            <div class="mt-5 rounded-xl bg-rose-500/10 p-4 text-sm text-rose-800 dark:text-rose-200"><p class="mb-2 font-semibold">Baris yang gagal:</p><ul class="list-inside list-disc space-y-1">@foreach (session('import_errors') as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif
    </div>
</div>
@endsection
