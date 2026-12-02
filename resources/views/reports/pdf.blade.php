<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 28px 30px 40px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #0f172a; }
        .head { border-bottom: 3px solid #4f46e5; padding-bottom: 8px; margin-bottom: 12px; }
        .head table { width: 100%; border: 0; } .head td { border: 0; padding: 0; vertical-align: top; }
        h1 { font-size: 15px; margin: 0; } h2 { font-size: 13px; margin: 0; color: #4f46e5; text-align: right; }
        .muted { color: #64748b; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #4f46e5; color: #fff; padding: 6px 5px; text-align: left; font-size: 8.5px; }
        table.data td { padding: 5px; border-bottom: 1px solid #e2e8f0; }
        table.data tr:nth-child(even) td { background: #f8fafc; }
        tr.head-row td { background: #eef2ff !important; font-weight: bold; color: #3730a3; }
        tr.total-row td { font-weight: bold; }
        tr.grand-row td { font-weight: bold; background: #e0e7ff !important; border-top: 1px solid #4f46e5; }
        .r { text-align: right; }
        tfoot td { font-weight: bold; background: #eef2ff !important; border-top: 2px solid #4f46e5; }
        .foot { position: fixed; bottom: -22px; left: 0; right: 0; font-size: 8px; color: #94a3b8; text-align: center; }
    </style>
</head>
<body>
<div class="head">
    <table><tr>
        <td><h1>{{ setting('company_name') }}</h1><div class="muted">{{ setting('company_address') }} · {{ setting('company_phone') }}</div></td>
        <td><h2>{{ strtoupper($title) }}</h2><div class="muted" style="text-align:right">{{ $subtitle }}</div></td>
    </tr></table>
</div>

<table class="data">
    <thead><tr>@foreach ($columns as $c)<th class="{{ ($c['align'] ?? '') === 'right' ? 'r' : '' }}">{{ $c['label'] }}</th>@endforeach</tr></thead>
    <tbody>
    @foreach ($rows as $row)
        @php $style = $row['_style'] ?? null; @endphp
        <tr class="{{ $style ? $style.'-row' : '' }}">@foreach ($columns as $c)<td class="{{ ($c['align'] ?? '') === 'right' ? 'r' : '' }}" @if ($loop->first && ! empty($row['_indent'])) style="padding-left: {{ 5 + $row['_indent'] * 12 }}px" @endif>{{ report_cell($c['type'] ?? 'text', $row[$c['key']] ?? '') }}</td>@endforeach</tr>
    @endforeach
    </tbody>
    @if (! empty($totals) && count($rows))
        <tfoot><tr>@foreach ($columns as $c)<td class="{{ ($c['align'] ?? '') === 'right' ? 'r' : '' }}">{{ isset($totals[$c['key']]) ? report_cell($c['type'] ?? 'text', $totals[$c['key']]) : '' }}</td>@endforeach</tr></tfoot>
    @endif
</table>
@if (! empty($note))<p style="margin-top:8px;font-weight:bold;color:#3730a3">{{ $note }}</p>@endif
<p class="muted" style="margin-top:10px">Dicetak {{ now()->translatedFormat('d F Y H:i') }} oleh {{ auth()->user()->name }} · {{ count($rows) }} baris</p>
<div class="foot">{{ config('app.name') }} · {{ setting('company_name') }}</div>
</body>
</html>
