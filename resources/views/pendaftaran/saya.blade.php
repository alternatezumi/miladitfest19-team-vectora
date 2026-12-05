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
                            Paguyuban: {{ $paguyuban->nama ?? 'Terdaftar' }}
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
                    <div style="text-align: center; padding: 2.5rem 1rem;">
                        <p class="dash-panel-title" style="margin-bottom: 0.5rem;">Belum Ada Lapak Terdaftar</p>
                        <p class="dash-panel-desc" style="max-width: 28rem; margin: 0 auto 1.25rem;">
                            Anda belum memiliki pengajuan lapak. Silakan ajukan pendaftaran lapak untuk mendapatkan verifikasi resmi.
                        </p>
                        <a href="{{ route('pendaftaran.create') }}" class="dash-btn dash-btn--primary" style="width: auto; display: inline-flex;">
                            Ajukan Pendaftaran Pertama
                        </a>
                    </div>
                @else
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem;">
                            <thead>
                                <tr style="border-bottom: 1px solid #D9E2EC; color: #486581; font-size: 0.8rem; text-transform: uppercase;">
                                    <th style="padding: 0.75rem 1rem;">Nama Usaha</th>
                                    <th style="padding: 0.75rem 1rem;">Jenis & Ukuran</th>
                                    <th style="padding: 0.75rem 1rem;">Zona & Jam Berjualan</th>
                                    <th style="padding: 0.75rem 1rem;">Status Izin</th>
                                    <th style="padding: 0.75rem 1rem;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($lapakList as $lapak)
                                    @php
                                        $statusIzin = $lapak->perizinanTerbaru->status ?? $lapak->status_izin ?? 'pending';
                                        $badgeClass = match(strtolower($statusIzin)) {
                                            'approved', 'disetujui' => 'background:#DCFCE7; color:#146635;',
                                            'rejected', 'ditolak' => 'background:#FEE2E2; color:#9B1C1C;',
                                            default => 'background:#FEF3C7; color:#92400E;',
                                        };
                                    @endphp
                                    <tr style="border-bottom: 1px solid #E6EEF8;">
                                        <td style="padding: 0.9rem 1rem; font-weight: 600; color: #102A43;">
                                            {{ $lapak->nama_usaha }}
                                        </td>
                                        <td style="padding: 0.9rem 1rem; color: #334E68;">
                                            {{ $lapak->jenis_dagangan }}<br>
                                            <span style="font-size: 0.8rem; color: #627D98;">
                                                {{ $lapak->panjang }}m × {{ $lapak->lebar }}m
                                            </span>
                                        </td>
                                        <td style="padding: 0.9rem 1rem; color: #334E68;">
                                            {{ $lapak->zona->nama ?? '-' }}<br>
                                            <span style="font-size: 0.8rem; color: #627D98;">
                                                {{ $lapak->jam_mulai }} – {{ $lapak->jam_selesai }}
                                            </span>
                                        </td>
                                        <td style="padding: 0.9rem 1rem;">
                                            <span style="display: inline-block; padding: 0.25rem 0.65rem; border-radius: 999px; font-size: 0.78rem; font-weight: 600; {{ $badgeClass }}">
                                                {{ ucfirst($statusIzin) }}
                                            </span>
                                        </td>
                                        <td style="padding: 0.9rem 1rem;">
                                            <a href="{{ route('lapak.detail', $lapak->id) }}" style="color: #1E40AF; font-weight: 600; text-decoration: none;">
                                                Lihat Detail →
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