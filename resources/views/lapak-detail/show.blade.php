@extends('layouts.app')

@section('title', $lapak->nama_usaha . ' — Detail Lapak')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
@endpush

@section('content')
@php
    $badgeClass = match($lapak->status_peta) {
        'hijau' => 'bg-emerald-50 text-[#146635] border-emerald-200',
        'kuning' => 'bg-amber-50 text-[#6D4900] border-amber-200',
        default => 'bg-red-50 text-[#9B1C1C] border-red-200',
    };

    $jamLapakMulai = substr($lapak->jam_mulai, 0, 5);
    $jamLapakSelesai = substr($lapak->jam_selesai, 0, 5);
    $zona = $lapak->zona;
    $jamZonaAda = $zona && $zona->jam_mulai && $zona->jam_selesai;
    $jamZonaMulai = $jamZonaAda ? substr($zona->jam_mulai, 0, 5) : null;
    $jamZonaSelesai = $jamZonaAda ? substr($zona->jam_selesai, 0, 5) : null;
    $jamSesuai = !$jamZonaAda || ($jamLapakMulai >= $jamZonaMulai && $jamLapakSelesai <= $jamZonaSelesai);
@endphp

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-10 space-y-5">
    {{-- Navigasi Kembali --}}
    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
        <a href="{{ route('peta.index') }}" class="font-medium text-[#1B5FA8] hover:underline">
            &larr; Kembali ke Peta Publik
        </a>
        @if($bolehLihatPribadi)
            <span class="text-[#55626B]">Tampilan terautentikasi (data sesuai hak akses peran)</span>
        @else
            <span class="text-[#55626B]">Tampilan publik (tanpa data pribadi)</span>
        @endif
    </div>

    {{-- Header Nama Usaha & Status --}}
    <section class="bg-white border border-slate-200 rounded-xl p-5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold text-[#172228]">{{ $lapak->nama_usaha }}</h1>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-semibold rounded-full border {{ $badgeClass }}">
                @if($lapak->status_peta === 'hijau')
                    <span>&#9679;</span>
                @elseif($lapak->status_peta === 'kuning')
                    <span>&#9670;</span>
                @else
                    <span>&#9650;</span>
                @endif
                {{ $labelStatus }}
            </span>
        </div>

        @if($lapak->status_peta === 'merah')
            <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-[#9B1C1C]">
                <strong>Perhatian:</strong> Status lapak saat ini <em>Tidak Sesuai Ketentuan</em>
                @if($zona->status_zona === 'dilarang')
                    karena berada di zona dilarang ({{ $zona->nama_ruas }}).
                @elseif(!$jamSesuai)
                    karena jam berjualan ({{ $jamLapakMulai }}-{{ $jamLapakSelesai }}) di luar jam ketentuan zona ({{ $jamZonaMulai }}-{{ $jamZonaSelesai }}).
                @else
                    berdasarkan status perizinan terakhir.
                @endif
            </div>
        @endif
    </section>

    {{-- Foto & Peta Mini --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <h2 class="text-sm font-bold text-[#172228] mb-3">Foto Lapak</h2>
            @if($fotoUrl)
                <img src="{{ $fotoUrl }}" alt="Foto {{ $lapak->nama_usaha }}" class="w-full h-56 object-cover rounded-lg border border-slate-200">
            @else
                <div class="w-full h-56 bg-[#F8F7F4] border border-dashed border-slate-300 rounded-lg flex flex-col items-center justify-center text-xs text-[#55626B] px-4 text-center">
                    <svg class="w-7 h-7 text-[#76817C] mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span>Foto belum diunggah</span>
                </div>
            @endif
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <h2 class="text-sm font-bold text-[#172228] mb-3">Peta Lokasi Titik Lapak</h2>
            <div id="peta-mini" class="w-full h-56 rounded-lg border border-slate-200 z-10"></div>
            <p class="text-[11px] text-[#55626B] mt-2">
                Koordinat: {{ $lapak->latitude }}, {{ $lapak->longitude }} &middot; {{ $zona->nama_ruas }}
            </p>
        </div>
    </div>

    {{-- Profil Lapak & Pemenuhan Aturan Zona --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-start">
        <section class="bg-white border border-slate-200 rounded-xl p-5">
            <h2 class="text-sm font-bold text-[#172228] mb-3">
                {{ $bolehLihatPribadi && $pemilik !== null ? 'Profil Lapak & Pemilik' : 'Profil Lapak' }}
            </h2>
            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                    <dt class="text-[#55626B]">Jenis Dagangan</dt>
                    <dd class="font-medium text-right">{{ $lapak->jenis_dagangan }}</dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                    <dt class="text-[#55626B]">Ukuran Lapak</dt>
                    <dd class="font-medium text-right">{{ $lapak->panjang }} m &times; {{ $lapak->lebar }} m</dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                    <dt class="text-[#55626B]">Zona</dt>
                    <dd class="font-medium text-right">{{ $zona->nama_ruas }} ({{ $zona->kecamatan }})</dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                    <dt class="text-[#55626B]">Jam Berjualan</dt>
                    <dd class="font-medium text-right {{ !$jamSesuai ? 'text-[#9B1C1C]' : '' }}">
                        {{ $jamLapakMulai }} - {{ $jamLapakSelesai }} WIB
                    </dd>
                </div>
                @if($lapak->paguyuban)
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                        <dt class="text-[#55626B]">Paguyuban</dt>
                        <dd class="font-medium text-right">{{ $lapak->paguyuban->nama_kelompok }}</dd>
                    </div>
                @endif

                @if($bolehLihatPribadi && $pemilik !== null)
                    <div class="pt-2 space-y-2">
                        <div class="text-[11px] font-semibold uppercase tracking-wide text-[#55626B]">Data Pemilik</div>
                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                            <dt class="text-[#55626B]">Nama Pemilik</dt>
                            <dd class="font-medium text-right">{{ $pemilik->nama }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-[#55626B]">No. HP</dt>
                            <dd class="font-medium text-right">{{ $pemilik->no_hp ?? '-' }}</dd>
                        </div>
                    </div>
                @endif
            </dl>
        </section>

        {{-- Kartu Pemenuhan Aturan Zona (dari Figma) --}}
        <section class="bg-white border border-slate-200 rounded-xl p-5">
            <h2 class="text-sm font-bold text-[#172228] mb-3">Pemenuhan Aturan Zona</h2>
            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                    <dt class="text-[#55626B]">Status Zona</dt>
                    <dd class="font-semibold text-right {{ $zona->status_zona === 'diizinkan' ? 'text-[#146635]' : 'text-[#9B1C1C]' }}">
                        {{ ucfirst($zona->status_zona) }}
                    </dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                    <dt class="text-[#55626B]">Jam Izin Zona</dt>
                    <dd class="font-medium text-right">
                        {{ $jamZonaAda ? "$jamZonaMulai - $jamZonaSelesai WIB" : 'Tanpa batas jam' }}
                    </dd>
                </div>
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                    <dt class="text-[#55626B]">Jam Lapak Terdaftar</dt>
                    <dd class="font-medium text-right {{ !$jamSesuai ? 'text-[#9B1C1C]' : '' }}">
                        {{ $jamLapakMulai }} - {{ $jamLapakSelesai }} WIB
                    </dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-[#55626B]">Kesesuaian Jam</dt>
                    <dd class="font-semibold text-right {{ $jamSesuai ? 'text-[#146635]' : 'text-[#9B1C1C]' }}">
                        {{ $jamSesuai ? 'Sesuai jam zona' : 'Tidak (di luar jam zona)' }}
                    </dd>
                </div>
            </dl>
        </section>
    </div>

    {{-- Riwayat Perizinan --}}
    <section class="bg-white border border-slate-200 rounded-xl p-5">
        <h2 class="text-sm font-bold text-[#172228] mb-3">Riwayat Perizinan</h2>
        @if($riwayatPerizinan->isEmpty())
            <p class="text-sm text-[#55626B]">Belum ada pengajuan perizinan.</p>
        @else
            <div class="space-y-3">
                @foreach($riwayatPerizinan as $izin)
                    @php
                        $izinBadge = match($izin->status) {
                            'Approved' => 'bg-emerald-50 text-[#146635] border-emerald-200',
                            'Pending'  => 'bg-amber-50 text-[#6D4900] border-amber-200',
                            default    => 'bg-red-50 text-[#9B1C1C] border-red-200',
                        };
                    @endphp
                    <div class="p-3.5 rounded-lg bg-[#F8F7F4] border border-slate-200 flex flex-col sm:flex-row sm:items-start gap-3 text-sm">
                        <div class="text-xs text-[#55626B] sm:w-36 shrink-0">
                            {{ ($izin->tanggal_keputusan ?? $izin->created_at)?->format('d-m-Y H:i') }}
                        </div>
                        <div class="shrink-0">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $izinBadge }}">
                                {{ $izin->status }}
                            </span>
                        </div>
                        <div class="flex-1 text-xs space-y-1">
                            @if($bolehLihatPribadi)
                                <div class="font-medium text-[#172228]">
                                    Pemeriksa: {{ $izin->pemeriksa->nama ?? 'Menunggu verifikasi petugas' }}
                                    @if($izin->masa_berlaku)
                                        &middot; Masa berlaku: {{ \Carbon\Carbon::parse($izin->masa_berlaku)->format('d-m-Y') }}
                                    @endif
                                </div>
                                @if($izin->catatan)
                                    <p class="text-[#55626B]">{{ $izin->catatan }}</p>
                                @endif
                            @else
                                <div class="text-[#55626B]">Status tercatat pada sistem perizinan.</div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Riwayat Tagihan Retribusi (Hanya Pemilik, Ketua Paguyuban terkait, Admin) --}}
    @if($riwayatTagihan !== null)
        <section class="bg-white border border-slate-200 rounded-xl p-5">
            <h2 class="text-sm font-bold text-[#172228] mb-3">Riwayat Tagihan Retribusi</h2>
            @if($riwayatTagihan->isEmpty())
                <p class="text-sm text-[#55626B]">Belum ada tagihan retribusi untuk lapak ini.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-[#55626B] bg-[#F8F7F4] border-y border-slate-200">
                            <tr>
                                <th class="py-2.5 px-3">Periode</th>
                                <th class="py-2.5 px-3">Kode Referensi</th>
                                <th class="py-2.5 px-3">Nominal</th>
                                <th class="py-2.5 px-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($riwayatTagihan as $tagihan)
                                <tr>
                                    <td class="py-2.5 px-3 font-medium">{{ $tagihan->periode }}</td>
                                    <td class="py-2.5 px-3 font-mono text-xs">{{ $tagihan->kode_referensi }}</td>
                                    <td class="py-2.5 px-3">Rp {{ number_format($tagihan->nominal, 0, ',', '.') }}</td>
                                    <td class="py-2.5 px-3">
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $tagihan->status === 'Lunas' ? 'bg-emerald-50 text-[#146635] border-emerald-200' : 'bg-amber-50 text-[#6D4900] border-amber-200' }}">
                                            {{ $tagihan->status }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif

    {{-- Log Perubahan (Hanya Admin) --}}
    @if($logAudit !== null)
        <section class="bg-white border border-slate-200 rounded-xl p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold text-[#172228]">Log Perubahan (Audit)</h2>
                <span class="text-[11px] text-[#55626B]">Hanya tampil untuk admin (Satpol PP / Disperindag)</span>
            </div>
            @if($logAudit->isEmpty())
                <p class="text-sm text-[#55626B]">Belum ada catatan audit.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="text-[#55626B] bg-[#F8F7F4] border-y border-slate-200">
                            <tr>
                                <th class="py-2.5 px-3">Waktu</th>
                                <th class="py-2.5 px-3">Pengguna</th>
                                <th class="py-2.5 px-3">Aksi</th>
                                <th class="py-2.5 px-3">Objek</th>
                                <th class="py-2.5 px-3">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($logAudit as $log)
                                <tr>
                                    <td class="py-2.5 px-3 whitespace-nowrap">{{ $log->waktu?->format('d-m-Y H:i') }}</td>
                                    <td class="py-2.5 px-3 font-medium">{{ $log->pengguna->nama ?? 'Sistem' }}</td>
                                    <td class="py-2.5 px-3 font-mono">{{ $log->aksi }}</td>
                                    <td class="py-2.5 px-3">{{ $log->jenis_objek }} #{{ $log->objek_id }}</td>
                                    <td class="py-2.5 px-3 text-[#55626B]">{{ $log->keterangan }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const lat = {{ (float) $lapak->latitude }};
    const lng = {{ (float) $lapak->longitude }};
    const status = @json($lapak->status_peta);

    const miniMap = L.map('peta-mini', { scrollWheelZoom: false }).setView([lat, lng], 16);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(miniMap);

    let svg = `<svg width="22" height="22" viewBox="0 0 20 20"><polygon points="10,2 18,17 2,17" fill="#9B1C1C" stroke="#172228" stroke-width="2"/></svg>`;
    if (status === 'hijau') {
        svg = `<svg width="22" height="22" viewBox="0 0 20 20"><circle cx="10" cy="10" r="7" fill="#146635" stroke="#172228" stroke-width="2"/></svg>`;
    } else if (status === 'kuning') {
        svg = `<svg width="22" height="22" viewBox="0 0 20 20"><polygon points="10,2 18,10 10,18 2,10" fill="#EAB308" stroke="#172228" stroke-width="2"/></svg>`;
    }

    L.marker([lat, lng], {
        icon: L.divIcon({ html: svg, className: '', iconSize: [22, 22], iconAnchor: [11, 11] })
    }).addTo(miniMap);
});
</script>
@endpush