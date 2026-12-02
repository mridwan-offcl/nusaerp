<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $doc->number }} — {{ $cfg['label'] }}</title>
    <style>
        @page { margin: 26px 30px 36px; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10.5px; color: #0f172a; margin: 0; {{ $pdf ? '' : 'padding: 24px; background: #f1f5f9;' }} }
        .sheet { {{ $pdf ? '' : 'max-width: 820px; margin: 0 auto; background: #fff; padding: 34px 38px; box-shadow: 0 10px 40px rgba(15,23,42,.12); border-radius: 8px;' }} }
        table { border-collapse: collapse; width: 100%; }
        .head td { vertical-align: top; padding: 0; }
        .company { font-size: 16px; font-weight: bold; color: #4338ca; margin: 0 0 2px; }
        .muted { color: #64748b; }
        .title { text-align: right; }
        .title h1 { font-size: 20px; margin: 0; letter-spacing: .5px; color: #0f172a; }
        .title .no { font-size: 12px; font-weight: bold; color: #4338ca; margin-top: 3px; }
        .rule { border: 0; border-top: 3px solid #4f46e5; margin: 10px 0 14px; }
        .meta td { vertical-align: top; padding: 0 12px 0 0; width: 50%; }
        .box { border: 1px solid #e2e8f0; border-radius: 6px; padding: 9px 11px; }
        .label { font-size: 8.5px; text-transform: uppercase; letter-spacing: .6px; color: #64748b; margin-bottom: 3px; }
        table.items { margin-top: 14px; }
        table.items th { background: #4f46e5; color: #fff; padding: 7px 6px; font-size: 9px; text-align: left; text-transform: uppercase; letter-spacing: .4px; }
        table.items td { padding: 7px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        table.items tr:nth-child(even) td { background: #f8fafc; }
        .r { text-align: right; } .c { text-align: center; }
        .totals { width: 280px; margin: 12px 0 0 auto; }
        .totals td { padding: 4px 6px; }
        .totals .grand td { border-top: 2px solid #4f46e5; font-size: 13px; font-weight: bold; padding-top: 7px; }
        .sign { margin-top: 38px; }
        .sign td { text-align: center; width: 33%; font-size: 10px; }
        .sign .line { margin-top: 52px; border-top: 1px solid #94a3b8; width: 70%; margin-left: auto; margin-right: auto; padding-top: 4px; font-weight: bold; }
        .stamp { display: inline-block; border: 2px solid #10b981; color: #059669; padding: 2px 10px; font-weight: bold; letter-spacing: 1px; transform: rotate(-4deg); border-radius: 4px; margin-top: 6px; }
        .toolbar { max-width: 820px; margin: 0 auto 14px; display: flex; gap: 8px; }
        .toolbar button, .toolbar a { background: #4f46e5; color: #fff; border: 0; border-radius: 8px; padding: 9px 16px; font: 600 13px/1 system-ui, sans-serif; text-decoration: none; cursor: pointer; }
        .toolbar a.alt { background: #fff; color: #334155; border: 1px solid #cbd5e1; }
        @media print { body { background: #fff; padding: 0; } .sheet { box-shadow: none; padding: 0; max-width: none; } .toolbar { display: none; } }
    </style>
</head>
<body>
@php
    $inventoryDoc = in_array($doc->type, ['transfer', 'adjustment']);
    $partyLabel = $cfg['party'] === 'customer' ? 'Pelanggan' : 'Pemasok';
    $party = $doc->party();
@endphp
@unless ($pdf)
    <div class="toolbar"><button onclick="window.print()">🖨️ Cetak</button><a class="alt" href="javascript:history.back()">← Kembali</a></div>
@endunless
<div class="sheet">
    <table class="head"><tr>
        <td style="width:58%">
            <p class="company">{{ setting('company_name') }}</p>
            <div class="muted">{{ setting('company_address') }}</div>
            <div class="muted">Telp. {{ setting('company_phone') }} · {{ setting('company_email') }}</div>
            @if (setting('company_npwp'))<div class="muted">NPWP {{ setting('company_npwp') }}</div>@endif
        </td>
        <td class="title"><h1>{{ strtoupper($cfg['label']) }}</h1><div class="no">{{ $doc->number }}</div>
            @if (in_array($doc->status, ['paid', 'posted', 'completed']))<div class="stamp">{{ strtoupper($doc->statusLabel()) }}</div>@elseif (in_array($doc->status, ['void', 'cancelled', 'rejected']))<div class="stamp" style="border-color:#f43f5e;color:#e11d48">{{ strtoupper($doc->statusLabel()) }}</div>@endif</td>
    </tr></table>
    <hr class="rule">

    <table class="meta"><tr>
        <td>@if ($party)<div class="box"><div class="label">{{ $partyLabel }}</div><b>{{ $party->name }}</b><div class="muted">{{ $party->address }} {{ $party->city }}</div>@if ($party->phone)<div class="muted">Telp. {{ $party->phone }}</div>@endif @if ($party->npwp)<div class="muted">NPWP {{ $party->npwp }}</div>@endif</div>
            @else<div class="box"><div class="label">Gudang</div><b>{{ $doc->warehouse?->name }}</b>@if ($doc->warehouseTo)<div class="muted">→ {{ $doc->warehouseTo->name }}</div>@endif</div>@endif</td>
        <td><div class="box">
            <table><tr><td class="muted" style="width:42%">Tanggal</td><td><b>{{ tgl($doc->date, 'd F Y') }}</b></td></tr>
                @if ($doc->due_date)<tr><td class="muted">Jatuh tempo</td><td><b>{{ tgl($doc->due_date, 'd F Y') }}</b></td></tr>@endif
                @if ($doc->reference)<tr><td class="muted">Referensi</td><td>{{ $doc->reference }}</td></tr>@endif
                @if ($doc->parent)<tr><td class="muted">Dokumen sumber</td><td>{{ $doc->parent->number }}</td></tr>@endif
                @if ($doc->warehouse && $party)<tr><td class="muted">Gudang</td><td>{{ $doc->warehouse->name }}</td></tr>@endif
                <tr><td class="muted">Status</td><td><b>{{ $doc->statusLabel() }}</b></td></tr></table></div></td>
    </tr></table>

    <table class="items">
        <thead><tr><th style="width:24px">#</th><th>Produk</th><th class="r">{{ $doc->type === 'adjustment' ? 'Fisik' : 'Jumlah' }}</th>
            @if ($doc->type === 'adjustment')<th class="r">Sistem</th><th class="r">Selisih</th>@endif
            @unless ($inventoryDoc)<th class="r">Harga</th><th class="r">Disc</th><th class="r">Subtotal</th>@endunless</tr></thead>
        <tbody>
        @foreach ($doc->items as $n => $i)
            <tr><td>{{ $n + 1 }}</td><td><b>{{ $i->product?->name }}</b><div class="muted">{{ $i->product?->sku }}</div></td>
                <td class="r">{{ qty($i->quantity) }} {{ $i->product?->unit?->short }}</td>
                @if ($doc->type === 'adjustment')<td class="r">{{ qty($i->qty_system) }}</td><td class="r">{{ qty($i->quantity - $i->qty_system) }}</td>@endif
                @unless ($inventoryDoc)<td class="r">{{ rupiah($i->unit_price) }}</td><td class="r">{{ $i->discount_pct > 0 ? qty($i->discount_pct).'%' : '' }}</td><td class="r">{{ rupiah($i->line_total) }}</td>@endunless</tr>
        @endforeach
        </tbody>
    </table>

    @unless ($inventoryDoc)
        <table class="totals">
            <tr><td class="muted">Subtotal</td><td class="r">{{ rupiah($doc->subtotal) }}</td></tr>
            <tr><td class="muted">PPN</td><td class="r">{{ rupiah($doc->tax_total) }}</td></tr>
            <tr class="grand"><td>TOTAL</td><td class="r">{{ rupiah($doc->total) }}</td></tr>
            @if ($doc->isInvoice())
                <tr><td class="muted">Dibayar</td><td class="r">{{ rupiah($doc->paid) }}</td></tr>
                @if ($doc->credited > 0)<tr><td class="muted">Retur</td><td class="r">{{ rupiah($doc->credited) }}</td></tr>@endif
                <tr><td><b>Sisa tagihan</b></td><td class="r"><b>{{ rupiah($doc->outstanding()) }}</b></td></tr>
            @endif
        </table>
    @endunless

    @if ($doc->notes)<div class="box" style="margin-top:14px"><div class="label">Catatan</div>{{ $doc->notes }}</div>@endif

    <table class="sign"><tr>
        <td>Dibuat oleh<div class="line">{{ $doc->creator?->name ?? '..............' }}</div></td>
        <td>@if ($doc->approver)Disetujui oleh<div class="line">{{ $doc->approver->name }}</div>@else Disetujui oleh<div class="line">..............</div>@endif</td>
        <td>{{ in_array($doc->type, ['delivery', 'goods_receipt']) ? 'Penerima' : ($cfg['party'] === 'none' ? 'Mengetahui' : $partyLabel) }}<div class="line">..............</div></td>
    </tr></table>
    <p class="muted" style="margin-top:18px;text-align:center;font-size:8.5px">Dicetak {{ now()->translatedFormat('d F Y H:i') }} · {{ config('app.name') }}</p>
</div>
</body>
</html>
