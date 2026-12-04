<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $type->label() }}</title>
    <style>
        @page { margin: 22px 26px 60px 26px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1e293b; }
        .kop { border-bottom: 2px solid #065f46; padding-bottom: 6px; margin-bottom: 10px; }
        .kop h1 { margin: 0; font-size: 14px; color: #065f46; }
        .kop h2 { margin: 2px 0 0; font-size: 11px; font-weight: normal; color: #334155; }
        .kop .sub { margin: 2px 0 0; font-size: 8px; color: #64748b; }
        .title { font-size: 12px; font-weight: bold; margin: 8px 0 2px; text-transform: uppercase; }
        .meta { font-size: 8.5px; color: #475569; margin-bottom: 8px; }
        table.summary { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.summary td { border: 1px solid #cbd5e1; padding: 4px 6px; background: #f8fafc; }
        table.summary td.label { color: #475569; width: 22%; }
        table.summary td.value { font-weight: bold; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data thead th {
            background: #065f46; color: #ffffff; font-size: 8.5px;
            padding: 5px 4px; text-align: left; border: 1px solid #064e3b;
        }
        table.data tbody td { padding: 4px; border: 1px solid #cbd5e1; vertical-align: top; }
        table.data tbody tr:nth-child(even) td { background: #f1f5f9; }
        .empty { padding: 30px; text-align: center; color: #64748b; border: 1px dashed #cbd5e1; }
        .footer { position: fixed; bottom: -45px; left: 0; right: 0; font-size: 8px; color: #94a3b8; }
        .signature { margin-top: 24px; width: 100%; }
        .signature td { width: 50%; font-size: 9px; text-align: center; vertical-align: top; }
        .signature .space { height: 46px; }
        .signature .name { font-weight: bold; text-decoration: underline; }
        .page { page-break-after: always; }
    </style>
</head>
<body>
    <div class="kop">
        <h1>SIMARGA — Sistem Manajemen Armada Garasi</h1>
        <h2>{{ $hospitalName }}</h2>
        <p class="sub">Laporan operasional kendaraan · Dicetak {{ $printedAt->translatedFormat('d/m/Y H:i') }} WIB</p>
    </div>

    <div class="title">{{ $type->label() }}</div>
    <div class="meta">
        Periode: {{ $periodLabel }}
        @if ($printedBy)
            &nbsp;·&nbsp; Dicetak oleh: {{ $printedBy }}
        @endif
    </div>

    @if (! empty($summary))
        <table class="summary">
            <tr>
                @foreach ($summary as $label => $value)
                    <td class="label">{{ $label }}</td>
                    <td class="value">{{ $value }}</td>
                @endforeach
            </tr>
        </table>
    @endif

    @if ($rows->isEmpty())
        <div class="empty">Tidak ada data pada periode/filter yang dipilih.</div>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th style="width: 26px;">No</th>
                    @foreach ($headings as $heading)
                        <th>{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $index => $row)
                    <tr>
                        <td style="text-align:center;">{{ $index + 1 }}</td>
                        @foreach ($row as $cell)
                            <td>{{ $cell }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="signature">
        <tr>
            <td>
                Mengetahui,<br>
                Kepala Sub Bagian
                <div class="space"></div>
                <span class="name">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
            </td>
            <td>
                {{ $printedAt->translatedFormat('d F Y') }}<br>
                Petugas Garasi
                <div class="space"></div>
                <span class="name">{{ $printedBy ?: '&nbsp;' }}</span>
            </td>
        </tr>
    </table>

    <div class="footer">
        SIMARGA · {{ $hospitalName }} · Laporan {{ $type->label() }} · {{ $periodLabel }}
    </div>
</body>
</html>
