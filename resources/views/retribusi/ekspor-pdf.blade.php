{{-- Simpan di: resources/views/retribusi/ekspor-pdf.blade.php --}}
@php
    $namaZona = $filterZona
        ? optional(optional(optional($tagihan->first())->lapak)->zona)->nama_ruas
        : null;

    $labelPeriode = $filterPeriode
        ? \Carbon\Carbon::createFromFormat('Y-m', $filterPeriode)->translatedFormat('F Y')
        : 'Semua periode';

    $nominalBelum = $ringkasan['nominal_total'] - $ringkasan['nominal_lunas'];
    $rp = fn ($angka) => 'Rp ' . number_format($angka, 0, ',', '.');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Retribusi {{ $labelPeriode }}</title>
    <style>
        @page { margin: 28px 32px; }
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 10px; color: #1a1a1a; }
        h1 { font-size: 17px; margin: 0 0 3px; }
        .sub { color: #555; margin-bottom: 12px; }
        table.ringkasan { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 14px; }
        table.ringkasan td { border: 1px solid #c9d1e0; padding: 8px 10px; width: 33.33%; }
        .label { color: #555; font-size: 9px; }
        .angka { font-size: 14px; font-weight: bold; margin: 2px 0; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #0f2547; color: #fff; text-align: left; padding: 6px; font-size: 9px; }
        table.data td { border-bottom: 1px solid #dde1ea; padding: 6px; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #f6f8fc; }
        .kanan { text-align: right; }
        .nowrap { white-space: nowrap; }
        .lunas { color: #166534; font-weight: bold; }
        .belum { color: #9a3412; font-weight: bold; }
        .kosong { text-align: center; padding: 18px; color: #666; }
        .footer { margin-top: 14px; font-size: 8px; color: #777; }
    </style>
</head>
<body>
    <h1>Laporan Retribusi - PKL Tertata</h1>
    <div class="sub">
        Disperindag &middot; Periode: {{ $labelPeriode }}
        &middot; Zona: {{ $namaZona ?? 'Semua zona' }}
    </div>

    <table class="ringkasan">
        <tr>
            <td>
                <div class="label">Total Tagihan</div>
                <div class="angka">{{ $ringkasan['total'] }} tagihan</div>
                <div>{{ $rp($ringkasan['nominal_total']) }}</div>
            </td>
            <td>
                <div class="label">Sudah Dibayar (Lunas)</div>
                <div class="angka">{{ $ringkasan['lunas'] }} tagihan</div>
                <div>{{ $rp($ringkasan['nominal_lunas']) }}</div>
            </td>
            <td>
                <div class="label">Menunggu Pelunasan</div>
                <div class="angka">{{ $ringkasan['belum_lunas'] }} tagihan</div>
                <div>{{ $rp($nominalBelum) }}</div>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:4%">No</th>
                <th style="width:20%">Kode Referensi</th>
                <th>Lapak</th>
                <th>Zona</th>
                <th class="kanan">Nominal</th>
                <th>Status</th>
                <th>Dicatat oleh</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tagihan as $i => $t)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $t->kode_referensi }}</td>
                    <td>{{ optional($t->lapak)->nama_usaha ?? optional($t->lapak)->nama ?? '-' }}</td>
                    <td>{{ optional(optional($t->lapak)->zona)->nama_ruas ?? '-' }}</td>
                    <td class="kanan nowrap">{{ $rp($t->nominal) }}</td>
                    <td class="nowrap {{ $t->status === 'Lunas' ? 'lunas' : 'belum' }}">{{ $t->status }}</td>
                    <td>{{ optional($t->petugas)->nama ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="kosong">Tidak ada data tagihan untuk filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Dicetak pada {{ now()->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</div>
</body>
</html>