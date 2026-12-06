@extends('layouts.app')

@section('title', 'Peta Lapak PKL Pekanbaru — PKL Tertata')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
@endpush

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-10">
    {{-- Header Judul + Counter Kanan --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-5">
        <h1 class="text-2xl font-bold text-[#172228] tracking-tight">Peta Lapak PKL Pekanbaru</h1>
        <p id="counter-lapak" class="text-xs font-medium text-[#55626B]">Memuat data lapak...</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Panel Filter Kiri --}}
        <aside class="lg:col-span-3 bg-white border border-slate-200 rounded-xl p-4">
            <h2 class="text-sm font-bold text-[#172228] mb-3.5">Filter Lapak</h2>

            <form id="form-filter-peta" class="space-y-4">
                <div>
                    <label for="filter-kecamatan" class="block text-xs font-medium text-[#55626B] mb-1">Kecamatan</label>
                    <select id="filter-kecamatan" class="w-full rounded-md border-slate-300 text-sm text-[#172228] focus:border-[#1B5FA8] focus:ring-[#1B5FA8]">
                        <option value="">Semua Kecamatan</option>
                        @foreach($kecamatanList as $kec)
                            <option value="{{ $kec }}">{{ $kec }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-zona" class="block text-xs font-medium text-[#55626B] mb-1">Zona</label>
                    <select id="filter-zona" class="w-full rounded-md border-slate-300 text-sm text-[#172228] focus:border-[#1B5FA8] focus:ring-[#1B5FA8]">
                        <option value="">Semua Zona</option>
                        @foreach($zonaList as $zona)
                            <option value="{{ $zona->id }}">{{ $zona->nama_ruas }} ({{ $zona->kecamatan }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <span class="block text-xs font-medium text-[#55626B] mb-2">Status Lapak</span>
                    <div class="space-y-2.5 text-sm text-[#172228]">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="status" value="hijau" checked class="rounded border-slate-300 text-[#1B5FA8] focus:ring-[#1B5FA8]">
                            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 16 16"><circle cx="8" cy="8" r="6" fill="#146635" stroke="#172228" stroke-width="1.5"/></svg>
                            <span>Legal / Berizin</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="status" value="kuning" checked class="rounded border-slate-300 text-[#1B5FA8] focus:ring-[#1B5FA8]">
                            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 16 16"><polygon points="8,1 15,8 8,15 1,8" fill="#EAB308" stroke="#172228" stroke-width="1.5"/></svg>
                            <span>Menunggu Verifikasi</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="status" value="merah" checked class="rounded border-slate-300 text-[#1B5FA8] focus:ring-[#1B5FA8]">
                            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 16 16"><polygon points="8,2 15,14 1,14" fill="#9B1C1C" stroke="#172228" stroke-width="1.5"/></svg>
                            <span>Tidak Sesuai Ketentuan</span>
                        </label>
                    </div>
                </div>

                <div class="pt-1 flex items-center gap-3">
                    <button type="submit" id="btn-terapkan"
                            class="px-4 py-2 bg-[#1B5FA8] hover:bg-[#164e8a] text-white text-sm font-medium rounded-md transition-colors">
                        Terapkan
                    </button>
                    <button type="button" id="btn-reset"
                            class="text-sm font-medium text-[#1B5FA8] hover:underline">
                        Atur ulang
                    </button>
                </div>

                <p class="pt-3 border-t border-slate-100 text-[11px] leading-relaxed text-[#55626B]">
                    Peta publik hanya memuat nama usaha, jenis dagangan, status, dan jam berlaku sesuai prinsip minimisasi data.
                </p>
            </form>
        </aside>

        {{-- Area Peta Utama --}}
        <div class="lg:col-span-9 relative bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div id="peta-publik" class="w-full h-[500px] lg:h-[600px] z-10"></div>

            {{-- Legenda Warna di Pojok Kiri Bawah (sesuai Figma) --}}
            <div class="absolute bottom-3 left-3 px-2.5 py-2 text-[11px] sm:bottom-4 sm:left-4 sm:px-3.5 sm:py-2.5 sm:text-xs z-[400] bg-white/95 border border-slate-200 rounded-lg space-y-1.5 shadow-sm">
                <div class="font-bold text-[#172228] mb-1">Legenda Warna</div>
                <div class="flex items-center gap-2 text-[#172228]">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 16 16"><circle cx="8" cy="8" r="6" fill="#146635" stroke="#172228" stroke-width="1.5"/></svg>
                    <span>Legal / Berizin</span>
                </div>
                <div class="flex items-center gap-2 text-[#172228]">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 16 16"><polygon points="8,1 15,8 8,15 1,8" fill="#EAB308" stroke="#172228" stroke-width="1.5"/></svg>
                    <span>Menunggu Verifikasi</span>
                </div>
                <div class="flex items-center gap-2 text-[#172228]">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 16 16"><polygon points="8,2 15,14 1,14" fill="#9B1C1C" stroke="#172228" stroke-width="1.5"/></svg>
                    <span>Tidak Sesuai Ketentuan</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Bagian Tentang & Kebijakan Privasi (target link navbar & footer) --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mt-8">
        <section id="tentang" class="scroll-mt-20 bg-white border border-slate-200 rounded-xl p-5">
            <h2 class="text-base font-bold text-[#172228]">Tentang PKL Tertata</h2>
            <p class="text-sm text-[#55626B] mt-2 leading-relaxed">
                PKL Tertata menyatukan pendataan perizinan lapak, pemetaan ruang publik Kota Pekanbaru, dan pencatatan retribusi resmi agar pedagang, paguyuban, dan pemerintah memiliki satu rujukan data yang transparan.
            </p>
        </section>

        <section id="kebijakan-privasi" class="scroll-mt-20 bg-white border border-slate-200 rounded-xl p-5">
            <h2 class="text-base font-bold text-[#172228]">Kebijakan Privasi (UU No. 27/2022)</h2>
            <p class="text-sm text-[#55626B] mt-2 leading-relaxed">
                Data pribadi pemilik lapak (nama lengkap, nomor HP, catatan verifikasi internal, dan riwayat tagihan) tidak dipublikasikan pada peta umum dan hanya dapat diakses oleh pihak berwenang sesuai perannya.
            </p>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const urlApi = @json($urlApiPeta);
    const pusat = @json($pusatPeta);
    const baseDetailUrl = "{{ url('/lapak') }}";

    const map = L.map('peta-publik').setView([pusat.lat, pusat.lng], pusat.zoom);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    const markerLayer = L.layerGroup().addTo(map);
    const counterEl = document.getElementById('counter-lapak');

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    // Ikon 3 bentuk sesuai Master Component Map/Marker Figma
    function buatIkonMarker(status) {
        let svg = '';
        if (status === 'hijau') {
            svg = `<svg width="20" height="20" viewBox="0 0 20 20"><circle cx="10" cy="10" r="7" fill="#146635" stroke="#172228" stroke-width="2"/></svg>`;
        } else if (status === 'kuning') {
            svg = `<svg width="20" height="20" viewBox="0 0 20 20"><polygon points="10,2 18,10 10,18 2,10" fill="#EAB308" stroke="#172228" stroke-width="2"/></svg>`;
        } else {
            svg = `<svg width="20" height="20" viewBox="0 0 20 20"><polygon points="10,2 18,17 2,17" fill="#9B1C1C" stroke="#172228" stroke-width="2"/></svg>`;
        }
        return L.divIcon({
            html: svg,
            className: '',
            iconSize: [20, 20],
            iconAnchor: [10, 10],
            popupAnchor: [0, -10]
        });
    }

    function kelasBadge(status) {
        if (status === 'hijau') return 'bg-emerald-50 text-[#146635] border border-emerald-200';
        if (status === 'kuning') return 'bg-amber-50 text-[#6D4900] border border-amber-200';
        return 'bg-red-50 text-[#9B1C1C] border border-red-200';
    }

    async function muatMarker() {
        counterEl.textContent = 'Memuat data lapak...';
        const params = new URLSearchParams();

        const kecamatan = document.getElementById('filter-kecamatan').value;
        const zonaId = document.getElementById('filter-zona').value;
        const statusTerpilih = Array.from(document.querySelectorAll('input[name="status"]:checked')).map(el => el.value);

        if (kecamatan) params.set('kecamatan', kecamatan);
        if (zonaId) params.set('zona_id', zonaId);
        if (statusTerpilih.length === 0) {
            markerLayer.clearLayers();
            counterEl.textContent = 'Menampilkan 0 lapak (pilih minimal 1 status)';
            return;
        }
        params.set('status', statusTerpilih.join(','));

        try {
            const res = await fetch(`${urlApi}?${params.toString()}`, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error('API error');

            const json = await res.json();
            const daftar = json.data || [];
            markerLayer.clearLayers();

            daftar.forEach(item => {
                const marker = L.marker([item.latitude, item.longitude], {
                    icon: buatIkonMarker(item.status_peta)
                });

                const jam = (item.jam_mulai && item.jam_selesai)
                    ? `${escapeHtml(item.jam_mulai)} - ${escapeHtml(item.jam_selesai)}`
                    : '-';

                const popupHtml = `
                    <div class="text-xs space-y-2 min-w-[200px] text-[#172228]">
                        <div class="font-bold text-sm leading-snug">${escapeHtml(item.nama_usaha)}</div>
                        <div>
                            <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-semibold ${kelasBadge(item.status_peta)}">
                                ${escapeHtml(item.label_status)}
                            </span>
                        </div>
                        <div class="space-y-0.5 text-[#55626B]">
                            <div>Jenis: <span class="text-[#172228]">${escapeHtml(item.jenis_dagangan)}</span></div>
                            <div>Jam: <span class="text-[#172228]">${jam}</span></div>
                            <div>Zona: <span class="text-[#172228]">${escapeHtml(item.nama_zona)}</span></div>
                        </div>
                        <div class="pt-1 border-t border-slate-100">
                            <a href="${baseDetailUrl}/${encodeURIComponent(item.id)}"
                               class="font-semibold text-[#1B5FA8] hover:underline">
                                Lihat detail &rarr;
                            </a>
                        </div>
                    </div>
                `;

                marker.bindPopup(popupHtml);
                marker.addTo(markerLayer);
            });

            counterEl.textContent = `Menampilkan ${daftar.length} lapak`;
        } catch (err) {
            counterEl.textContent = 'Gagal memuat data peta.';
        }
    }

    document.getElementById('form-filter-peta').addEventListener('submit', function (e) {
        e.preventDefault();
        muatMarker();
    });

    document.getElementById('btn-reset').addEventListener('click', function () {
        document.getElementById('filter-kecamatan').value = '';
        document.getElementById('filter-zona').value = '';
        document.querySelectorAll('input[name="status"]').forEach(cb => cb.checked = true);
        muatMarker();
    });

    muatMarker();
});
</script>
@endpush