@extends('layouts.app')

@section('title', 'Lapak Saya — PKL Tertata')

@push('styles')
    @vite(['resources/css/dashboard-theme.css'])
@endpush

@section('content')
<section class="dash-page" aria-labelledby="lapak-saya-heading">
    <div class="dash-container">
        {{-- Header Biru Dongker --}}
        <div class="dash-card dash-animate-in" style="margin-bottom: 1.5rem;">
            <header class="dash-card__navy-header">
                <div class="dash-card__navy-top">
                    <p class="dash-card__eyebrow">
                        @if(!empty($paguyuban))
                            Paguyuban: {{ $paguyuban->nama_kelompok ?? 'Terdaftar' }}
                        @else
                            Pendaftaran Mandiri PKL
                        @endif
                    </p>
                    <span class="dash-glass-badge">
                        {{ $bolehKolektif ? 'Ketua Paguyuban' : 'Pemilik Lapak' }}
                    </span>
                </div>
                <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 1rem;">
                    <div>
                        <h1 id="lapak-saya-heading" class="dash-card__title">Daftar Lapak Saya</h1>
                        <p class="dash-card__subtitle">
                            Pantau status pengajuan izin lapak, kesesuaian jam zona, dan riwayat verifikasi Satpol PP.
                        </p>
                    </div>
                    <a href="{{ route('pendaftaran.create') }}" class="dash-btn dash-btn--primary" style="width: auto;">
                        + Daftarkan Lapak Baru
                    </a>
                </div>
            </header>
        </div>

        {{-- Tabel / Daftar Lapak --}}
        <div class="dash-card dash-animate-in">
            <div class="dash-card__body">
                @if($lapakList->isEmpty())
                    <div class="dash-empty-state" style="border: 0; padding: 2.5rem 1rem;">
                        <p class="dash-empty-state__title">Belum Ada Lapak Terdaftar</p>
                        <p class="dash-empty-state__desc">
                            Anda belum memiliki pengajuan lapak. Silakan ajukan pendaftaran lapak untuk mendapatkan verifikasi resmi.
                        </p>
                        <a href="{{ route('pendaftaran.create') }}" class="dash-btn dash-btn--primary" style="width: auto; display: inline-flex;">
                            Ajukan Pendaftaran Pertama
                        </a>
                    </div>
                @else
                    <div class="dash-table-wrap">
                        <table class="dash-table" aria-label="Daftar lapak terdaftar">
                            <thead>
                                <tr>
                                    <th scope="col">Nama Usaha</th>
                                    <th scope="col">Jenis &amp; Ukuran</th>
                                    <th scope="col">Zona &amp; Jam Berjualan</th>
                                    <th scope="col">Status Izin</th>
                                    <th scope="col">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($lapakList as $lapak)
                                    @php
                                        $statusIzin = $lapak->perizinanTerakhir->status ?? 'Pending';
                                        $badgeClass = match(strtolower($statusIzin)) {
                                            'approved', 'disetujui' => 'dash-badge--legal',
                                            'rejected', 'ditolak' => 'dash-badge--rejected',
                                            default => 'dash-badge--pending',
                                        };
                                        $jamMulai = $lapak->jam_mulai ? substr((string) $lapak->jam_mulai, 0, 5) : '-';
                                        $jamSelesai = $lapak->jam_selesai ? substr((string) $lapak->jam_selesai, 0, 5) : '-';
                                    @endphp
                                    <tr>
                                        <td style="font-weight: 600;">
                                            {{ $lapak->nama_usaha }}
                                        </td>
                                        <td>
                                            <div>{{ $lapak->jenis_dagangan }}</div>
                                            <div class="dash-field-hint" style="margin-top: 0.125rem;">
                                                {{ $lapak->panjang }}m &times; {{ $lapak->lebar }}m
                                            </div>
                                        </td>
                                        <td>
                                            <div>{{ $lapak->zona->nama_ruas ?? '-' }}</div>
                                            <div class="dash-field-hint dash-mono" style="margin-top: 0.125rem;">
                                                {{ $jamMulai }} - {{ $jamSelesai }} WIB
                                            </div>
                                        </td>
                                        <td style="white-space: nowrap;">
                                            <span class="dash-badge {{ $badgeClass }}">
                                                {{ ucfirst($statusIzin) }}
                                            </span>
                                        </td>
                                        <td style="white-space: nowrap;">
                                            <a href="{{ route('lapak.detail', $lapak->id) }}" class="dash-auth-back-link">
                                                Lihat Detail
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection