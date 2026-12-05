@extends('layouts.app')

@section('title', 'Riwayat Tagihan Retribusi — PKL Tertata')

@push('styles')
    @vite(['resources/css/dashboard-theme.css'])
@endpush

@section('content')
@php
    $koleksi = $riwayat->getCollection();
    $totalTagihan = $riwayat->total();
    $jumlahLunas = $koleksi->where('status', 'Lunas')->count();
    $jumlahBelumLunas = $koleksi->where('status', '!=', 'Lunas')->count();
    $nominalTotal = (int) $koleksi->sum('nominal');
    $nominalLunas = (int) $koleksi->where('status', 'Lunas')->sum('nominal');
    $nominalBelumLunas = (int) $koleksi->where('status', '!=', 'Lunas')->sum('nominal');
@endphp

<section class="dash-page" aria-labelledby="riwayat-retribusi-heading">
    <div class="dash-container dash-container--wide">
        <header class="dash-page-banner dash-animate-in">
            <div class="dash-page-banner__top">
                <p class="dash-card__eyebrow">PKL Tertata · Catatan Retribusi Lapak</p>
                <span class="dash-glass-badge">{{ $totalTagihan }} tagihan</span>
            </div>
            <h1 id="riwayat-retribusi-heading" class="dash-page-banner__title">Riwayat Tagihan Retribusi</h1>
            <p class="dash-page-banner__subtitle">
                Nominal mengikuti ketetapan resmi Pemko. Sistem hanya mencatat status pelunasan, tanpa payment gateway.
            </p>
        </header>

        @if (session('sukses'))
            <div class="dash-alert dash-alert--success" role="status">
                {{ session('sukses') }}
            </div>
        @endif

        @if (session('galat'))
            <div class="dash-alert dash-alert--error" role="alert">
                {{ session('galat') }}
            </div>
        @endif

        <div class="dash-summary-grid" aria-label="Ringkasan riwayat tagihan retribusi">
            <div class="dash-stat-card dash-stat-card--navy">
                <div class="dash-stat-card__top">
                    <p class="dash-stat-card__label">Total Tagihan</p>
                    <span class="dash-glass-badge">Semua Periode</span>
                </div>
                <p class="dash-stat-card__value">{{ $totalTagihan }} tagihan</p>
                <p class="dash-stat-card__sub">Rp {{ number_format($nominalTotal, 0, ',', '.') }} (halaman ini)</p>
            </div>

            <div class="dash-stat-card dash-stat-card--legal">
                <div class="dash-stat-card__top">
                    <p class="dash-stat-card__label">Sudah Dibayar</p>
                    <span class="dash-badge dash-badge--legal">Lunas</span>
                </div>
                <p class="dash-stat-card__value">{{ $jumlahLunas }} tagihan</p>
                <p class="dash-stat-card__sub">Rp {{ number_format($nominalLunas, 0, ',', '.') }}</p>
            </div>

            <div class="dash-stat-card dash-stat-card--unpaid">
                <div class="dash-stat-card__top">
                    <p class="dash-stat-card__label">Menunggu Pelunasan</p>
                    <span class="dash-badge dash-badge--unpaid">Belum Lunas</span>
                </div>
                <p class="dash-stat-card__value">{{ $jumlahBelumLunas }} tagihan</p>
                <p class="dash-stat-card__sub">Rp {{ number_format($nominalBelumLunas, 0, ',', '.') }}</p>
            </div>
        </div>

        @if ($riwayat->isEmpty())
            <div class="dash-empty-state dash-animate-in">
                <h2 class="dash-empty-state__title">Belum ada tagihan retribusi</h2>
                <p class="dash-empty-state__desc">
                    Belum ada catatan tagihan retribusi yang diterbitkan untuk lapak Anda. Tagihan akan muncul di sini setelah diterbitkan oleh Disperindag.
                </p>
            </div>
        @else
            <div class="dash-card dash-animate-in">
                <div class="dash-table-wrap overflow-x-auto">
                    <table class="dash-table" aria-label="Tabel riwayat tagihan retribusi">
                        <thead>
                            <tr>
                                <th scope="col">Periode</th>
                                <th scope="col">Nama Usaha / Lapak</th>
                                <th scope="col">Kode Referensi</th>
                                <th scope="col" class="dash-num">Nominal</th>
                                <th scope="col">Status</th>
                                <th scope="col">Tanggal Pelunasan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($riwayat as $row)
                                @php
                                    $lapak = $row->lapak;
                                    $zona = $lapak?->zona;
                                    $isLunas = $row->status === 'Lunas';
                                @endphp
                                <tr>
                                    <td class="dash-mono" style="white-space: nowrap;">
                                        {{ $row->periode }}
                                    </td>
                                    <td>
                                        <div style="font-weight: 600;">{{ $lapak->nama_usaha ?? '-' }}</div>
                                        @if ($zona?->nama_ruas)
                                            <div style="font-size: 0.75rem; color: var(--dash-text-muted);">
                                                {{ $zona->nama_ruas }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="dash-mono" style="white-space: nowrap;">
                                        {{ $row->kode_referensi }}
                                    </td>
                                    <td class="dash-num" style="font-weight: 600;">
                                        Rp {{ number_format((int) $row->nominal, 0, ',', '.') }}
                                    </td>
                                    <td style="white-space: nowrap;">
                                        @if ($isLunas)
                                            <span class="dash-badge dash-badge--legal">Lunas</span>
                                        @else
                                            <span class="dash-badge dash-badge--unpaid">Belum Lunas</span>
                                        @endif
                                    </td>
                                    <td style="white-space: nowrap;">
                                        @if ($isLunas && $row->tanggal_pelunasan)
                                            <span class="dash-mono">
                                                {{ \Illuminate\Support\Carbon::parse($row->tanggal_pelunasan)->timezone('Asia/Jakarta')->format('d-m-Y H:i') }}
                                            </span>
                                        @else
                                            <span style="color: var(--dash-text-muted);">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($riwayat->hasPages())
                    <div class="dash-pagination">
                        {{ $riwayat->withQueryString()->links() }}
                    </div>
                @endif
            </div>

            <p class="dash-table-footnote">
                Nominal mengikuti ketetapan resmi Pemko. Sistem hanya mencatat status pelunasan, tanpa payment gateway.
            </p>
        @endif
    </div>
</section>
@endsection
