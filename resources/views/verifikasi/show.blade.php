@extends('layouts.app')

@section('title', 'Detail Verifikasi Lapak — PKL Tertata')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    @vite(['resources/css/dashboard-theme.css'])
@endpush

@section('content')
@php
    $lapak = $perizinan->lapak;
    $zona = $lapak?->zona;
    $pemilik = $lapak?->pemilik;
    $paguyuban = $lapak?->paguyuban;

    $badgeStatusMap = [
        'Pending' => 'dash-badge--pending',
        'Approved' => 'dash-badge--legal',
        'Rejected' => 'dash-badge--rejected',
    ];
    $statusClass = $badgeStatusMap[$perizinan->status] ?? 'dash-badge--neutral';

    $jamLapak = ($lapak && $lapak->jam_mulai && $lapak->jam_selesai)
        ? substr((string) $lapak->jam_mulai, 0, 5) . ' - ' . substr((string) $lapak->jam_selesai, 0, 5)
        : '-';

    $jamZona = ($zona && $zona->jam_mulai && $zona->jam_selesai)
        ? substr((string) $zona->jam_mulai, 0, 5) . ' - ' . substr((string) $zona->jam_selesai, 0, 5)
        : 'Bebas';

    $lat = $lapak?->latitude ?? 0.5170000;
    $lng = $lapak?->longitude ?? 101.4470000;
@endphp

<section class="dash-page" aria-labelledby="verifikasi-show-heading">
    <div class="dash-container dash-container--wide">
        <header class="dash-page-banner dash-animate-in">
            <div class="dash-page-banner__top">
                <p class="dash-card__eyebrow">PKL Tertata · Detail Pengajuan Verifikasi Satpol PP</p>
                <span class="dash-badge {{ $statusClass }}">{{ $perizinan->status }}</span>
            </div>
            <h1 id="verifikasi-show-heading" class="dash-page-banner__title">
                {{ $lapak->nama_usaha ?? 'Detail Pengajuan Lapak' }}
            </h1>
            <p class="dash-page-banner__subtitle">
                Tinjau foto kondisi lapak, titik koordinat pada peta, serta profil pengajuan sebelum memberikan keputusan.
            </p>
        </header>

        <div style="margin-bottom: 1.25rem;">
            <a href="{{ route('verifikasi.index') }}" class="dash-btn dash-btn--secondary dash-btn--sm">
                &larr; Kembali ke Antrean Verifikasi
            </a>
        </div>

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
                <strong>Keputusan belum dapat disimpan.</strong>
                <ul style="margin: 0.5rem 0 0 1.25rem; padding: 0; list-style: disc;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="dash-form-grid">
            {{-- Kolom Kiri: Bukti Foto & Peta Mini + Profil Pengajuan --}}
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <div class="dash-card dash-animate-in">
                    <div class="dash-card__body">
                        <div class="dash-panel-header" style="margin-bottom: 1rem;">
                            <h2 class="dash-panel-title">Bukti Lapangan &amp; Lokasi</h2>
                            <span class="dash-mono" style="color: var(--dash-text-muted);">
                                {{ $lat }}, {{ $lng }}
                            </span>
                        </div>

                        <div class="dash-evidence-grid">
                            <div>
                                <p class="dash-evidence-card__label">Foto Lapak</p>
                                <div class="dash-photo-preview-frame" style="height: 260px; aspect-ratio: auto; margin-bottom: 0;">
                                    @if ($fotoUrl)
                                        <img
                                            src="{{ $fotoUrl }}"
                                            alt="Foto kondisi lapak {{ $lapak->nama_usaha ?? '' }}"
                                        >
                                    @else
                                        <span class="dash-photo-placeholder">
                                            Foto lapak belum tersedia atau belum diunggah.
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div>
                                <p class="dash-evidence-card__label">Peta Mini Lokasi Lapak</p>
                                <div
                                    id="verifikasi-show-map"
                                    style="width: 100%; height: 260px; border-radius: var(--dash-radius-sm); border: 1px solid var(--dash-border); background-color: #ECEEE8; overflow: hidden;"
                                    data-lat="{{ $lat }}"
                                    data-lng="{{ $lng }}"
                                    data-nama="{{ $lapak->nama_usaha ?? 'Lokasi Lapak' }}"
                                    role="region"
                                    aria-label="Peta mini lokasi lapak"
                                ></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="dash-card dash-animate-in">
                    <div class="dash-card__body">
                        <h2 class="dash-panel-title" style="margin-bottom: 1rem;">Profil Lengkap Pengajuan</h2>

                        <div class="dash-kv-box" style="margin-bottom: 0;">
                            <div class="dash-kv-row">
                                <span class="dash-kv-row__key">Pemilik</span>
                                <span class="dash-kv-row__val">{{ $pemilik->nama ?? '-' }}</span>
                            </div>
                            <div class="dash-kv-row">
                                <span class="dash-kv-row__key">No. HP</span>
                                <span class="dash-kv-row__val dash-mono">{{ $pemilik->no_hp ?? '-' }}</span>
                            </div>
                            @if ($paguyuban)
                                <div class="dash-kv-row">
                                    <span class="dash-kv-row__key">Paguyuban</span>
                                    <span class="dash-kv-row__val">{{ $paguyuban->nama_kelompok }}</span>
                                </div>
                            @endif
                            <div class="dash-kv-row">
                                <span class="dash-kv-row__key">Jenis Dagangan</span>
                                <span class="dash-kv-row__val">{{ $lapak->jenis_dagangan ?? '-' }}</span>
                            </div>
                            <div class="dash-kv-row">
                                <span class="dash-kv-row__key">Ukuran Lapak</span>
                                <span class="dash-kv-row__val">
                                    {{ $lapak ? number_format((float) $lapak->panjang, 2) . ' m × ' . number_format((float) $lapak->lebar, 2) . ' m' : '-' }}
                                </span>
                            </div>
                            <div class="dash-kv-row">
                                <span class="dash-kv-row__key">Zona Kawasan</span>
                                <span class="dash-kv-row__val">
                                    {{ $zona->nama_ruas ?? '-' }}
                                    @if ($zona?->kecamatan)
                                        ({{ $zona->kecamatan }})
                                    @endif
                                </span>
                            </div>
                            <div class="dash-kv-row">
                                <span class="dash-kv-row__key">Jam Berjualan</span>
                                <span class="dash-kv-row__val dash-mono">
                                    {{ $jamLapak }} (Zona: {{ $jamZona }})
                                </span>
                            </div>
                            <div class="dash-kv-row">
                                <span class="dash-kv-row__key">Tanggal Pengajuan</span>
                                <span class="dash-kv-row__val dash-mono">
                                    {{ $perizinan->created_at ? $perizinan->created_at->timezone('Asia/Jakarta')->format('d-m-Y H:i') : '-' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Panel Keputusan Satpol PP --}}
            <aside class="dash-card dash-sticky-panel dash-animate-in" aria-labelledby="keputusan-heading">
                <div class="dash-card__body">
                    <div class="dash-panel-header" style="margin-bottom: 0.75rem;">
                        <h2 id="keputusan-heading" class="dash-panel-title">Keputusan Satpol PP</h2>
                        <span class="dash-badge {{ $statusClass }}">{{ $perizinan->status }}</span>
                    </div>

                    @if ($perizinan->status !== 'Pending')
                        <div class="dash-alert {{ $perizinan->status === 'Approved' ? 'dash-alert--success' : 'dash-alert--error' }}">
                            <div>
                                <strong>Status saat ini: {{ $perizinan->status }}</strong>
                            </div>
                            @if ($perizinan->pemeriksa)
                                <div style="margin-top: 0.25rem;">
                                    Pemeriksa: {{ $perizinan->pemeriksa->nama }}
                                </div>
                            @endif
                            @if ($perizinan->tanggal_keputusan)
                                <div style="margin-top: 0.25rem;">
                                    Tanggal keputusan: {{ \Illuminate\Support\Carbon::parse($perizinan->tanggal_keputusan)->timezone('Asia/Jakarta')->format('d-m-Y H:i') }}
                                </div>
                            @endif
                            @if ($perizinan->masa_berlaku)
                                <div style="margin-top: 0.25rem;">
                                    Masa berlaku: {{ \Illuminate\Support\Carbon::parse($perizinan->masa_berlaku)->format('d-m-Y') }}
                                </div>
                            @endif
                            @if ($perizinan->catatan)
                                <div style="margin-top: 0.25rem;">
                                    Catatan: {{ $perizinan->catatan }}
                                </div>
                            @endif
                        </div>
                    @endif

                    <form method="POST" action="{{ route('verifikasi.keputusan', $perizinan) }}" novalidate>
                        @csrf

                        <div class="dash-field">
                            <label for="catatan" class="dash-label">Catatan Verifikasi</label>
                            <textarea
                                id="catatan"
                                name="catatan"
                                class="dash-textarea"
                                placeholder="Opsional saat menyetujui. Wajib diisi apabila menolak pengajuan (Rejected)..."
                                aria-invalid="{{ $errors->has('catatan') ? 'true' : 'false' }}"
                            >{{ old('catatan', $perizinan->catatan) }}</textarea>
                            <p class="dash-field-hint">
                                Wajib diisi jika memilih keputusan <strong>Rejected</strong>.
                            </p>
                            @error('catatan')
                                <p class="dash-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="dash-field">
                            <label for="masa_berlaku" class="dash-label">Masa Berlaku Izin (opsional)</label>
                            <input
                                id="masa_berlaku"
                                name="masa_berlaku"
                                type="date"
                                class="dash-input"
                                value="{{ old('masa_berlaku', $perizinan->masa_berlaku ? \Illuminate\Support\Carbon::parse($perizinan->masa_berlaku)->format('Y-m-d') : '') }}"
                                aria-invalid="{{ $errors->has('masa_berlaku') ? 'true' : 'false' }}"
                            >
                            <p class="dash-field-hint">
                                Jika dikosongkan saat menyetujui (Approved), masa berlaku otomatis 1 tahun.
                            </p>
                            @error('masa_berlaku')
                                <p class="dash-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="dash-decision-actions">
                            <button
                                type="submit"
                                name="status"
                                value="Approved"
                                class="dash-btn dash-btn--primary"
                                style="width: auto; min-width: 140px;"
                            >
                                Approved
                            </button>
                            <button
                                type="submit"
                                name="status"
                                value="Rejected"
                                class="dash-btn dash-btn--danger-outline"
                            >
                                Rejected
                            </button>
                        </div>
                    </form>
                </div>
            </aside>
        </div>
    </div>
</section>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const mapEl = document.getElementById('verifikasi-show-map');
            if (!mapEl) return;

            if (typeof window.L === 'undefined') {
                mapEl.innerHTML = '<p class="dash-photo-placeholder">Peta tidak dapat dimuat (Leaflet belum tersedia).</p>';
                return;
            }

            const lat = Number(mapEl.dataset.lat) || 0.5170000;
            const lng = Number(mapEl.dataset.lng) || 101.4470000;
            const nama = mapEl.dataset.nama || 'Lokasi Lapak';

            const map = window.L.map(mapEl).setView([lat, lng], 16);
            window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors',
            }).addTo(map);

            window.L.marker([lat, lng]).addTo(map).bindPopup(nama).openPopup();
        });
    </script>
@endpush
