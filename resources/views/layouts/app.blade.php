<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'PKL Tertata — Peta Lapak & Retribusi Pekanbaru')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col bg-[#F8F7F4] text-[#172228] antialiased">

    {{-- Navbar Gelap (#172228) sesuai Master Component Shell/Navbar --}}
    <header class="bg-[#172228] text-white sticky top-0 z-40 border-b border-white/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-14">
                {{-- Kiri: Brand + Navigasi --}}
                <div class="flex items-center gap-6">
                    <a href="{{ route('peta.index') }}" class="flex items-center gap-2.5 font-bold text-base tracking-tight text-white">
                        <span class="w-7 h-7 rounded-md bg-[#1B5FA8] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                            </svg>
                        </span>
                        <span>PKL Tertata</span>
                    </a>

                    <nav class="hidden md:flex items-center gap-5 text-sm">
                        <a href="{{ route('peta.index') }}"
                           class="py-4 border-b-2 transition-colors {{ request()->routeIs('peta.index') ? 'border-white text-white font-medium' : 'border-transparent text-slate-300 hover:text-white' }}">
                            Peta
                        </a>

                        @guest
                            <a href="{{ route('peta.index') }}#tentang"
                               class="py-4 border-b-2 border-transparent text-slate-300 hover:text-white transition-colors">
                                Tentang
                            </a>
                        @endguest

                        @auth
                            @if(auth()->user()->punyaPeran('pkl', 'ketua_paguyuban'))
                                <a href="{{ route('pendaftaran.create') }}"
                                   class="py-4 border-b-2 transition-colors {{ request()->routeIs('pendaftaran.create') ? 'border-white text-white font-medium' : 'border-transparent text-slate-300 hover:text-white' }}">
                                    Daftar Lapak
                                </a>
                                <a href="{{ route('pendaftaran.saya') }}"
                                   class="py-4 border-b-2 transition-colors {{ request()->routeIs('pendaftaran.saya') ? 'border-white text-white font-medium' : 'border-transparent text-slate-300 hover:text-white' }}">
                                    Lapak Saya
                                </a>
                                <a href="{{ route('retribusi.riwayat') }}"
                                   class="py-4 border-b-2 transition-colors {{ request()->routeIs('retribusi.riwayat') ? 'border-white text-white font-medium' : 'border-transparent text-slate-300 hover:text-white' }}">
                                    Retribusi
                                </a>
                            @endif

                            @if(auth()->user()->punyaPeran('admin_satpol'))
                                <a href="{{ route('verifikasi.index') }}"
                                   class="py-4 border-b-2 transition-colors {{ request()->routeIs('verifikasi.*') ? 'border-white text-white font-medium' : 'border-transparent text-slate-300 hover:text-white' }}">
                                    Antrean Verifikasi
                                </a>
                            @endif

                            @if(auth()->user()->punyaPeran('admin_disperindag'))
                                <a href="{{ route('retribusi.index') }}"
                                   class="py-4 border-b-2 transition-colors {{ request()->routeIs('retribusi.*') || request()->routeIs('zona.*') ? 'border-white text-white font-medium' : 'border-transparent text-slate-300 hover:text-white' }}">
                                    Retribusi
                                </a>
                            @endif
                        @endauth
                    </nav>
                </div>

                {{-- Kanan: Aksi Auth --}}
                <div class="hidden md:flex items-center gap-2.5">
                    @guest
                        <a href="{{ route('login') }}"
                           class="px-3.5 py-1.5 text-sm font-medium text-white border border-white/30 hover:bg-white/10 rounded-md transition-colors">
                            Masuk
                        </a>
                        <a href="{{ route('pendaftaran.create') }}"
                           class="px-3.5 py-1.5 text-sm font-medium text-white bg-[#1B5FA8] hover:bg-[#164e8a] rounded-md transition-colors">
                            Daftar Lapak
                        </a>
                    @else
                        @php
                            $labelPeran = match(auth()->user()->peran) {
                                'pkl' => 'PKL',
                                'ketua_paguyuban' => 'Ketua Paguyuban',
                                'admin_satpol' => 'Admin Satpol PP',
                                'admin_disperindag' => 'Admin Disperindag',
                                default => auth()->user()->peran,
                            };
                        @endphp
                        <span class="text-xs text-slate-300 mr-1">
                            {{ auth()->user()->nama }} &middot; {{ $labelPeran }}
                        </span>
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit"
                                    class="px-3 py-1.5 text-xs font-medium text-white border border-white/30 hover:bg-white/10 rounded-md transition-colors">
                                Keluar
                            </button>
                        </form>
                    @endguest
                </div>

                {{-- Tombol Mobile --}}
                <button id="btn-mobile-menu" type="button" aria-expanded="false" aria-controls="mobile-menu"
                        class="md:hidden p-2 rounded-md text-slate-300 hover:text-white hover:bg-white/10">
                    <span class="sr-only">Buka menu</span>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Menu Mobile --}}
        <div id="mobile-menu" class="hidden md:hidden bg-[#172228] border-t border-white/10 px-4 py-3 space-y-2 text-sm">
            <a href="{{ route('peta.index') }}" class="block py-1.5 text-white font-medium">Peta</a>
            @guest
                <a href="{{ route('peta.index') }}#tentang" class="block py-1.5 text-slate-300">Tentang</a>
                <div class="pt-2 flex gap-2">
                    <a href="{{ route('login') }}" class="flex-1 text-center py-2 border border-white/30 text-white rounded-md">Masuk</a>
                    <a href="{{ route('pendaftaran.create') }}" class="flex-1 text-center py-2 bg-[#1B5FA8] text-white rounded-md">Daftar Lapak</a>
                </div>
            @else
                @if(auth()->user()->punyaPeran('pkl', 'ketua_paguyuban'))
                    <a href="{{ route('pendaftaran.create') }}" class="block py-1.5 text-slate-200">Daftar Lapak</a>
                    <a href="{{ route('pendaftaran.saya') }}" class="block py-1.5 text-slate-200">Lapak Saya</a>
                    <a href="{{ route('retribusi.riwayat') }}" class="block py-1.5 text-slate-200">Retribusi</a>
                @endif
                @if(auth()->user()->punyaPeran('admin_satpol'))
                    <a href="{{ route('verifikasi.index') }}" class="block py-1.5 text-slate-200">Antrean Verifikasi</a>
                @endif
                @if(auth()->user()->punyaPeran('admin_disperindag'))
                    <a href="{{ route('retribusi.index') }}" class="block py-1.5 text-slate-200">Retribusi</a>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="pt-2 border-t border-white/10">
                    @csrf
                    <button type="submit" class="w-full py-2 border border-white/30 text-white rounded-md text-xs">
                        Keluar ({{ auth()->user()->nama }})
                    </button>
                </form>
            @endguest
        </div>
    </header>

    {{-- Flash Message --}}
    @if(session('sukses') || session('galat'))
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-4">
            @if(session('sukses'))
                <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-[#146635] text-sm font-medium">
                    {{ session('sukses') }}
                </div>
            @endif
            @if(session('galat'))
                <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-[#9B1C1C] text-sm font-medium">
                    {{ session('galat') }}
                </div>
            @endif
        </div>
    @endif

    {{-- Konten Utama --}}
    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Footer Putih sesuai Master Component Shell/Footer --}}
    <footer class="bg-white border-t border-slate-200 mt-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 space-y-1.5">
            <div class="flex flex-wrap items-center gap-5 text-xs font-medium text-[#1B5FA8]">
                <a href="{{ route('peta.index') }}" class="hover:underline">Peta</a>
                <a href="{{ route('peta.index') }}#tentang" class="hover:underline">Tentang</a>
                <a href="{{ route('peta.index') }}#kebijakan-privasi" class="hover:underline">Kebijakan Privasi</a>
            </div>
            <p class="text-xs text-[#55626B]">
                Pemerintah Kota Pekanbaru, kawasan percontohan, data demo.
            </p>
        </div>
    </footer>

    <script>
        document.getElementById('btn-mobile-menu')?.addEventListener('click', function () {
            const menu = document.getElementById('mobile-menu');
            const isHidden = menu.classList.toggle('hidden');
            this.setAttribute('aria-expanded', String(!isHidden));
        });
    </script>
    @stack('scripts')
</body>
</html>