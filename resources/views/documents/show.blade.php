@extends('layouts.app')
@section('title', $doc->number)

@section('content')
@php
    $isInvoice = $doc->isInvoice();
    $isOrder = in_array($type, ['purchase_order', 'sales_order']);
    $inventoryDoc = in_array($type, ['transfer', 'adjustment']);
    $party = $cfg['party'];
    $itemsLeft = $doc->items->sum(fn ($i) => max(0, $i->quantity - $i->qty_done));
    $billable = $doc->items->sum(fn ($i) => max(0, $i->qty_done - $i->qty_billed));
    $canAct = in_array($doc->status, ['approved', 'partial']);
    $hasChildren = $doc->children->isNotEmpty();
@endphp

<x-page-header :title="$doc->number" :subtitle="$cfg['label'].' · '.tgl($doc->date, 'd F Y')" :back="route('documents.index', $slug)">
    <x-slot:actions>
        <x-doc-status :doc="$doc" class="!px-3 !py-1.5 !text-sm" />
        <a href="{{ route('documents.print', ['slug' => $slug, 'document' => $doc]) }}" target="_blank" class="btn btn-secondary"><x-icon name="printer" class="size-4" /> Cetak</a>
        <a href="{{ route('documents.pdf', ['slug' => $slug, 'document' => $doc]) }}" class="btn btn-secondary"><x-icon name="file-down" class="size-4" /> PDF</a>
    </x-slot:actions>
</x-page-header>

{{-- Kotak aksi --}}
<div class="mb-6 flex flex-wrap items-center gap-2" x-data="{ reject: false, pay: false }">
    @if ($doc->status === 'pending' && $perms['approve'])
        @if ($selfApproval)
            <p class="inline-flex items-center gap-2 rounded-xl bg-amber-500/10 px-3 py-2 text-sm text-amber-800 dark:text-amber-200"><x-icon name="shield-check" class="size-4" /> Anda pembuat dokumen ini — persetujuan harus dilakukan pengguna lain.</p>
        @else
            <form method="POST" action="{{ route('documents.approve', ['slug' => $slug, 'document' => $doc]) }}" data-confirm="Setujui {{ strtolower($cfg['label']) }} {{ $doc->number }}?@if ($type === 'adjustment') Stok & jurnal akan langsung disesuaikan.@endif" data-confirm-title="Setujui Dokumen" data-confirm-button="Ya, setujui" data-confirm-tone="primary">@csrf
                <button class="btn btn-success"><x-icon name="check" class="size-4" /> Setujui</button></form>
            <button type="button" class="btn btn-danger" @click="reject = true"><x-icon name="x" class="size-4" /> Tolak</button>
        @endif
    @endif

    @if ($type === 'purchase_request' && $doc->status === 'approved' && $perms['create'])
        <a href="{{ route('documents.create', ['slug' => 'purchase-orders', 'from' => $doc->id]) }}" class="btn btn-primary"><x-icon name="shopping-bag" class="size-4" /> Buat Purchase Order</a>
    @endif
    @if ($type === 'quotation' && $perms['create'])
        @if ($doc->status === 'draft')
            <form method="POST" action="{{ route('documents.status', ['slug' => $slug, 'document' => $doc]) }}">@csrf<input type="hidden" name="status" value="sent"><button class="btn btn-secondary"><x-icon name="send" class="size-4" /> Tandai Terkirim</button></form>
        @endif
        @if (in_array($doc->status, ['draft', 'sent']))
            <form method="POST" action="{{ route('documents.status', ['slug' => $slug, 'document' => $doc]) }}">@csrf<input type="hidden" name="status" value="accepted"><button class="btn btn-success"><x-icon name="check" class="size-4" /> Diterima Klien</button></form>
            <form method="POST" action="{{ route('documents.status', ['slug' => $slug, 'document' => $doc]) }}">@csrf<input type="hidden" name="status" value="rejected"><button class="btn btn-secondary"><x-icon name="x" class="size-4" /> Ditolak Klien</button></form>
        @endif
        @if (in_array($doc->status, ['draft', 'sent', 'accepted']))
            <a href="{{ route('documents.create', ['slug' => 'sales-orders', 'from' => $doc->id]) }}" class="btn btn-primary"><x-icon name="shopping-bag" class="size-4" /> Jadikan Pesanan Penjualan</a>
        @endif
    @endif

    @if ($type === 'purchase_order' && $canAct)
        @if ($perms['receive'] && $itemsLeft > 0)<a href="{{ route('documents.fulfill', ['slug' => 'goods-receipts', 'parent' => $doc->id]) }}" class="btn btn-primary"><x-icon name="package-plus" class="size-4" /> Terima Barang</a>@endif
        @if ($perms['billing'] && $billable > 0)<a href="{{ route('documents.fulfill', ['slug' => 'purchase-invoices', 'parent' => $doc->id]) }}" class="btn btn-secondary"><x-icon name="receipt" class="size-4" /> Buat Faktur Pembelian</a>@endif
    @endif
    @if ($type === 'purchase_order' && $doc->status === 'completed' && $perms['billing'] && $billable > 0)
        <a href="{{ route('documents.fulfill', ['slug' => 'purchase-invoices', 'parent' => $doc->id]) }}" class="btn btn-primary"><x-icon name="receipt" class="size-4" /> Buat Faktur Pembelian</a>
    @endif
    @if ($type === 'sales_order' && $canAct)
        @if ($perms['deliver'] && $itemsLeft > 0)<a href="{{ route('documents.fulfill', ['slug' => 'deliveries', 'parent' => $doc->id]) }}" class="btn btn-primary"><x-icon name="truck" class="size-4" /> Buat Surat Jalan</a>@endif
        @if ($perms['billing'] && $billable > 0)<a href="{{ route('documents.fulfill', ['slug' => 'sales-invoices', 'parent' => $doc->id]) }}" class="btn btn-secondary"><x-icon name="receipt" class="size-4" /> Buat Faktur Penjualan</a>@endif
    @endif
    @if ($type === 'sales_order' && $doc->status === 'completed' && $perms['billing'] && $billable > 0)
        <a href="{{ route('documents.fulfill', ['slug' => 'sales-invoices', 'parent' => $doc->id]) }}" class="btn btn-primary"><x-icon name="receipt" class="size-4" /> Buat Faktur Penjualan</a>
    @endif

    @if ($isInvoice && in_array($doc->status, ['open', 'partial']))
        @if ($perms['finance'])<button type="button" class="btn btn-success" @click="pay = true"><x-icon name="wallet" class="size-4" /> Catat {{ $type === 'sales_invoice' ? 'Penerimaan' : 'Pembayaran' }}</button>@endif
        @if ($type === 'sales_invoice' && $perms['deliver'])<a href="{{ route('documents.fulfill', ['slug' => 'sales-returns', 'parent' => $doc->id]) }}" class="btn btn-secondary"><x-icon name="rewind" class="size-4" /> Retur Penjualan</a>@endif
        @if ($type === 'purchase_invoice' && $perms['receive'])<a href="{{ route('documents.fulfill', ['slug' => 'purchase-returns', 'parent' => $doc->id]) }}" class="btn btn-secondary"><x-icon name="rewind" class="size-4" /> Retur Pembelian</a>@endif
        @if ($perms['billing'] && $doc->paid == 0 && $doc->credited == 0)
            <form method="POST" action="{{ route('documents.void', ['slug' => $slug, 'document' => $doc]) }}" data-confirm="Batalkan faktur {{ $doc->number }}? Jurnal akan dibalik dan jumlah pada dokumen sumber dikembalikan." data-confirm-title="Batalkan Faktur" data-confirm-button="Ya, batalkan">@csrf
                <button class="btn btn-ghost text-rose-600"><x-icon name="ban" class="size-4" /> Batalkan Faktur</button></form>
        @endif
    @endif

    @if ($canCancel)
        <form method="POST" action="{{ route('documents.cancel', ['slug' => $slug, 'document' => $doc]) }}" data-confirm="Batalkan {{ strtolower($cfg['label']) }} {{ $doc->number }}?" data-confirm-title="Batalkan Dokumen" data-confirm-button="Ya, batalkan">@csrf
            <button class="btn btn-ghost text-rose-600"><x-icon name="ban" class="size-4" /> Batalkan Dokumen</button></form>
    @endif

    {{-- modal tolak --}}
    <x-modal show="reject" title="Tolak Dokumen" width="max-w-md">
        <form method="POST" action="{{ route('documents.reject', ['slug' => $slug, 'document' => $doc]) }}" class="space-y-4">@csrf
            <x-textarea name="reason" label="Alasan penolakan" rows="3" maxlength="250" required />
            <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="reject = false">Batal</button><button class="btn btn-danger">Tolak Dokumen</button></div>
        </form>
    </x-modal>

    {{-- modal pembayaran --}}
    @if ($isInvoice && $perms['finance'])
        <x-modal show="pay" :title="$type === 'sales_invoice' ? 'Catat Penerimaan Pembayaran' : 'Catat Pembayaran ke Pemasok'" width="max-w-lg">
            @include('documents._payment-form', ['doc' => $doc, 'cashAccounts' => $cashAccounts, 'close' => 'pay = false'])
        </x-modal>
    @endif
</div>

@if ($creditInfo)
    <div class="mb-6 flex items-start gap-3 rounded-2xl bg-amber-500/10 p-4 text-sm text-amber-900 ring-1 ring-amber-500/25 dark:text-amber-100">
        <x-icon name="triangle-alert" class="mt-0.5 size-5 shrink-0" />
        <p><b>Pesanan tertahan limit kredit.</b> Limit {{ rupiah($creditInfo['limit']) }} · piutang saat ini {{ rupiah($creditInfo['receivable']) }} · pesanan ini {{ rupiah($doc->total) }} → total {{ rupiah($creditInfo['receivable'] + $doc->total) }}. Setujui hanya bila sudah ada kebijakan khusus untuk pelanggan ini.</p>
    </div>
@endif
@if ($doc->status === 'rejected' && $doc->reject_reason)
    <div class="mb-6 flex items-start gap-3 rounded-2xl bg-rose-500/10 p-4 text-sm text-rose-900 ring-1 ring-rose-500/25 dark:text-rose-100"><x-icon name="circle-x" class="mt-0.5 size-5 shrink-0" /><p><b>Ditolak oleh {{ $doc->approver?->name }}:</b> {{ $doc->reject_reason }}</p></div>
@endif

<div class="grid gap-6 xl:grid-cols-[1fr_20rem]">
    <div class="space-y-6">
        <div class="card">
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Produk</th>
                        <th class="num">{{ $type === 'adjustment' ? 'Fisik' : 'Jumlah' }}</th>
                        @if ($type === 'adjustment')<th class="num">Sistem</th><th class="num">Selisih</th>@endif
                        @if ($isOrder)<th class="num">{{ $type === 'purchase_order' ? 'Diterima' : 'Terkirim' }}</th><th class="num">Ditagihkan</th>@endif
                        @if (in_array($type, ['sales_invoice', 'purchase_invoice', 'sales_return', 'purchase_return']))<th class="num">Diretur</th>@endif
                        @if (! $inventoryDoc)<th class="num">Harga</th><th class="num">Disc</th><th class="num">Subtotal</th>@endif
                    </tr></thead>
                    <tbody>
                    @foreach ($doc->items as $i)
                        @php $diff = $i->quantity - (float) $i->qty_system; @endphp
                        <tr>
                            <td><div class="flex items-center gap-3"><x-product-thumb :product="$i->product" size="size-9" /><div><a href="{{ route('products.show', $i->product_id) }}" class="font-medium text-slate-900 hover:text-indigo-600 dark:text-white">{{ $i->product?->name }}</a><p class="font-mono text-xs text-slate-500">{{ $i->product?->sku }}</p></div></div></td>
                            <td class="num">{{ qty($i->quantity) }} <span class="text-xs text-slate-400">{{ $i->product?->unit?->short }}</span></td>
                            @if ($type === 'adjustment')<td class="num">{{ qty($i->qty_system) }}</td><td class="num font-semibold {{ $diff < 0 ? 'text-rose-600' : ($diff > 0 ? 'text-emerald-600' : 'text-slate-400') }}">{{ $diff > 0 ? '+' : '' }}{{ qty($diff) }}</td>@endif
                            @if ($isOrder)
                                <td class="num"><span class="{{ $i->qty_done + 0.0001 >= $i->quantity ? 'font-semibold text-emerald-600' : '' }}">{{ qty($i->qty_done) }}</span></td><td class="num">{{ qty($i->qty_billed) }}</td>
                            @endif
                            @if (in_array($type, ['sales_invoice', 'purchase_invoice', 'sales_return', 'purchase_return']))<td class="num">{{ $i->qty_returned > 0 ? qty($i->qty_returned) : '—' }}</td>@endif
                            @if (! $inventoryDoc)<td class="num">{{ rupiah($i->unit_price) }}</td><td class="num">{{ $i->discount_pct > 0 ? qty($i->discount_pct).'%' : '—' }}</td><td class="num font-semibold text-slate-900 dark:text-white">{{ rupiah($i->line_total) }}</td>@endif
                        </tr>
                    @endforeach
                    </tbody>
                    @if (! $inventoryDoc)
                    <tfoot>
                        @php $span = 4 + ($isOrder ? 2 : 0) + (in_array($type, ['sales_invoice', 'purchase_invoice', 'sales_return', 'purchase_return']) ? 1 : 0); @endphp
                        <tr class="text-sm"><td colspan="{{ $span }}" class="px-4 pt-4 pb-1 text-right text-slate-500">Subtotal</td><td class="num px-4 pt-4 pb-1 font-semibold">{{ rupiah($doc->subtotal) }}</td></tr>
                        <tr class="text-sm"><td colspan="{{ $span }}" class="px-4 py-1 text-right text-slate-500">PPN</td><td class="num px-4 py-1 font-semibold">{{ rupiah($doc->tax_total) }}</td></tr>
                        <tr><td colspan="{{ $span }}" class="px-4 py-2 text-right font-semibold text-slate-900 dark:text-white">Total</td><td class="num px-4 py-2 text-lg font-bold text-slate-900 dark:text-white">{{ rupiah($doc->total) }}</td></tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>

        @if ($isInvoice)
            <div class="card">
                <div class="flex items-center justify-between p-5 pb-3"><h2 class="card-title">Riwayat {{ $type === 'sales_invoice' ? 'Penerimaan' : 'Pembayaran' }}</h2></div>
                <div class="table-wrap"><table class="table">
                    <thead><tr><th>Nomor</th><th>Tanggal</th><th>Akun</th><th>Metode</th><th>Referensi</th><th class="num">Jumlah</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($doc->payments as $p)
                        <tr class="{{ $p->status === 'void' ? 'opacity-50' : '' }}"><td class="font-mono text-[13px] font-semibold {{ $p->status === 'void' ? 'line-through' : '' }}">{{ $p->number }}</td><td>{{ tgl($p->date) }}</td><td>{{ $p->account->name }}</td><td>{{ \App\Models\Payment::METHODS[$p->method] ?? $p->method }}</td><td>{{ $p->reference ?: '—' }}</td>
                            <td class="num font-semibold">{{ rupiah($p->amount) }}</td>
                            <td class="text-right">@if ($p->status === 'posted' && $perms['finance'])<form method="POST" action="{{ route('payments.void', $p) }}" class="inline" data-confirm="Batalkan pembayaran {{ $p->number }}? Jurnal akan dibalik." data-confirm-title="Batalkan Pembayaran" data-confirm-button="Ya, batalkan">@csrf<button class="btn-icon hover:!text-rose-600" title="Batalkan"><x-icon name="ban" class="size-4" /></button></form>@elseif ($p->status === 'void')<x-badge tone="slate">Batal</x-badge>@endif</td></tr>
                    @empty
                        <tr><td colspan="7"><x-empty icon="wallet" title="Belum ada pembayaran" /></td></tr>
                    @endforelse
                    </tbody></table></div>
            </div>
        @endif
    </div>

    <aside class="space-y-4">
        @if ($isInvoice)
            <div class="card card-pad">
                <h2 class="card-title mb-3">Status Tagihan</h2>
                <dl class="space-y-2.5 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Total faktur</dt><dd class="font-semibold tabular-nums">{{ rupiah($doc->total) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Dibayar</dt><dd class="font-semibold tabular-nums text-emerald-600">{{ rupiah($doc->paid) }}</dd></div>
                    @if ($doc->credited > 0)<div class="flex justify-between"><dt class="text-slate-500">Retur / kredit</dt><dd class="font-semibold tabular-nums text-sky-600">{{ rupiah($doc->credited) }}</dd></div>@endif
                    <div class="divider"></div>
                    <div class="flex justify-between"><dt class="font-semibold text-slate-900 dark:text-white">Sisa tagihan</dt><dd class="text-lg font-bold tabular-nums {{ $doc->outstanding() > 0 ? 'text-amber-600' : 'text-emerald-600' }}">{{ rupiah($doc->outstanding()) }}</dd></div>
                    @if ($doc->due_date)<div class="flex justify-between"><dt class="text-slate-500">Jatuh tempo</dt><dd class="font-semibold {{ $doc->isOverdue() ? 'text-rose-600' : '' }}">{{ tgl($doc->due_date) }}@if ($doc->isOverdue()) ({{ (int) $doc->due_date->diffInDays(today()) }} hari lewat)@endif</dd></div>@endif
                </dl>
                @if ($doc->total > 0)<div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-white/10"><div class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-emerald-600" style="width: {{ min(100, ($doc->paid + $doc->credited) / $doc->total * 100) }}%"></div></div>@endif
            </div>
        @endif

        <div class="card card-pad">
            <h2 class="card-title mb-3">Detail</h2>
            <dl class="space-y-3 text-sm">
                @if ($party !== 'none' && $doc->party())
                    <div><dt class="text-xs text-slate-500">{{ $party === 'customer' ? 'Pelanggan' : 'Pemasok' }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-white"><a href="{{ route($party === 'customer' ? 'customers.show' : 'suppliers.show', $doc->party()->id) }}" class="hover:text-indigo-600">{{ $doc->party()->name }}</a></dd>
                        @if ($doc->party()->address)<dd class="text-xs text-slate-500">{{ $doc->party()->address }}</dd>@endif</div>
                @endif
                @if ($doc->warehouse)<div><dt class="text-xs text-slate-500">Gudang</dt><dd class="font-medium">{{ $doc->warehouse->name }}@if ($doc->warehouseTo) <x-icon name="arrow-right" class="inline size-3" /> {{ $doc->warehouseTo->name }}@endif</dd></div>@endif
                @if ($doc->reference)<div><dt class="text-xs text-slate-500">Referensi</dt><dd class="font-medium">{{ $doc->reference }}</dd></div>@endif
                @if ($doc->parent)<div><dt class="text-xs text-slate-500">Dokumen sumber</dt><dd><a href="{{ route('documents.show', ['slug' => $doc->parent->cfg()['route'], 'document' => $doc->parent]) }}" class="font-mono text-[13px] font-semibold text-indigo-600 hover:underline">{{ $doc->parent->number }}</a></dd></div>@endif
                <div><dt class="text-xs text-slate-500">Dibuat oleh</dt><dd class="font-medium">{{ $doc->creator?->name ?? '—' }} <span class="text-xs text-slate-400">· {{ $doc->created_at->diffForHumans() }}</span></dd></div>
                @if ($doc->approver && $doc->status !== 'rejected')<div><dt class="text-xs text-slate-500">Disetujui oleh</dt><dd class="font-medium">{{ $doc->approver->name }} <span class="text-xs text-slate-400">· {{ tgl($doc->approved_at, 'd M Y H:i') }}</span></dd></div>@endif
                @if ($doc->notes)<div><dt class="text-xs text-slate-500">Catatan</dt><dd class="whitespace-pre-line text-slate-700 dark:text-slate-300">{{ $doc->notes }}</dd></div>@endif
            </dl>
        </div>

        @if ($hasChildren)
            <div class="card card-pad">
                <h2 class="card-title mb-3">Dokumen Terkait</h2>
                <ul class="space-y-2">
                    @foreach ($doc->children->sortBy('date') as $c)
                        <li><a href="{{ route('documents.show', ['slug' => $c->cfg()['route'], 'document' => $c]) }}" class="flex items-center gap-3 rounded-xl p-2 transition hover:bg-slate-50 dark:hover:bg-white/5">
                            <span class="tone-{{ $c->cfg()['color'] }} tile size-9"><x-icon :name="$c->cfg()['icon']" class="size-4" /></span>
                            <span class="min-w-0 flex-1"><span class="block font-mono text-[13px] font-semibold text-slate-800 dark:text-slate-100">{{ $c->number }}</span><span class="text-xs text-slate-500">{{ $c->typeLabel() }} · {{ tgl($c->date, 'd M') }}</span></span>
                            <x-doc-status :doc="$c" /></a></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </aside>
</div>
@endsection
