<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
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
                                   class="py-4 border-b-2 transition-colors {{ request()->routeIs('retribusi.*') ? 'border-white text-white font-medium' : 'border-transparent text-slate-300 hover:text-white' }}">
                                    Retribusi
                                </a>
                                <a href="{{ route('zona.index') }}"
                                   class="py-4 border-b-2 transition-colors {{ request()->routeIs('zona.*') ? 'border-white text-white font-medium' : 'border-transparent text-slate-300 hover:text-white' }}">
                                    Zona &amp; Tarif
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
                        <a href="{{ route('register') }}"
                           class="px-3.5 py-1.5 text-sm font-medium text-white bg-[#1B5FA8] hover:bg-[#164e8a] rounded-md transition-colors">
                            Registrasi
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
        <div id="mobile-menu" class="hidden md:hidden bg-[#172228] border-t border-white/10 px-4 py-3 space-y-1 text-sm">
            <a href="{{ route('peta.index') }}"
               class="min-h-[44px] flex items-center px-2.5 rounded-md transition-colors {{ request()->routeIs('peta.index') ? 'bg-white/10 text-white font-medium' : 'text-slate-200 hover:bg-white/5' }}">Peta</a>
            @guest
                <a href="{{ route('peta.index') }}#tentang"
                   class="min-h-[44px] flex items-center px-2.5 rounded-md text-slate-200 hover:bg-white/5 transition-colors">Tentang</a>
                <div class="pt-2 flex gap-2">
                    <a href="{{ route('login') }}" class="flex-1 min-h-[44px] flex items-center justify-center border border-white/30 text-white rounded-md">Masuk</a>
                    <a href="{{ route('register') }}" class="flex-1 min-h-[44px] flex items-center justify-center bg-[#1B5FA8] text-white rounded-md">Daftar Lapak</a>
                </div>
            @else
                @if(auth()->user()->punyaPeran('pkl', 'ketua_paguyuban'))
                    <a href="{{ route('pendaftaran.create') }}"
                       class="min-h-[44px] flex items-center px-2.5 rounded-md transition-colors {{ request()->routeIs('pendaftaran.create') ? 'bg-white/10 text-white font-medium' : 'text-slate-200 hover:bg-white/5' }}">Daftar Lapak</a>
                    <a href="{{ route('pendaftaran.saya') }}"
                       class="min-h-[44px] flex items-center px-2.5 rounded-md transition-colors {{ request()->routeIs('pendaftaran.saya') ? 'bg-white/10 text-white font-medium' : 'text-slate-200 hover:bg-white/5' }}">Lapak Saya</a>
                    <a href="{{ route('retribusi.riwayat') }}"
                       class="min-h-[44px] flex items-center px-2.5 rounded-md transition-colors {{ request()->routeIs('retribusi.riwayat') ? 'bg-white/10 text-white font-medium' : 'text-slate-200 hover:bg-white/5' }}">Retribusi</a>
                @endif
                @if(auth()->user()->punyaPeran('admin_satpol'))
                    <a href="{{ route('verifikasi.index') }}"
                       class="min-h-[44px] flex items-center px-2.5 rounded-md transition-colors {{ request()->routeIs('verifikasi.*') ? 'bg-white/10 text-white font-medium' : 'text-slate-200 hover:bg-white/5' }}">Antrean Verifikasi</a>
                @endif
                @if(auth()->user()->punyaPeran('admin_disperindag'))
                    <a href="{{ route('retribusi.index') }}"
                       class="min-h-[44px] flex items-center px-2.5 rounded-md transition-colors {{ request()->routeIs('retribusi.*') ? 'bg-white/10 text-white font-medium' : 'text-slate-200 hover:bg-white/5' }}">Retribusi</a>
                    <a href="{{ route('zona.index') }}"
                       class="min-h-[44px] flex items-center px-2.5 rounded-md transition-colors {{ request()->routeIs('zona.*') ? 'bg-white/10 text-white font-medium' : 'text-slate-200 hover:bg-white/5' }}">Zona &amp; Tarif</a>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="pt-2 border-t border-white/10">
                    @csrf
                    <button type="submit" class="w-full min-h-[44px] border border-white/30 text-white rounded-md text-xs">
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
    <footer class="bg-white border-t border-slate-200 mt-0">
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
        document.querySelectorAll('#mobile-menu a[href*="#"]').forEach(function (link) {
            link.addEventListener('click', function () {
                const menu = document.getElementById('mobile-menu');
                const btn = document.getElementById('btn-mobile-menu');
                if (menu && !menu.classList.contains('hidden')) {
                    menu.classList.add('hidden');
                    btn?.setAttribute('aria-expanded', 'false');
                }
            });
        });
    </script>
    @stack('scripts')
</body>
</html>