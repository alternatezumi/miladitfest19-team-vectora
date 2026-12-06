@extends('layouts.app')

@section('title', 'Dasbor Retribusi Disperindag — PKL Tertata')

@push('styles')
    @vite(['resources/css/dashboard-theme.css'])
@endpush

@section('content')
@php
    $bolehKelola = auth()->user()?->punyaPeran('admin_disperindag') ?? false;

    $totalTagihan = (int) ($ringkasan['total'] ?? 0);
    $jumlahLunas = (int) ($ringkasan['lunas'] ?? 0);
    $jumlahBelumLunas = (int) ($ringkasan['belum_lunas'] ?? 0);

    $nominalTotal = (int) ($ringkasan['nominal_total'] ?? 0);
    $nominalLunas = (int) ($ringkasan['nominal_lunas'] ?? 0);
    $nominalBelumLunas = (int) ($ringkasan['nominal_belum_lunas'] ?? max(0, $nominalTotal - $nominalLunas));

    $periodeAktif = $filterPeriode ?? ($periodeList[0] ?? now()->format('Y-m'));
    $daftarPeriode = !empty($periodeList) ? $periodeList : [$periodeAktif];
@endphp

<section class="dash-page" aria-labelledby="retribusi-heading">
    <div id="retribusi-workspace" class="dash-container dash-container--wide">
        <header class="dash-page-banner dash-animate-in">
            <div class="dash-page-banner__top">
                <p class="dash-card__eyebrow">PKL Tertata · Pengelolaan Retribusi Disperindag</p>
                <span class="dash-glass-badge">Periode {{ $periodeAktif }}</span>
            </div>
            <h1 id="retribusi-heading" class="dash-page-banner__title">Retribusi</h1>
            <p class="dash-page-banner__subtitle">
                Pantau tagihan retribusi lapak berizin, catat pelunasan, dan unduh laporan periode.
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

        @if ($errors->any())
            <div class="dash-alert dash-alert--error" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="dash-toolbar">
            <form method="GET" action="{{ route('retribusi.index') }}" class="dash-toolbar__filters">
                <div class="dash-toolbar__group">
                    <label for="filter-periode" class="dash-toolbar__label">Periode:</label>
                    <select id="filter-periode" name="periode" class="dash-toolbar__select" onchange="this.form.submit()">
                        @foreach ($daftarPeriode as $periodeItem)
                            <option value="{{ $periodeItem }}" @selected($periodeAktif === $periodeItem)>
                                {{ $periodeItem }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="dash-toolbar__group">
                    <label for="filter-zona-retribusi" class="dash-toolbar__label">Zona:</label>
                    <select id="filter-zona-retribusi" name="zona_id" class="dash-toolbar__select" onchange="this.form.submit()">
                        <option value="">Semua zona</option>
                        @foreach ($zonaList as $zona)
                            <option value="{{ $zona->id }}" @selected((string) ($filterZona ?? '') === (string) $zona->id)>
                                {{ $zona->nama_ruas }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="dash-btn dash-btn--secondary dash-btn--sm">
                    Terapkan
                </button>
            </form>

            @if ($bolehKelola)
                <div class="dash-toolbar__filters">
                    <a
                        href="{{ route('zona.index') }}"
                        class="dash-btn dash-btn--secondary dash-btn--sm"
                    >
                        Kelola Zona &amp; Tarif
                    </a>
                    <a
                        href="{{ route('retribusi.ekspor', array_filter(['periode' => $periodeAktif, 'zona_id' => $filterZona ?? null])) }}"
                        class="dash-btn dash-btn--secondary dash-btn--sm"
                    >
                        Ekspor PDF
                    </a>
                    <button
                        type="button"
                        id="btn-toggle-terbitkan"
                        class="dash-btn dash-btn--primary dash-btn--sm"
                        style="width: auto;"
                        aria-expanded="false"
                        aria-controls="panel-terbitkan-tagihan"
                    >
                        Terbitkan Tagihan Periode
                    </button>
                </div>
            @endif
        </div>

        @if ($bolehKelola)
            <div id="panel-terbitkan-tagihan" class="dash-issue-panel dash-animate-in" hidden>
                <h2 class="dash-panel-title">Terbitkan Tagihan Retribusi Periode</h2>
                <p class="dash-panel-desc" style="margin-bottom: 0;">
                    Sistem akan menerbitkan tagihan baru untuk lapak berizin (Approved) yang belum memiliki tagihan pada periode yang dipilih.
                </p>

                <form method="POST" action="{{ route('retribusi.terbit') }}" class="dash-issue-panel__form">
                    @csrf

                    <div class="dash-field" style="margin-bottom: 0; min-width: 170px;">
                        <label for="terbit-periode" class="dash-label">Periode (YYYY-MM)</label>
                        <input
                            id="terbit-periode"
                            name="periode"
                            type="month"
                            class="dash-input"
                            value="{{ old('periode', $periodeAktif) }}"
                            required
                        >
                    </div>

                    <div class="dash-field" style="margin-bottom: 0; min-width: 240px; flex: 1;">
                        <label for="terbit-zona" class="dash-label">Zona kawasan (opsional)</label>
                        <select id="terbit-zona" name="zona_id" class="dash-select">
                            <option value="">Semua zona yang diizinkan</option>
                            @foreach ($zonaList->where('status_zona', 'diizinkan') as $zona)
                                <option value="{{ $zona->id }}" @selected((string) ($filterZona ?? '') === (string) $zona->id)>
                                    {{ $zona->nama_ruas }} (Rp {{ number_format((int) $zona->tarif_resmi, 0, ',', '.') }}/{{ $zona->satuan_periode }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div style="display: flex; gap: 0.5rem;">
                        <button type="submit" class="dash-btn dash-btn--primary" style="width: auto;">
                            Terbitkan Tagihan
                        </button>
                        <button type="button" id="btn-batal-terbitkan" class="dash-btn dash-btn--secondary">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <div class="dash-summary-grid" aria-label="Ringkasan tagihan retribusi periode {{ $periodeAktif }}">
            <div class="dash-stat-card dash-stat-card--navy">
                <div class="dash-stat-card__top">
                    <p class="dash-stat-card__label">Total Tagihan</p>
                    <span class="dash-glass-badge">{{ $periodeAktif }}</span>
                </div>
                <p class="dash-stat-card__value">{{ $totalTagihan }} tagihan</p>
                <p class="dash-stat-card__sub">Rp {{ number_format($nominalTotal, 0, ',', '.') }}</p>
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

        <div class="dash-retribusi-grid">
            <div>
                @if ($tagihan->isEmpty())
                    <div class="dash-empty-state">
                        <h2 class="dash-empty-state__title">Belum ada tagihan untuk periode {{ $periodeAktif }}</h2>
                        <p class="dash-empty-state__desc">
                            Tidak ditemukan catatan tagihan retribusi pada filter periode dan zona yang dipilih.
                            @if ($bolehKelola)
                                Gunakan tombol <strong>Terbitkan Tagihan Periode</strong> untuk membuat tagihan lapak berizin.
                            @endif
                        </p>
                    </div>
                @else
                    <div class="dash-card">
                        <div class="dash-table-wrap">
                            <table class="dash-table" aria-label="Daftar tagihan retribusi periode {{ $periodeAktif }}">
                                <thead>
                                    <tr>
                                        <th scope="col">Kode Referensi</th>
                                        <th scope="col">Lapak</th>
                                        <th scope="col">Zona</th>
                                        <th scope="col" class="dash-num">Nominal</th>
                                        <th scope="col">Status</th>
                                        <th scope="col">Dicatat oleh</th>
                                        @if ($bolehKelola)
                                            <th scope="col">Aksi</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($tagihan as $row)
                                        @php
                                            $lapak = $row->lapak;
                                            $zona = $lapak?->zona;
                                            $isLunas = $row->status === 'Lunas';
                                        @endphp
                                        <tr>
                                            <td class="dash-mono" style="white-space: nowrap;">
                                                {{ $row->kode_referensi }}
                                            </td>
                                            <td>
                                                <div style="font-weight: 600;">{{ $lapak->nama_usaha ?? '-' }}</div>
                                            </td>
                                            <td>{{ $zona->nama_ruas ?? '-' }}</td>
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
                                            <td>
                                                @if ($isLunas)
                                                    <div>{{ $row->petugas->nama ?? 'Admin Disperindag' }}</div>
                                                    @if ($row->tanggal_pelunasan)
                                                        <div class="dash-mono" style="color: var(--dash-text-muted); font-size: 0.75rem;">
                                                            {{ \Illuminate\Support\Carbon::parse($row->tanggal_pelunasan)->timezone('Asia/Jakarta')->format('d-m-Y H:i') }}
                                                        </div>
                                                    @endif
                                                @endif
                                            </td>
                                            @if ($bolehKelola)
                                                <td style="white-space: nowrap;">
                                                    @if (!$isLunas)
                                                        <div data-lunas-wrap>
                                                            <button
                                                                type="button"
                                                                data-lunas-trigger
                                                                class="dash-btn dash-btn--primary dash-btn--sm"
                                                                style="width: auto;"
                                                            >
                                                                Tandai Lunas
                                                            </button>

                                                            <form
                                                                method="POST"
                                                                action="{{ route('retribusi.lunas', $row) }}"
                                                                class="dash-inline-confirm"
                                                                data-lunas-confirm
                                                                hidden
                                                            >
                                                                @csrf
                                                                <button type="submit" class="dash-btn dash-btn--primary dash-btn--sm" style="width: auto;">
                                                                    Konfirmasi
                                                                </button>
                                                                <button type="button" data-lunas-cancel class="dash-btn dash-btn--secondary dash-btn--sm">
                                                                    Batal
                                                                </button>
                                                            </form>
                                                        </div>
                                                    @endif
                                                </td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($tagihan->hasPages())
                            <div class="dash-pagination">
                                {{ $tagihan->withQueryString()->links() }}
                            </div>
                        @endif
                    </div>
                @endif

                <p class="dash-table-footnote">
                    Sistem hanya mencatat status pelunasan, tanpa payment gateway.
                </p>
            </div>

            <aside class="dash-card dash-sticky-panel" aria-labelledby="tarif-resmi-heading">
                <div class="dash-card__body" style="padding: 1.375rem;">
                    <h2 id="tarif-resmi-heading" class="dash-panel-title" style="margin-bottom: 1rem;">
                        Tarif Resmi per Zona
                    </h2>

                    <div class="dash-tarif-list">
                        @foreach ($zonaList as $zona)
                            @php
                                $isDilarang = ($zona->status_zona ?? '') === 'dilarang';
                            @endphp
                            <div class="dash-tarif-item">
                                <div>
                                    <p class="dash-tarif-item__name">{{ $zona->nama_ruas }}</p>
                                    <div class="dash-tarif-item__meta">
                                        <span>Kec. {{ $zona->kecamatan }}</span>
                                        <span class="dash-badge {{ $isDilarang ? 'dash-badge--rejected' : 'dash-badge--legal' }}">
                                            {{ ucfirst($zona->status_zona) }}
                                        </span>
                                    </div>
                                </div>

                                @if ($isDilarang)
                                    <span class="dash-tarif-item__price dash-tarif-item__price--blocked">
                                        Tanpa tarif
                                    </span>
                                @else
                                    <span class="dash-tarif-item__price">
                                        Rp {{ number_format((int) $zona->tarif_resmi, 0, ',', '.') }} / {{ $zona->satuan_periode }}
                                    </span>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <p class="dash-field-hint" style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid var(--dash-border);">
                        Nominal mengikuti ketetapan resmi Pemko.
                    </p>
                </div>
            </aside>
        </div>
    </div>
</section>
@endsection

@push('scripts')
    @vite(['resources/js/dashboard-ui.js'])
@endpush