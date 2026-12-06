@php
    $isTpl = $idx === '__INDEX__';
    $errPrefix = $isTpl ? '' : "lapak.{$idx}.";
    $modePemilik = data_get($rowOld, 'mode_pemilik', $anggotaPaguyuban->isNotEmpty() ? 'terdaftar' : 'baru');
@endphp

<div class="dash-kolektif-row">
    <div class="dash-kolektif-row__head">
        <h3 class="dash-kolektif-row__title">
            Lapak Anggota #{{ $isTpl ? '1' : ((int) $idx + 1) }}
        </h3>
        <div style="display: flex; gap: 0.5rem;">
            <button type="button" class="dash-btn dash-btn--secondary dash-btn--sm" data-action="pick-map">
                Pilih di Peta
            </button>
            <button type="button" class="dash-btn dash-btn--danger-outline dash-btn--sm" data-action="remove-row">
                Hapus
            </button>
        </div>
    </div>

    <div class="dash-field">
        <label class="dash-label">Pemilik Lapak (Anggota)</label>
        <select class="dash-select" data-field="mode_pemilik" data-name-pattern="lapak[__INDEX__][mode_pemilik]">
            @if ($anggotaPaguyuban->isNotEmpty())
                <option value="terdaftar" @selected($modePemilik === 'terdaftar')>Pilih anggota terdaftar</option>
            @endif
            <option value="baru" @selected($modePemilik === 'baru')>Daftarkan anggota PKL baru</option>
        </select>
    </div>

    @if ($anggotaPaguyuban->isNotEmpty())
    <div class="dash-field" data-owner-box="existing">
        <label class="dash-label">Anggota Terdaftar</label>
        <select
            class="dash-select"
            data-field="pemilik_id"
            data-name-pattern="lapak[__INDEX__][pemilik_id]"
            name="{{ $isTpl ? '' : "lapak[{$idx}][pemilik_id]" }}"
        >
            <option value="">Pilih nama anggota...</option>
            @foreach ($anggotaPaguyuban as $anggota)
                <option value="{{ $anggota->id }}" @selected((string) data_get($rowOld, 'pemilik_id') === (string) $anggota->id)>
                    {{ $anggota->nama }} ({{ $anggota->email }})
                </option>
            @endforeach
        </select>
        @if (!$isTpl && $errors->has($errPrefix . 'pemilik_id'))
            <p class="dash-field-error">{{ $errors->first($errPrefix . 'pemilik_id') }}</p>
        @endif
    </div>
    @endif

    <div data-owner-box="new">
        <div class="dash-field">
            <label class="dash-label">Nama pemilik</label>
            <input
                type="text"
                class="dash-input"
                placeholder="Nama lengkap anggota"
                data-name-pattern="lapak[__INDEX__][nama_pemilik]"
                name="{{ $isTpl ? '' : "lapak[{$idx}][nama_pemilik]" }}"
                value="{{ data_get($rowOld, 'nama_pemilik') }}"
            >
        </div>
        <div class="dash-field-row">
            <div class="dash-field">
                <label class="dash-label">Email pemilik</label>
                <input
                    type="email"
                    class="dash-input"
                    placeholder="email@example.com"
                    data-name-pattern="lapak[__INDEX__][email_pemilik]"
                    name="{{ $isTpl ? '' : "lapak[{$idx}][email_pemilik]" }}"
                    value="{{ data_get($rowOld, 'email_pemilik') }}"
                >
            </div>
            <div class="dash-field">
                <label class="dash-label">No. HP pemilik</label>
                <input
                    type="text"
                    class="dash-input"
                    placeholder="08xxxxxxxxxx"
                    data-name-pattern="lapak[__INDEX__][no_hp_pemilik]"
                    name="{{ $isTpl ? '' : "lapak[{$idx}][no_hp_pemilik]" }}"
                    value="{{ data_get($rowOld, 'no_hp_pemilik') }}"
                >
            </div>
        </div>
    </div>

    <div class="dash-field-row">
        <div class="dash-field">
            <label class="dash-label">Nama usaha</label>
            <input
                type="text"
                class="dash-input"
                placeholder="Nama usaha"
                required
                data-name-pattern="lapak[__INDEX__][nama_usaha]"
                name="{{ $isTpl ? '' : "lapak[{$idx}][nama_usaha]" }}"
                value="{{ data_get($rowOld, 'nama_usaha') }}"
            >
            @if (!$isTpl && $errors->has($errPrefix . 'nama_usaha'))
                <p class="dash-field-error">{{ $errors->first($errPrefix . 'nama_usaha') }}</p>
            @endif
        </div>

        <div class="dash-field">
            <label class="dash-label">Jenis dagangan</label>
            <input
                type="text"
                class="dash-input"
                placeholder="Contoh: bakso, kopi, gorengan"
                required
                data-name-pattern="lapak[__INDEX__][jenis_dagangan]"
                name="{{ $isTpl ? '' : "lapak[{$idx}][jenis_dagangan]" }}"
                value="{{ data_get($rowOld, 'jenis_dagangan') }}"
            >
            @if (!$isTpl && $errors->has($errPrefix . 'jenis_dagangan'))
                <p class="dash-field-error">{{ $errors->first($errPrefix . 'jenis_dagangan') }}</p>
            @endif
        </div>
    </div>

    <div class="dash-field-row">
        <div class="dash-field">
            <label class="dash-label">Panjang (meter)</label>
            <input
                type="number"
                step="0.01"
                min="0.5"
                max="20"
                class="dash-input"
                placeholder="2.00"
                required
                data-name-pattern="lapak[__INDEX__][panjang]"
                name="{{ $isTpl ? '' : "lapak[{$idx}][panjang]" }}"
                value="{{ data_get($rowOld, 'panjang') }}"
            >
        </div>

        <div class="dash-field">
            <label class="dash-label">Lebar (meter)</label>
            <input
                type="number"
                step="0.01"
                min="0.5"
                max="20"
                class="dash-input"
                placeholder="1.50"
                required
                data-name-pattern="lapak[__INDEX__][lebar]"
                name="{{ $isTpl ? '' : "lapak[{$idx}][lebar]" }}"
                value="{{ data_get($rowOld, 'lebar') }}"
            >
        </div>
    </div>

    <div class="dash-field">
        <label class="dash-label">Zona kawasan</label>
        <select
            class="dash-select"
            required
            data-field="zona_id"
            data-name-pattern="lapak[__INDEX__][zona_id]"
            name="{{ $isTpl ? '' : "lapak[{$idx}][zona_id]" }}"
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
                    @selected((string) data_get($rowOld, 'zona_id') === (string) $zona->id)
                    @disabled($isDilarang)
                >
                    {{ $zona->nama_ruas }} ({{ $zona->kecamatan }})@if ($isDilarang) — Dilarang @endif
                </option>
            @endforeach
        </select>
        <div class="dash-zone-info" data-role="zone-info">
            Pilih zona untuk melihat jam operasional resmi kawasan.
        </div>
    </div>

    <div class="dash-field-row">
        <div class="dash-field">
            <label class="dash-label">Jam mulai</label>
            <input
                type="time"
                class="dash-input"
                required
                data-field="jam_mulai"
                data-name-pattern="lapak[__INDEX__][jam_mulai]"
                name="{{ $isTpl ? '' : "lapak[{$idx}][jam_mulai]" }}"
                value="{{ data_get($rowOld, 'jam_mulai') }}"
            >
        </div>

        <div class="dash-field">
            <label class="dash-label">Jam selesai</label>
            <input
                type="time"
                class="dash-input"
                required
                data-field="jam_selesai"
                data-name-pattern="lapak[__INDEX__][jam_selesai]"
                name="{{ $isTpl ? '' : "lapak[{$idx}][jam_selesai]" }}"
                value="{{ data_get($rowOld, 'jam_selesai') }}"
            >
        </div>
    </div>

    <div class="dash-zone-warning" data-role="zone-warning" hidden>
        Jam berjualan berada di luar jam zona resmi.
    </div>

    <div class="dash-field-row" style="margin-top: 0.75rem;">
        <div class="dash-field">
            <label class="dash-label">Latitude</label>
            <input
                type="text"
                class="dash-input"
                placeholder="Klik Pilih di Peta"
                readonly
                required
                data-field="latitude"
                data-name-pattern="lapak[__INDEX__][latitude]"
                name="{{ $isTpl ? '' : "lapak[{$idx}][latitude]" }}"
                value="{{ data_get($rowOld, 'latitude') }}"
            >
        </div>

        <div class="dash-field">
            <label class="dash-label">Longitude</label>
            <input
                type="text"
                class="dash-input"
                placeholder="Klik Pilih di Peta"
                readonly
                required
                data-field="longitude"
                data-name-pattern="lapak[__INDEX__][longitude]"
                name="{{ $isTpl ? '' : "lapak[{$idx}][longitude]" }}"
                value="{{ data_get($rowOld, 'longitude') }}"
            >
        </div>
    </div>

    <div class="dash-field" style="margin-bottom: 0;">
        <label class="dash-label">Foto Lapak (Wajib)</label>
        <div class="dash-upload-box">
            <div class="dash-photo-preview-frame">
                <img data-role="photo-preview" alt="Pratinjau foto lapak anggota" hidden>
                <span data-role="photo-placeholder" class="dash-photo-placeholder">
                    Pratinjau foto rasio 4:3 akan tampil di sini.
                </span>
            </div>
            <input
                type="file"
                class="dash-file-input"
                accept="image/jpeg,image/png,image/webp"
                required
                data-field="foto"
                data-name-pattern="lapak[__INDEX__][foto]"
                name="{{ $isTpl ? '' : "lapak[{$idx}][foto]" }}"
            >
            <p class="dash-field-hint" data-role="photo-meta">
                Format JPG, PNG, atau WEBP, maks. 2 MB.
            </p>
        </div>
        @if (!$isTpl && $errors->has($errPrefix . 'foto'))
            <p class="dash-field-error">{{ $errors->first($errPrefix . 'foto') }}</p>
        @endif
    </div>
</div>