@extends('layouts.app')

@section('title', 'Antrean Verifikasi Satpol PP — PKL Tertata')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    @vite(['resources/css/dashboard-theme.css'])
@endpush

@section('content')
@php
    use Illuminate\Support\Facades\Storage;

    $statusAktif = $filterStatus ?? 'Pending';
    $jumlahPending = $ringkasan['pending'] ?? 0;

    $pilihId = request('pilih');
    $selectedPerizinan = $antrean->first(fn ($item) => (string) $item->id === (string) $pilihId)
        ?? $antrean->first();

    $cekJamSesuai = function ($lapak) {
        $zona = $lapak?->zona;
        if (!$zona || !$zona->jam_mulai || !$zona->jam_selesai) {
            return true;
        }
        $lMulai = substr((string) $lapak->jam_mulai, 0, 5);
        $lSelesai = substr((string) $lapak->jam_selesai, 0, 5);
        $zMulai = substr((string) $zona->jam_mulai, 0, 5);
        $zSelesai = substr((string) $zona->jam_selesai, 0, 5);

        return $lMulai >= $zMulai && $lSelesai <= $zSelesai;
    };

    $badgeStatusMap = [
        'Pending' => 'dash-badge--pending',
        'Approved' => 'dash-badge--legal',
        'Rejected' => 'dash-badge--rejected',
    ];
@endphp

<section class="dash-page" aria-labelledby="verifikasi-heading">
    <div id="verifikasi-workspace" class="dash-container dash-container--wide">
        <header class="dash-page-banner dash-animate-in">
            <div class="dash-page-banner__top">
                <p class="dash-card__eyebrow">PKL Tertata · Verifikasi Perizinan Satpol PP</p>
                <span class="dash-glass-badge">{{ $jumlahPending }} pengajuan menunggu</span>
            </div>
            <h1 id="verifikasi-heading" class="dash-page-banner__title">Antrean Verifikasi Izin Lapak</h1>
            <p class="dash-page-banner__subtitle">
                Periksa foto lapak, titik koordinat, dan kesesuaian jam berjualan terhadap aturan zona sebelum memutus izin.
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

        <form method="GET" action="{{ route('verifikasi.index') }}" class="dash-toolbar">
            <div class="dash-toolbar__filters">
                <div class="dash-toolbar__group">
                    <label for="filter-zona" class="dash-toolbar__label">Zona:</label>
                    <select id="filter-zona" name="zona_id" class="dash-toolbar__select" onchange="this.form.submit()">
                        <option value="">Semua zona</option>
                        @foreach ($zonaList as $zona)
                            <option value="{{ $zona->id }}" @selected((string) ($filterZona ?? '') === (string) $zona->id)>
                                {{ $zona->nama_ruas }} ({{ $zona->kecamatan }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="dash-toolbar__group">
                    <label for="filter-status" class="dash-toolbar__label">Status:</label>
                    <select id="filter-status" name="status" class="dash-toolbar__select" onchange="this.form.submit()">
                        <option value="Pending" @selected($statusAktif === 'Pending')>Pending</option>
                        <option value="Approved" @selected($statusAktif === 'Approved')>Approved</option>
                        <option value="Rejected" @selected($statusAktif === 'Rejected')>Rejected</option>
                        <option value="semua" @selected($statusAktif === 'semua')>Semua status</option>
                    </select>
                </div>

                <button type="submit" class="dash-btn dash-btn--secondary dash-btn--sm">
                    Terapkan Filter
                </button>
            </div>

            <div class="dash-toolbar__stats">
                <span class="dash-badge dash-badge--pending">Pending: {{ $ringkasan['pending'] ?? 0 }}</span>
                <span class="dash-badge dash-badge--legal">Approved: {{ $ringkasan['approved'] ?? 0 }}</span>
                <span class="dash-badge dash-badge--rejected">Rejected: {{ $ringkasan['rejected'] ?? 0 }}</span>
            </div>
        </form>

        @if ($antrean->isEmpty())
            <div class="dash-empty-state dash-animate-in">
                @if (!empty($filterZona) || $statusAktif !== 'Pending')
                    <h2 class="dash-empty-state__title">Tidak ada pengajuan untuk filter ini</h2>
                    <p class="dash-empty-state__desc">
                        Belum ada data perizinan pada kombinasi zona dan status yang dipilih. Coba pilih semua zona atau kembali ke antrean Pending.
                    </p>
                    <a href="{{ route('verifikasi.index') }}" class="dash-btn dash-btn--secondary">
                        Tampilkan Antrean Pending
                    </a>
                @else
                    <h2 class="dash-empty-state__title">Antrean verifikasi sedang kosong</h2>
                    <p class="dash-empty-state__desc">
                        Tidak ada pengajuan berstatus Pending saat ini. Pengajuan baru akan muncul otomatis di sini setelah PKL atau Ketua Paguyuban mengirim formulir pendaftaran.
                    </p>
                @endif
            </div>
        @else
            <div class="dash-master-detail">
                {{-- Panel Kiri: Tabel Antrean --}}
                <div class="dash-card">
                    <div class="dash-table-wrap">
                        <table class="dash-table" aria-label="Daftar antrean verifikasi perizinan lapak">
                            <thead>
                                <tr>
                                    <th scope="col">Nama usaha</th>
                                    <th scope="col">Zona</th>
                                    <th scope="col">Jam berjualan</th>
                                    <th scope="col">Diajukan</th>
                                    <th scope="col">Riwayat</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($antrean as $item)
                                    @php
                                        $lapak = $item->lapak;
                                        $zona = $lapak?->zona;
                                        $pemilik = $lapak?->pemilik;
                                        $isSelected = $selectedPerizinan && $selectedPerizinan->id === $item->id;
                                        $jamSesuai = $cekJamSesuai($lapak);
                                        $jamLapakStr = $lapak
                                            ? substr((string) $lapak->jam_mulai, 0, 5) . ' - ' . substr((string) $lapak->jam_selesai, 0, 5)
                                            : '-';
                                        $zonaJamStr = ($zona && $zona->jam_mulai && $zona->jam_selesai)
                                            ? substr((string) $zona->jam_mulai, 0, 5) . ' - ' . substr((string) $zona->jam_selesai, 0, 5)
                                            : 'Bebas';
                                        $fotoUrlItem = $lapak && $lapak->foto ? Storage::url($lapak->foto) : null;

                                        $pernahDitolak = $lapak && $lapak->relationLoaded('perizinan')
                                            ? $lapak->perizinan->where('status', 'Rejected')->isNotEmpty()
                                            : false;

                                        $payload = [
                                            'id' => $item->id,
                                            'status' => $item->status,
                                            'catatan' => $item->catatan,
                                            'nama_usaha' => $lapak->nama_usaha ?? '-',
                                            'jenis_dagangan' => $lapak->jenis_dagangan ?? '-',
                                            'ukuran' => $lapak ? number_format((float) $lapak->panjang, 2) . 'm x ' . number_format((float) $lapak->lebar, 2) . 'm' : '-',
                                            'nama_zona' => $zona->nama_ruas ?? '-',
                                            'jam_lapak' => $jamLapakStr,
                                            'zona_jam' => $zonaJamStr,
                                            'jam_sesuai' => $jamSesuai,
                                            'latitude' => $lapak->latitude ?? '0.5170000',
                                            'longitude' => $lapak->longitude ?? '101.4470000',
                                            'pemilik_nama' => $pemilik->nama ?? '-',
                                            'pemilik_hp' => $pemilik->no_hp ?? '-',
                                            'foto_url' => $fotoUrlItem,
                                            'action_url' => route('verifikasi.keputusan', $item),
                                        ];
                                    @endphp
                                    <tr
                                        class="dash-queue-row {{ $isSelected ? 'is-active' : '' }}"
                                        tabindex="0"
                                        data-perizinan='@json($payload)'
                                    >
                                        <td>
                                            <div class="dash-queue-row__name">{{ $lapak->nama_usaha ?? '-' }}</div>
                                            @if (!$jamSesuai)
                                                <div class="dash-field-error" style="margin-top: 0.2rem;">Di luar jam zona</div>
                                            @endif
                                        </td>
                                        <td>{{ $zona->nama_ruas ?? '-' }}</td>
                                        <td class="dash-mono">{{ $jamLapakStr }}</td>
                                        <td class="dash-mono">{{ optional($item->created_at)->format('d-m-Y') ?? '-' }}</td>
                                        <td>
                                            @if ($item->status !== 'Pending')
                                                <span class="dash-badge {{ $badgeStatusMap[$item->status] ?? 'dash-badge--neutral' }}">
                                                    {{ $item->status }}
                                                </span>
                                            @elseif ($pernahDitolak)
                                                <span class="dash-badge dash-badge--neutral">Diajukan ulang</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($antrean->hasPages())
                        <div class="dash-pagination">
                            {{ $antrean->withQueryString()->links() }}
                        </div>
                    @endif
                </div>

                {{-- Panel Kanan: Detail Pengajuan --}}
                @php
                    $selLapak = $selectedPerizinan?->lapak;
                    $selZona = $selLapak?->zona;
                    $selPemilik = $selLapak?->pemilik;
                    $selJamSesuai = $cekJamSesuai($selLapak);
                    $selFotoUrl = $selLapak && $selLapak->foto ? Storage::url($selLapak->foto) : null;
                    $selJamLapak = $selLapak
                        ? substr((string) $selLapak->jam_mulai, 0, 5) . ' - ' . substr((string) $selLapak->jam_selesai, 0, 5)
                        : '-';
                    $selZonaJam = ($selZona && $selZona->jam_mulai && $selZona->jam_selesai)
                        ? substr((string) $selZona->jam_mulai, 0, 5) . ' - ' . substr((string) $selZona->jam_selesai, 0, 5)
                        : 'Bebas';
                @endphp

                <aside id="verifikasi-detail-card" class="dash-card dash-sticky-panel dash-animate-in" aria-labelledby="detail-nama-usaha">
                    <div class="dash-card__body">
                        <div class="dash-panel-header" style="margin-bottom: 1rem;">
                            <h2 id="detail-nama-usaha" class="dash-panel-title">
                                {{ $selLapak->nama_usaha ?? '-' }}
                            </h2>
                            <span
                                id="detail-status-badge"
                                class="dash-badge {{ $badgeStatusMap[$selectedPerizinan->status ?? 'Pending'] ?? 'dash-badge--pending' }}"
                            >
                                {{ $selectedPerizinan->status ?? 'Pending' }}
                            </span>
                        </div>

                        <div class="dash-evidence-grid">
                            <div>
                                <p class="dash-evidence-card__label">Foto Lapak</p>
                                <div class="dash-photo-preview-frame" style="margin-bottom: 0;">
                                    <img
                                        id="detail-foto-img"
                                        @if ($selFotoUrl) src="{{ $selFotoUrl }}" @else hidden @endif
                                        alt="Foto kondisi lapak {{ $selLapak->nama_usaha ?? '' }}"
                                    >
                                    <span id="detail-foto-empty" class="dash-photo-placeholder" @if ($selFotoUrl) hidden @endif>
                                        Foto belum diunggah
                                    </span>
                                </div>
                            </div>

                            <div>
                                <p id="detail-koordinat-label" class="dash-evidence-card__label">
                                    Titik Koordinat ({{ $selLapak->latitude ?? '-' }}, {{ $selLapak->longitude ?? '-' }})
                                </p>
                                <div
                                    id="verifikasi-mini-map"
                                    class="dash-evidence-map"
                                    data-lat="{{ $selLapak->latitude ?? '0.5170000' }}"
                                    data-lng="{{ $selLapak->longitude ?? '101.4470000' }}"
                                    role="region"
                                    aria-label="Peta mini lokasi titik koordinat lapak"
                                ></div>
                            </div>
                        </div>

                        <div class="dash-kv-box">
                            <div class="dash-kv-row">
                                <span class="dash-kv-row__key">Jenis dagangan &amp; Ukuran</span>
                                <span id="detail-jenis-ukuran" class="dash-kv-row__val">
                                    {{ $selLapak->jenis_dagangan ?? '-' }} · {{ $selLapak ? number_format((float) $selLapak->panjang, 2) . 'm x ' . number_format((float) $selLapak->lebar, 2) . 'm' : '-' }}
                                </span>
                            </div>
                            <div class="dash-kv-row">
                                <span class="dash-kv-row__key">Zona &amp; Jam berjualan</span>
                                <span id="detail-zona-jam" class="dash-kv-row__val">
                                    {{ $selZona->nama_ruas ?? '-' }} · {{ $selJamLapak }}
                                </span>
                            </div>
                            <div class="dash-kv-row">
                                <span id="detail-zona-jam-label" class="dash-kv-row__key">
                                    Jam di dalam jam zona ({{ $selZonaJam }})
                                </span>
                                <span
                                    id="detail-jam-sesuai"
                                    class="dash-badge {{ $selJamSesuai ? 'dash-badge--legal' : 'dash-badge--rejected' }}"
                                >
                                    {{ $selJamSesuai ? 'Ya (Sesuai)' : 'Di luar jam zona' }}
                                </span>
                            </div>
                            <div class="dash-kv-row">
                                <span class="dash-kv-row__key">Pemilik (khusus admin)</span>
                                <span id="detail-pemilik" class="dash-kv-row__val">
                                    {{ $selPemilik->nama ?? '-' }} · {{ $selPemilik->no_hp ?? '-' }}
                                </span>
                            </div>
                        </div>

                        <div
                            id="detail-decided-notice"
                            class="dash-alert dash-alert--success"
                            @if (($selectedPerizinan->status ?? 'Pending') === 'Pending') hidden @endif
                        >
                            Pengajuan ini sudah berstatus {{ $selectedPerizinan->status ?? '' }}.
                            @if (!empty($selectedPerizinan->catatan))
                                Catatan: {{ $selectedPerizinan->catatan }}
                            @endif
                        </div>

                        <div
                            id="detail-decision-form-wrap"
                            @if (($selectedPerizinan->status ?? 'Pending') !== 'Pending') hidden @endif
                        >
                            <form
                                id="form-keputusan-verifikasi"
                                method="POST"
                                action="{{ route('verifikasi.keputusan', $selectedPerizinan) }}"
                                novalidate
                            >
                                @csrf

                                <div class="dash-field">
                                    <label for="catatan-verifikasi" class="dash-label">Catatan Verifikasi</label>
                                    <textarea
                                        id="catatan-verifikasi"
                                        name="catatan"
                                        class="dash-textarea"
                                        placeholder="Opsional saat menyetujui. Wajib diisi apabila menolak pengajuan (Rejected)..."
                                        aria-invalid="{{ $errors->has('catatan') ? 'true' : 'false' }}"
                                        aria-describedby="catatan-verifikasi-error"
                                    >{{ old('catatan') }}</textarea>
                                    <p id="catatan-verifikasi-error" class="dash-field-error" @if (!$errors->has('catatan')) hidden @endif>
                                        @error('catatan') {{ $message }} @enderror
                                    </p>
                                </div>

                                <div class="dash-field">
                                    <label for="masa_berlaku" class="dash-label">Masa berlaku izin (opsional)</label>
                                    <input
                                        id="masa_berlaku"
                                        name="masa_berlaku"
                                        type="date"
                                        class="dash-input"
                                        value="{{ old('masa_berlaku') }}"
                                    >
                                    <p class="dash-field-hint">
                                        Jika dikosongkan saat menyetujui, masa berlaku otomatis ditetapkan 1 tahun.
                                    </p>
                                </div>

                                <div class="dash-decision-actions">
                                    <button
                                        type="submit"
                                        id="btn-keputusan-approved"
                                        name="status"
                                        value="Approved"
                                        class="dash-btn dash-btn--primary"
                                        style="width: auto; min-width: 140px;"
                                    >
                                        Approved
                                    </button>
                                    <button
                                        type="submit"
                                        id="btn-keputusan-rejected"
                                        name="status"
                                        value="Rejected"
                                        class="dash-btn dash-btn--danger-outline"
                                    >
                                        Rejected
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </aside>
            </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    @vite(['resources/js/dashboard-ui.js'])
@endpush