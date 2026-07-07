{{-- Semua PTK (FM-AMI/03) untuk satu jadwal audit — tiap temuan satu halaman. Var: $jadwal, $temuans --}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>FM-AMI/03/03 — PTK {{ $jadwal->auditiUnit?->nama_unit }}</title>
    <style>
        @page { margin: 12mm 12mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5pt; color: #111827; }
        .kop { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .kop td { border: 1.2px solid #111827; padding: 5px 7px; vertical-align: middle; }
        .kop .logo { width: 18%; text-align: center; padding: 2px 2px; }
        .kop .logo img { max-height: 74px; max-width: 100%; }
        .kop .inst { text-align: center; }
        .kop .inst .nm { font-size: 12pt; font-weight: bold; letter-spacing: .5px; }
        .kop .inst .ttl { font-size: 10.5pt; font-weight: bold; text-transform: uppercase; margin-top: 2px; }
        .kop .meta { width: 22%; font-size: 8pt; }
        .kop .meta div { padding: 1px 0; }
        table.fld { width: 100%; border-collapse: collapse; margin: 4px 0; }
        table.fld td { border: 1px solid #111827; padding: 4px 6px; vertical-align: top; }
        table.fld td.lbl { background: #f3f4f6; font-weight: bold; width: 18%; }
        h2.sec { font-size: 10pt; margin: 10px 0 4px; border-bottom: 1px solid #9ca3af; padding-bottom: 2px; }
        .sign { width: 100%; margin-top: 22px; page-break-inside: avoid; }
        .sign td { border: none; text-align: center; font-size: 9pt; vertical-align: top; padding: 0 8px; }
        .sign .role { margin-bottom: 48px; }
        .muted { color: #6b7280; }
        .center { text-align: center; }
        .small { font-size: 8pt; }
        .ptk-page { page-break-after: always; }
        .ptk-page:last-child { page-break-after: auto; }
    </style>
</head>
<body>
    @php $logo = public_path('logo.png'); @endphp
    @forelse($temuans as $temuan)
    <div class="ptk-page">
        <table class="kop">
            <tr>
                <td class="logo">@if(file_exists($logo))<img src="{{ $logo }}" alt="Tazkia">@else<strong>TAZKIA</strong>@endif</td>
                <td class="inst">
                    <div class="nm">UNIVERSITAS ISLAM TAZKIA</div>
                    <div class="ttl">Temuan Audit &amp; Permintaan Tindakan Koreksi (PTK)</div>
                </td>
                <td class="meta">
                    <div><strong>FM-AMI/03/03</strong></div>
                    <div>Hal {{ $loop->iteration }} dari {{ $temuans->count() }}</div>
                </td>
            </tr>
        </table>

        @include('reports.ami-forms._ptk-isi', ['temuan' => $temuan])
    </div>
    @empty
        <p class="center muted" style="margin-top:40px;">Belum ada temuan untuk jadwal audit ini.</p>
    @endforelse

    <div class="small muted center" style="margin-top:14px;">
        Dicetak {{ now()->translatedFormat('d F Y, H:i') }} WIB • SPMI Universitas Islam Tazkia
    </div>
</body>
</html>
