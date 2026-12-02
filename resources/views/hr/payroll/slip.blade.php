<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Slip Gaji {{ $slip->employee->name }} — {{ $slip->run->periodLabel() }}</title>
    <style>
        @page { margin: 22px 28px; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #0f172a; margin: 0; {{ $pdf ? '' : 'padding: 24px; background: #f1f5f9;' }} }
        .sheet { {{ $pdf ? '' : 'max-width: 860px; margin: 0 auto; background: #fff; padding: 30px 34px; border-radius: 8px; box-shadow: 0 10px 40px rgba(15,23,42,.12);' }} }
        table { border-collapse: collapse; width: 100%; }
        .company { font-size: 15px; font-weight: bold; color: #4338ca; margin: 0; }
        .muted { color: #64748b; }
        h1 { font-size: 16px; margin: 0; text-align: right; letter-spacing: .5px; }
        .rule { border: 0; border-top: 3px solid #4f46e5; margin: 8px 0 12px; }
        .info td { padding: 2px 0; vertical-align: top; }
        .grid td { vertical-align: top; width: 50%; padding: 0 6px 0 0; }
        .grid td + td { padding: 0 0 0 6px; }
        .box { border: 1px solid #e2e8f0; border-radius: 6px; }
        .box h3 { margin: 0; padding: 6px 9px; background: #eef2ff; font-size: 9px; letter-spacing: .6px; text-transform: uppercase; color: #3730a3; border-radius: 6px 6px 0 0; }
        .box td { padding: 5px 9px; border-bottom: 1px solid #f1f5f9; }
        .r { text-align: right; }
        .total { margin-top: 10px; background: #4f46e5; color: #fff; border-radius: 6px; }
        .total td { padding: 9px 12px; font-size: 13px; font-weight: bold; }
        .toolbar { max-width: 860px; margin: 0 auto 14px; }
        .toolbar button { background: #4f46e5; color: #fff; border: 0; border-radius: 8px; padding: 9px 16px; font: 600 13px/1 system-ui, sans-serif; cursor: pointer; }
        @media print { body { background: #fff; padding: 0; } .sheet { box-shadow: none; padding: 0; max-width: none; } .toolbar { display: none; } }
    </style>
</head>
<body>
@unless ($pdf)<div class="toolbar"><button onclick="window.print()">🖨️ Cetak</button></div>@endunless
<div class="sheet">
    <table><tr><td><p class="company">{{ setting('company_name') }}</p><div class="muted">{{ setting('company_address') }}</div></td><td><h1>SLIP GAJI</h1><div class="muted" style="text-align:right">Periode {{ $slip->run->periodLabel() }}</div></td></tr></table>
    <hr class="rule">
    <table class="info"><tr>
        <td style="width:50%"><table><tr><td class="muted" style="width:90px">Nama</td><td><b>{{ $slip->employee->name }}</b></td></tr><tr><td class="muted">Kode</td><td>{{ $slip->employee->code }}</td></tr><tr><td class="muted">Jabatan</td><td>{{ $slip->employee->position?->name }}</td></tr></table></td>
        <td><table><tr><td class="muted" style="width:90px">Departemen</td><td>{{ $slip->employee->department?->name }}</td></tr><tr><td class="muted">Status pajak</td><td>{{ \App\Models\Employee::MARITAL[$slip->employee->marital_status] ?? '' }}</td></tr><tr><td class="muted">Tgl. bayar</td><td>{{ tgl($slip->run->pay_date) }}</td></tr></table></td>
    </tr></table>
    <table class="grid" style="margin-top:12px"><tr>
        <td><div class="box"><h3>Penghasilan</h3><table>
            <tr><td>Gaji pokok</td><td class="r">{{ rupiah($slip->basic) }}</td></tr><tr><td>Tunjangan tetap</td><td class="r">{{ rupiah($slip->allowance) }}</td></tr>
            <tr><td>Lembur</td><td class="r">{{ rupiah($slip->overtime) }}</td></tr><tr><td>Bonus / insentif</td><td class="r">{{ rupiah($slip->bonus) }}</td></tr>
            <tr><td><b>Total penghasilan</b></td><td class="r"><b>{{ rupiah($slip->gross) }}</b></td></tr></table></div></td>
        <td><div class="box"><h3>Potongan</h3><table>
            <tr><td>BPJS Kesehatan</td><td class="r">{{ rupiah($slip->bpjs_health) }}</td></tr><tr><td>BPJS Ketenagakerjaan</td><td class="r">{{ rupiah($slip->bpjs_labor) }}</td></tr>
            <tr><td>PPh 21 (estimasi)</td><td class="r">{{ rupiah($slip->tax) }}</td></tr><tr><td>Potongan absen ({{ $slip->absent_days }} hari)</td><td class="r">{{ rupiah($slip->absence_deduction) }}</td></tr>
            <tr><td><b>Total potongan</b></td><td class="r"><b>{{ rupiah($slip->deduction) }}</b></td></tr></table></div></td>
    </tr></table>
    <table class="total"><tr><td>GAJI BERSIH (TAKE HOME PAY)</td><td class="r">{{ rupiah($slip->net) }}</td></tr></table>
    <p class="muted" style="margin-top:14px;font-size:8.5px">Slip gaji ini dihasilkan otomatis oleh {{ config('app.name') }} dan sah tanpa tanda tangan. Dicetak {{ now()->translatedFormat('d F Y H:i') }}.</p>
</div>
</body>
</html>
