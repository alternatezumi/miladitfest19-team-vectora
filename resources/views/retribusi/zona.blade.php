@extends('layouts.app')

@section('title', 'Kelola Zona & Tarif Retribusi — PKL Tertata')

@push('styles')
    @vite(['resources/css/dashboard-theme.css'])
@endpush

@section('content')
<section class="dash-page" aria-labelledby="zona-heading">
    <div class="dash-container dash-container--wide">
        <header class="dash-page-banner dash-animate-in">
            <div class="dash-page-banner__top">
                <p class="dash-card__eyebrow">PKL Tertata · Pengaturan Zona &amp; Tarif Disperindag</p>
                <span class="dash-glass-badge">{{ $zonaList->count() }} zona terdaftar</span>
            </div>
            <h1 id="zona-heading" class="dash-page-banner__title">Kelola Zona &amp; Tarif Retribusi</h1>
            <p class="dash-page-banner__subtitle">
                Atur ruas jalan, status izin zona, jam operasional, dan tarif retribusi. Nominal mengikuti ketetapan resmi Pemko.
            </p>
        </header>

        <div style="margin-bottom: 1.25rem;">
            <a href="{{ route('retribusi.index') }}" class="dash-btn dash-btn--secondary dash-btn--sm">
                &larr; Kembali ke Dasbor Retribusi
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
                <strong>Gagal menyimpan data zona.</strong> Periksa kesalahan berikut:
                <ul style="margin: 0.5rem 0 0 1.25rem; padding: 0; list-style: disc;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="dash-form-grid">
            {{-- Kolom Kiri: Daftar Zona --}}
            <div class="dash-card dash-animate-in">
                <div class="dash-card__body" style="padding: 1.25rem 1.5rem 0.75rem;">
                    <div class="dash-panel-header">
                        <h2 class="dash-panel-title">Daftar Zona &amp; Tarif Resmi</h2>
                        <span class="dash-field-hint" style="margin: 0;">Nominal mengikuti ketetapan resmi Pemko.</span>
                    </div>
                </div>

                @if ($zonaList->isEmpty())
                    <div class="dash-card__body">
                        <div class="dash-empty-state" style="border: 0; padding: 2rem 1rem;">
                            <h3 class="dash-empty-state__title">Belum ada data zona</h3>
                            <p class="dash-empty-state__desc" style="margin-bottom: 0;">
                                Tambahkan zona pertama menggunakan formulir di sebelah kanan.
                            </p>
                        </div>
                    </div>
                @else
                    <div class="dash-table-wrap overflow-x-auto">
                        <table class="dash-table" aria-label="Daftar zona dan tarif retribusi">
                            <thead>
                                <tr>
                                    <th scope="col">Nama Ruas</th>
                                    <th scope="col">Kecamatan</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Jam Berjualan</th>
                                    <th scope="col" class="dash-num">Tarif Resmi</th>
                                    <th scope="col">Periode</th>
                                    <th scope="col">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($zonaList as $zona)
                                    @php
                                        $isDilarang = $zona->status_zona === 'dilarang';
                                        $jamMulaiStr = $zona->jam_mulai ? substr((string) $zona->jam_mulai, 0, 5) : '';
                                        $jamSelesaiStr = $zona->jam_selesai ? substr((string) $zona->jam_selesai, 0, 5) : '';
                                    @endphp
                                    <tr>
                                        <td style="font-weight: 600;">{{ $zona->nama_ruas }}</td>
                                        <td>{{ $zona->kecamatan }}</td>
                                        <td style="white-space: nowrap;">
                                            <span class="dash-badge {{ $isDilarang ? 'dash-badge--rejected' : 'dash-badge--legal' }}">
                                                {{ ucfirst($zona->status_zona) }}
                                            </span>
                                        </td>
                                        <td class="dash-mono" style="white-space: nowrap;">
                                            @if ($isDilarang)
                                                <span style="color: var(--dash-text-muted);">-</span>
                                            @elseif ($jamMulaiStr && $jamSelesaiStr)
                                                {{ $jamMulaiStr }} - {{ $jamSelesaiStr }}
                                            @else
                                                Bebas
                                            @endif
                                        </td>
                                        <td class="dash-num" style="font-weight: 600;">
                                            Rp {{ number_format((int) $zona->tarif_resmi, 0, ',', '.') }}
                                        </td>
                                        <td style="text-transform: capitalize;">{{ $zona->satuan_periode }}</td>
                                        <td style="white-space: nowrap;">
                                            <button
                                                type="button"
                                                class="dash-btn dash-btn--secondary dash-btn--sm"
                                                data-edit-zona-toggle="{{ $zona->id }}"
                                                aria-expanded="false"
                                                aria-controls="edit-zona-row-{{ $zona->id }}"
                                            >
                                                Edit
                                            </button>
                                        </td>
                                    </tr>
                                    <tr id="edit-zona-row-{{ $zona->id }}" hidden style="background-color: var(--dash-surface-muted);">
                                        <td colspan="7" style="padding: 1.25rem;">
                                            <form method="POST" action="{{ route('zona.update', $zona) }}">
                                                @csrf
                                                @method('PUT')

                                                <div class="dash-panel-header" style="margin-bottom: 0.875rem;">
                                                    <h3 class="dash-panel-title" style="font-size: 1rem;">
                                                        Edit Zona: {{ $zona->nama_ruas }}
                                                    </h3>
                                                </div>

                                                <div class="dash-field-row">
                                                    <div class="dash-field">
                                                        <label for="edit-nama_ruas-{{ $zona->id }}" class="dash-label">Nama Ruas</label>
                                                        <input
                                                            id="edit-nama_ruas-{{ $zona->id }}"
                                                            name="nama_ruas"
                                                            type="text"
                                                            class="dash-input"
                                                            value="{{ $zona->nama_ruas }}"
                                                            required
                                                        >
                                                    </div>

                                                    <div class="dash-field">
                                                        <label for="edit-kecamatan-{{ $zona->id }}" class="dash-label">Kecamatan</label>
                                                        <input
                                                            id="edit-kecamatan-{{ $zona->id }}"
                                                            name="kecamatan"
                                                            type="text"
                                                            class="dash-input"
                                                            value="{{ $zona->kecamatan }}"
                                                            required
                                                        >
                                                    </div>
                                                </div>

                                                <div class="dash-field-row">
                                                    <div class="dash-field">
                                                        <label for="edit-status_zona-{{ $zona->id }}" class="dash-label">Status Zona</label>
                                                        <select id="edit-status_zona-{{ $zona->id }}" name="status_zona" class="dash-select" required>
                                                            <option value="diizinkan" @selected($zona->status_zona === 'diizinkan')>diizinkan</option>
                                                            <option value="dilarang" @selected($zona->status_zona === 'dilarang')>dilarang</option>
                                                        </select>
                                                    </div>

                                                    <div class="dash-field">
                                                        <label for="edit-satuan_periode-{{ $zona->id }}" class="dash-label">Satuan Periode</label>
                                                        <select id="edit-satuan_periode-{{ $zona->id }}" name="satuan_periode" class="dash-select" required>
                                                            <option value="harian" @selected($zona->satuan_periode === 'harian')>harian</option>
                                                            <option value="bulanan" @selected($zona->satuan_periode === 'bulanan')>bulanan</option>
                                                        </select>
                                                    </div>
                                                </div>

                                                <div class="dash-field-row">
                                                    <div class="dash-field">
                                                        <label for="edit-jam_mulai-{{ $zona->id }}" class="dash-label">Jam Mulai (opsional)</label>
                                                        <input
                                                            id="edit-jam_mulai-{{ $zona->id }}"
                                                            name="jam_mulai"
                                                            type="time"
                                                            class="dash-input"
                                                            value="{{ $jamMulaiStr }}"
                                                        >
                                                    </div>

                                                    <div class="dash-field">
                                                        <label for="edit-jam_selesai-{{ $zona->id }}" class="dash-label">Jam Selesai (opsional)</label>
                                                        <input
                                                            id="edit-jam_selesai-{{ $zona->id }}"
                                                            name="jam_selesai"
                                                            type="time"
                                                            class="dash-input"
                                                            value="{{ $jamSelesaiStr }}"
                                                        >
                                                    </div>
                                                </div>

                                                <div class="dash-field">
                                                    <label for="edit-tarif_resmi-{{ $zona->id }}" class="dash-label">Tarif Resmi (Rp)</label>
                                                    <input
                                                        id="edit-tarif_resmi-{{ $zona->id }}"
                                                        name="tarif_resmi"
                                                        type="number"
                                                        min="0"
                                                        step="1"
                                                        class="dash-input"
                                                        value="{{ (int) $zona->tarif_resmi }}"
                                                        required
                                                    >
                                                </div>

                                                <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; justify-content: flex-end;">
                                                    <button
                                                        type="button"
                                                        class="dash-btn dash-btn--secondary dash-btn--sm"
                                                        data-edit-zona-cancel="{{ $zona->id }}"
                                                    >
                                                        Batal
                                                    </button>
                                                    <button type="submit" class="dash-btn dash-btn--primary dash-btn--sm" style="width: auto;">
                                                        Simpan Perubahan
                                                    </button>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Kolom Kanan: Form Tambah Zona Baru --}}
            <aside class="dash-card dash-sticky-panel dash-animate-in" aria-labelledby="tambah-zona-heading">
                <div class="dash-card__body">
                    <h2 id="tambah-zona-heading" class="dash-panel-title" style="margin-bottom: 0.375rem;">
                        Tambah Zona Baru
                    </h2>
                    <p class="dash-panel-desc">
                        Nominal mengikuti ketetapan resmi Pemko. Jam mulai &amp; selesai dikosongkan otomatis jika status zona dilarang.
                    </p>

                    <form method="POST" action="{{ route('zona.store') }}">
                        @csrf

                        <div class="dash-field">
                            <label for="nama_ruas" class="dash-label">Nama Ruas</label>
                            <input
                                id="nama_ruas"
                                name="nama_ruas"
                                type="text"
                                class="dash-input"
                                value="{{ old('nama_ruas') }}"
                                placeholder="Contoh: Jl. Sudirman Segmen A"
                                required
                                aria-invalid="{{ $errors->has('nama_ruas') ? 'true' : 'false' }}"
                            >
                            @error('nama_ruas')
                                <p class="dash-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="dash-field">
                            <label for="kecamatan" class="dash-label">Kecamatan</label>
                            <input
                                id="kecamatan"
                                name="kecamatan"
                                type="text"
                                class="dash-input"
                                value="{{ old('kecamatan') }}"
                                placeholder="Contoh: Pekanbaru Kota"
                                required
                                aria-invalid="{{ $errors->has('kecamatan') ? 'true' : 'false' }}"
                            >
                            @error('kecamatan')
                                <p class="dash-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="dash-field-row">
                            <div class="dash-field">
                                <label for="status_zona" class="dash-label">Status Zona</label>
                                <select id="status_zona" name="status_zona" class="dash-select" required>
                                    <option value="diizinkan" @selected(old('status_zona', 'diizinkan') === 'diizinkan')>diizinkan</option>
                                    <option value="dilarang" @selected(old('status_zona') === 'dilarang')>dilarang</option>
                                </select>
                                @error('status_zona')
                                    <p class="dash-field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="dash-field">
                                <label for="satuan_periode" class="dash-label">Satuan Periode</label>
                                <select id="satuan_periode" name="satuan_periode" class="dash-select" required>
                                    <option value="harian" @selected(old('satuan_periode', 'harian') === 'harian')>harian</option>
                                    <option value="bulanan" @selected(old('satuan_periode') === 'bulanan')>bulanan</option>
                                </select>
                                @error('satuan_periode')
                                    <p class="dash-field-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="dash-field-row">
                            <div class="dash-field">
                                <label for="jam_mulai" class="dash-label">Jam Mulai</label>
                                <input
                                    id="jam_mulai"
                                    name="jam_mulai"
                                    type="time"
                                    class="dash-input"
                                    value="{{ old('jam_mulai') }}"
                                    aria-invalid="{{ $errors->has('jam_mulai') ? 'true' : 'false' }}"
                                >
                                @error('jam_mulai')
                                    <p class="dash-field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="dash-field">
                                <label for="jam_selesai" class="dash-label">Jam Selesai</label>
                                <input
                                    id="jam_selesai"
                                    name="jam_selesai"
                                    type="time"
                                    class="dash-input"
                                    value="{{ old('jam_selesai') }}"
                                    aria-invalid="{{ $errors->has('jam_selesai') ? 'true' : 'false' }}"
                                >
                                @error('jam_selesai')
                                    <p class="dash-field-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="dash-field">
                            <label for="tarif_resmi" class="dash-label">Tarif Resmi (Rp)</label>
                            <input
                                id="tarif_resmi"
                                name="tarif_resmi"
                                type="number"
                                min="0"
                                step="1"
                                class="dash-input"
                                value="{{ old('tarif_resmi', 0) }}"
                                required
                                aria-invalid="{{ $errors->has('tarif_resmi') ? 'true' : 'false' }}"
                            >
                            @error('tarif_resmi')
                                <p class="dash-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="dash-btn dash-btn--primary">
                            Tambah Zona
                        </button>
                    </form>
                </div>
            </aside>
        </div>
    </div>
</section>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-edit-zona-toggle]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const id = btn.getAttribute('data-edit-zona-toggle');
                    const row = document.getElementById('edit-zona-row-' + id);
                    if (!row) return;
                    const willOpen = row.hidden;
                    row.hidden = !willOpen;
                    btn.setAttribute('aria-expanded', String(willOpen));
                });
            });

            document.querySelectorAll('[data-edit-zona-cancel]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const id = btn.getAttribute('data-edit-zona-cancel');
                    const row = document.getElementById('edit-zona-row-' + id);
                    const toggleBtn = document.querySelector('[data-edit-zona-toggle="' + id + '"]');
                    if (row) row.hidden = true;
                    if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
                });
            });
        });
    </script>
@endpush
