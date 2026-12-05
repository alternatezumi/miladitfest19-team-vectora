@extends('layouts.app')

@section('title', 'Daftarkan Lapak — PKL Tertata')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    @vite(['resources/css/dashboard-theme.css'])
@endpush

@section('content')
@php
    $pusatLat = $pusatPeta['lat'] ?? 0.5170;
    $pusatLng = $pusatPeta['lng'] ?? 101.4470;
    $pusatZoom = $pusatPeta['zoom'] ?? 14;
    $bolehKolektifFlag = !empty($bolehKolektif);
    $anggotaPaguyuban = $paguyuban->anggota ?? collect();

    $kolektifAktif = $bolehKolektifFlag && (
        old('mode_form') === 'kolektif' ||
        $errors->has('lapak') ||
        collect($errors->keys())->contains(fn ($k) => str_starts_with($k, 'lapak.'))
    );

    $barisKolektifAwal = old('lapak', [0 => []]);
    if (!is_array($barisKolektifAwal) || count($barisKolektifAwal) === 0) {
        $barisKolektifAwal = [0 => []];
    }
@endphp

<section class="dash-page" aria-labelledby="pendaftaran-heading">
    <div class="dash-container">
        <header class="dash-page-banner dash-animate-in">
            <div class="dash-page-banner__top">
                <p class="dash-card__eyebrow">PKL Tertata · Formulir Perizinan Lapak</p>
                <span class="dash-glass-badge">
                    {{ $bolehKolektifFlag ? 'Ketua Paguyuban' : 'Pendaftaran PKL' }}
                </span>
            </div>
            <h1 id="pendaftaran-heading" class="dash-page-banner__title">Daftarkan Lapak</h1>
            <p class="dash-page-banner__subtitle">
                Lengkapi data usaha, unggah foto lapak, dan tandai koordinat lokasi di peta Pekanbaru.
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
                <strong>Pengajuan belum dapat dikirim.</strong> Periksa kembali kolom yang bertanda merah di bawah ini.
            </div>
        @endif

        {{-- Navigasi Tab: Daftar Sendiri & Kolektif (Ketua Paguyuban) --}}
        <div class="dash-tabs" role="tablist" aria-label="Jenis pendaftaran lapak">
            <button
                type="button"
                id="tab-btn-mandiri"
                class="dash-tab {{ $kolektifAktif ? '' : 'is-active' }}"
                role="tab"
                aria-selected="{{ $kolektifAktif ? 'false' : 'true' }}"
                aria-controls="panel-mandiri"
                data-dash-tab="mandiri"
            >
                Daftar Sendiri
            </button>

            <button
                type="button"
                id="tab-btn-kolektif"
                class="dash-tab {{ $kolektifAktif ? 'is-active' : '' }}"
                role="tab"
                aria-selected="{{ $kolektifAktif ? 'true' : 'false' }}"
                aria-controls="panel-kolektif"
                data-dash-tab="kolektif"
                @if (!$bolehKolektifFlag) disabled aria-disabled="true" @endif
            >
                Kolektif (Ketua Paguyuban)
            </button>

            @if (!$bolehKolektifFlag)
                <span class="dash-tab-note">Tab kolektif hanya tersedia untuk Ketua Paguyuban.</span>
            @elseif ($paguyuban)
                <span class="dash-tab-note">Paguyuban: <strong>{{ $paguyuban->nama_kelompok }}</strong></span>
            @endif
        </div>

        {{-- PANEL 1: FORM DAFTAR SENDIRI --}}
        <div
            id="panel-mandiri"
            role="tabpanel"
            aria-labelledby="tab-btn-mandiri"
            data-dash-panel="mandiri"
            @if ($kolektifAktif) hidden @endif
        >
            <form
                id="form-pendaftaran-mandiri"
                method="POST"
                action="{{ route('pendaftaran.store') }}"
                enctype="multipart/form-data"
                novalidate
            >
                @csrf
                <input type="hidden" name="mode_form" value="mandiri">

                <div class="dash-form-grid">
                    {{-- Kolom Kiri: Data Usaha, Zona, Jam & Foto Lapak --}}
                    <div class="dash-card">
                        <div class="dash-card__body">
                            <div class="dash-field">
                                <label for="nama_usaha" class="dash-label">Nama usaha</label>
                                <input
                                    id="nama_usaha"
                                    name="nama_usaha"
                                    type="text"
                                    class="dash-input"
                                    value="{{ old('nama_usaha') }}"
                                    placeholder="Nama usaha"
                                    required
                                    aria-invalid="{{ $errors->has('nama_usaha') ? 'true' : 'false' }}"
                                    @if ($errors->has('nama_usaha')) aria-describedby="err-nama_usaha" @endif
                                >
                                @error('nama_usaha')
                                    <p id="err-nama_usaha" class="dash-field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="dash-field">
                                <label for="jenis_dagangan" class="dash-label">Jenis dagangan</label>
                                <input
                                    id="jenis_dagangan"
                                    name="jenis_dagangan"
                                    type="text"
                                    class="dash-input"
                                    value="{{ old('jenis_dagangan') }}"
                                    placeholder="Contoh: bakso, kopi, gorengan"
                                    required
                                    aria-invalid="{{ $errors->has('jenis_dagangan') ? 'true' : 'false' }}"
                                    @if ($errors->has('jenis_dagangan')) aria-describedby="err-jenis_dagangan" @endif
                                >
                                @error('jenis_dagangan')
                                    <p id="err-jenis_dagangan" class="dash-field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="dash-field-row">
                                <div class="dash-field">
                                    <label for="panjang" class="dash-label">Panjang (meter)</label>
                                    <input
                                        id="panjang"
                                        name="panjang"
                                        type="number"
                                        step="0.01"
                                        min="0.5"
                                        max="20"
                                        class="dash-input"
                                        value="{{ old('panjang') }}"
                                        placeholder="2.00"
                                        required
                                        aria-invalid="{{ $errors->has('panjang') ? 'true' : 'false' }}"
                                        @if ($errors->has('panjang')) aria-describedby="err-panjang" @endif
                                    >
                                    @error('panjang')
                                        <p id="err-panjang" class="dash-field-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="dash-field">
                                    <label for="lebar" class="dash-label">Lebar (meter)</label>
                                    <input
                                        id="lebar"
                                        name="lebar"
                                        type="number"
                                        step="0.01"
                                        min="0.5"
                                        max="20"
                                        class="dash-input"
                                        value="{{ old('lebar') }}"
                                        placeholder="1.50"
                                        required
                                        aria-invalid="{{ $errors->has('lebar') ? 'true' : 'false' }}"
                                        @if ($errors->has('lebar')) aria-describedby="err-lebar" @endif
                                    >
                                    @error('lebar')
                                        <p id="err-lebar" class="dash-field-error">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div class="dash-field">
                                <label for="zona_id" class="dash-label">Zona kawasan</label>
                                <select
                                    id="zona_id"
                                    name="zona_id"
                                    class="dash-select"
                                    required
                                    aria-invalid="{{ $errors->has('zona_id') ? 'true' : 'false' }}"
                                    aria-describedby="mandiri-zone-info"
                                >
                                    <option value="">Pilih zona kawasan...</option>
                                    @foreach ($zonaList as $zona)
                                        @php
                                            $isDilarang = ($zona->status_zona ?? '') === 'dilarang';
                                            $zMulai = $zona->jam_mulai ? substr((string) $zona->jam_mulai, 0, 5) : '';
                                            $zSelesai = $zona->jam_selesai ? substr((string) $zona->jam_selesai, 0, 5) : '';
                                        @endphp
                                        <option
                                            value="{{ $zona->id }}"
                                            data-jam-mulai="{{ $zMulai }}"
                                            data-jam-selesai="{{ $zSelesai }}"
                                            @selected((string) old('zona_id') === (string) $zona->id)
                                            @disabled($isDilarang)
                                        >
                                            {{ $zona->nama_ruas }} ({{ $zona->kecamatan }})@if ($isDilarang) — Dilarang untuk lapak @endif
                                        </option>
                                    @endforeach
                                </select>
                                <div id="mandiri-zone-info" class="dash-zone-info">
                                    Pilih zona untuk melihat jam operasional resmi kawasan.
                                </div>
                                @error('zona_id')
                                    <p class="dash-field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="dash-field-row">
                                <div class="dash-field">
                                    <label for="jam_mulai" class="dash-label">Jam mulai</label>
                                    <input
                                        id="jam_mulai"
                                        name="jam_mulai"
                                        type="time"
                                        class="dash-input"
                                        value="{{ old('jam_mulai') }}"
                                        required
                                        aria-invalid="{{ $errors->has('jam_mulai') ? 'true' : 'false' }}"
                                    >
                                    @error('jam_mulai')
                                        <p class="dash-field-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="dash-field">
                                    <label for="jam_selesai" class="dash-label">Jam selesai</label>
                                    <input
                                        id="jam_selesai"
                                        name="jam_selesai"
                                        type="time"
                                        class="dash-input"
                                        value="{{ old('jam_selesai') }}"
                                        required
                                        aria-invalid="{{ $errors->has('jam_selesai') ? 'true' : 'false' }}"
                                    >
                                    @error('jam_selesai')
                                        <p class="dash-field-error">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div id="mandiri-zone-warning" class="dash-zone-warning" hidden>
                                Jam berjualan berada di luar jam zona resmi. Jika disetujui, marker lapak akan tampil Tidak Sesuai Ketentuan di peta publik.
                            </div>

                            <div class="dash-field" style="margin-top: 1.125rem;">
                                <label for="foto" class="dash-label">Foto Lapak (Wajib)</label>
                                <div class="dash-upload-box">
                                    <div class="dash-photo-preview-frame">
                                        <img id="mandiri-photo-preview" alt="Pratinjau foto lapak yang akan diunggah" hidden>
                                        <span id="mandiri-photo-placeholder" class="dash-photo-placeholder">
                                            Pratinjau foto rasio 4:3 akan tampil di sini sebelum dikirim.
                                        </span>
                                    </div>
                                    <input
                                        id="foto"
                                        name="foto"
                                        type="file"
                                        class="dash-file-input"
                                        accept="image/jpeg,image/png,image/webp"
                                        required
                                        aria-invalid="{{ $errors->has('foto') ? 'true' : 'false' }}"
                                        aria-describedby="mandiri-photo-meta"
                                    >
                                    <p id="mandiri-photo-meta" class="dash-field-hint">
                                        Format JPG, PNG, atau WEBP, ukuran maksimal 2 MB.
                                    </p>
                                </div>
                                @error('foto')
                                    <p class="dash-field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="dash-submit-bar">
                                <div class="dash-status-helper">
                                    <span>Setelah dikirim, status awal menjadi</span>
                                    <span class="dash-badge dash-badge--pending">Pending</span>
                                    <span>sampai diverifikasi Satpol PP.</span>
                                </div>
                                <button
                                    type="submit"
                                    id="btn-submit-mandiri"
                                    class="dash-btn dash-btn--primary"
                                    style="width: auto; min-width: 180px;"
                                >
                                    Kirim Pengajuan
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Kolom Kanan: Peta Klik Titik Koordinat --}}
                    <div class="dash-card dash-sticky-panel">
                        <div class="dash-card__body">
                            <h2 class="dash-panel-title" style="margin-bottom: 0.375rem;">
                                Peta Klik Titik Koordinat
                            </h2>
                            <p id="mandiri-coord-status" class="dash-panel-desc">
                                Klik area peta untuk menandai titik lokasi lapak. Klik kembali pada peta untuk memindahkan marker.
                            </p>

                            {{-- min-height inline: jaga-jaga bila .dash-map-box belum punya tinggi di CSS,
                                 karena container tanpa tinggi membuat peta Leaflet tidak terlihat. --}}
                            <div
                                id="map-pendaftaran-mandiri"
                                class="dash-map-box"
                                style="min-height: 320px;"
                                data-center-lat="{{ $pusatLat }}"
                                data-center-lng="{{ $pusatLng }}"
                                data-center-zoom="{{ $pusatZoom }}"
                                role="region"
                                aria-label="Peta interaktif untuk menentukan koordinat lapak"
                            ></div>

                            <noscript>
                                <p class="dash-field-error">
                                    Peta membutuhkan JavaScript. Aktifkan JavaScript di browser Anda untuk menandai lokasi lapak.
                                </p>
                            </noscript>

                            <div class="dash-field-row">
                                <div class="dash-field" style="margin-bottom: 0;">
                                    <label for="latitude" class="dash-label">Latitude</label>
                                    <input
                                        id="latitude"
                                        name="latitude"
                                        type="text"
                                        class="dash-input"
                                        value="{{ old('latitude') }}"
                                        placeholder="Klik peta"
                                        readonly
                                        required
                                        aria-invalid="{{ $errors->has('latitude') ? 'true' : 'false' }}"
                                    >
                                    @error('latitude')
                                        <p class="dash-field-error">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="dash-field" style="margin-bottom: 0;">
                                    <label for="longitude" class="dash-label">Longitude</label>
                                    <input
                                        id="longitude"
                                        name="longitude"
                                        type="text"
                                        class="dash-input"
                                        value="{{ old('longitude') }}"
                                        placeholder="Klik peta"
                                        readonly
                                        required
                                        aria-invalid="{{ $errors->has('longitude') ? 'true' : 'false' }}"
                                    >
                                    @error('longitude')
                                        <p class="dash-field-error">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        {{-- PANEL 2: FORM KOLEKTIF (KETUA PAGUYUBAN) --}}
        @if ($bolehKolektifFlag)
        <div
            id="panel-kolektif"
            role="tabpanel"
            aria-labelledby="tab-btn-kolektif"
            data-dash-panel="kolektif"
            @if (!$kolektifAktif) hidden @endif
        >
            <form
                id="form-pendaftaran-kolektif"
                method="POST"
                action="{{ route('pendaftaran.kolektif.store') }}"
                enctype="multipart/form-data"
                novalidate
            >
                @csrf
                <input type="hidden" name="mode_form" value="kolektif">

                {{-- Error tingkat form (mis. "minimal satu lapak") yang tidak menempel ke kolom tertentu --}}
                @error('lapak')
                    <div class="dash-alert dash-alert--error" role="alert">{{ $message }}</div>
                @enderror

                <div class="dash-form-grid">
                    <div>
                        <div id="kolektif-rows" class="dash-kolektif-list">
                            @foreach ($barisKolektifAwal as $idx => $rowOld)
                                @include('pendaftaran.partials._kolektif_row', [
                                    'idx' => $idx,
                                    'rowOld' => $rowOld,
                                    'zonaList' => $zonaList,
                                    'anggotaPaguyuban' => $anggotaPaguyuban,
                                ])
                            @endforeach
                        </div>

                        <div class="dash-card" style="margin-top: 1.25rem;">
                            <div class="dash-card__body" style="padding: 1.25rem;">
                                <div class="dash-submit-bar" style="margin-top: 0; padding-top: 0; border-top: 0;">
                                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem;">
                                        <button type="button" id="btn-tambah-lapak" class="dash-btn dash-btn--secondary">
                                            Tambah Lapak Anggota
                                        </button>
                                        <span id="kolektif-count-summary" class="dash-field-hint" style="margin: 0;">
                                            {{ count($barisKolektifAwal) }} lapak akan diajukan.
                                        </span>
                                    </div>

                                    <button
                                        type="submit"
                                        id="btn-submit-kolektif"
                                        class="dash-btn dash-btn--primary"
                                        style="width: auto; min-width: 210px;"
                                    >
                                        Kirim Pengajuan Kolektif
                                    </button>
                                </div>
                                <div class="dash-status-helper" style="margin-top: 0.75rem;">
                                    <span>Seluruh lapak anggota akan berstatus awal</span>
                                    <span class="dash-badge dash-badge--pending">Pending</span>
                                    <span>sampai diverifikasi Satpol PP.</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="dash-card dash-sticky-panel">
                        <div class="dash-card__body">
                            <h2 class="dash-panel-title" style="margin-bottom: 0.375rem;">
                                Peta Titik Koordinat Kolektif
                            </h2>
                            <p class="dash-panel-desc">
                                Tekan tombol <strong>Pilih di Peta</strong> pada salah satu baris anggota di sebelah kiri, lalu klik peta untuk mengisi koordinatnya.
                            </p>
                            <div
                                id="map-pendaftaran-kolektif"
                                class="dash-map-box dash-map-box--kolektif"
                                style="min-height: 320px;"
                                data-center-lat="{{ $pusatLat }}"
                                data-center-lng="{{ $pusatLng }}"
                                data-center-zoom="{{ $pusatZoom }}"
                                role="region"
                                aria-label="Peta interaktif untuk menentukan koordinat lapak anggota"
                            ></div>
                        </div>
                    </div>
                </div>
            </form>

            <template id="kolektif-row-template">
                @include('pendaftaran.partials._kolektif_row', [
                    'idx' => '__INDEX__',
                    'rowOld' => [],
                    'zonaList' => $zonaList,
                    'anggotaPaguyuban' => $anggotaPaguyuban,
                ])
            </template>
        </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    @vite(['resources/js/dashboard-ui.js'])
@endpush