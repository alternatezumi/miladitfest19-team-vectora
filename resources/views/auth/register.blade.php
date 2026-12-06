@extends('layouts.app')

@section('title', 'Daftar Akun — PKL Tertata')

@push('styles')
    @vite(['resources/css/dashboard-theme.css'])
@endpush

@section('content')
<section class="dash-page" aria-labelledby="register-heading">
    <div class="dash-container dash-container--auth">
        <div class="dash-auth-single">
            <div class="dash-card dash-animate-in">
                <header class="dash-card__navy-header">
                    <div class="dash-card__navy-top">
                        <p class="dash-card__eyebrow">PKL Tertata · Pemerintah Kota Pekanbaru</p>
                        <span class="dash-glass-badge">Registrasi Publik</span>
                    </div>
                    <h1 id="register-heading" class="dash-card__title">Daftar Akun Baru</h1>
                    <p class="dash-card__subtitle">
                        Buat akun PKL Mandiri atau Ketua Paguyuban untuk mulai mengajukan pendaftaran lapak.
                    </p>
                </header>

                <div class="dash-card__body">
                    @if (session('galat'))
                        <div class="dash-alert dash-alert--error" role="alert">
                            {{ session('galat') }}
                        </div>
                    @elseif ($errors->any())
                        <div class="dash-alert dash-alert--error" role="alert">
                            Mohon periksa kembali isian formulir Anda. Terdapat data yang belum sesuai.
                        </div>
                    @endif

                    @php
                        $peranTerpilih = old('peran', 'pkl');
                    @endphp

                    <form method="POST" action="{{ route('register.store') }}" novalidate>
                        @csrf

                        <div class="dash-field">
                            <span class="dash-label">Tipe Akun</span>
                            <div class="dash-field-row" role="radiogroup" aria-label="Pilih tipe akun">
                                <label class="dash-checkbox-row" style="margin: 0; padding: 0.625rem 0.75rem; border: 1px solid var(--dash-border-control); border-radius: var(--dash-radius-sm); cursor: pointer;">
                                    <input
                                        type="radio"
                                        name="peran"
                                        value="pkl"
                                        {{ $peranTerpilih === 'pkl' ? 'checked' : '' }}
                                    >
                                    <span>
                                        <strong>PKL Mandiri</strong>
                                    </span>
                                </label>
                                <label class="dash-checkbox-row" style="margin: 0; padding: 0.625rem 0.75rem; border: 1px solid var(--dash-border-control); border-radius: var(--dash-radius-sm); cursor: pointer;">
                                    <input
                                        type="radio"
                                        name="peran"
                                        value="ketua_paguyuban"
                                        {{ $peranTerpilih === 'ketua_paguyuban' ? 'checked' : '' }}
                                    >
                                    <span>
                                        <strong>Ketua Paguyuban</strong>
                                    </span>
                                </label>
                            </div>
                            @error('peran')
                                <p class="dash-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="dash-field">
                            <label for="nama" class="dash-label">Nama Lengkap</label>
                            <input
                                id="nama"
                                name="nama"
                                type="text"
                                class="dash-input"
                                value="{{ old('nama') }}"
                                placeholder="Contoh: Budi Santoso"
                                autocomplete="name"
                                required
                                autofocus
                                aria-invalid="{{ $errors->has('nama') ? 'true' : 'false' }}"
                                @if ($errors->has('nama')) aria-describedby="nama-error" @endif
                            >
                            @error('nama')
                                <p id="nama-error" class="dash-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="dash-field-row">
                            <div class="dash-field">
                                <label for="email" class="dash-label">Email</label>
                                <input
                                    id="email"
                                    name="email"
                                    type="email"
                                    class="dash-input"
                                    value="{{ old('email') }}"
                                    placeholder="email@example.com"
                                    autocomplete="email"
                                    required
                                    aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                                    @if ($errors->has('email')) aria-describedby="email-error" @endif
                                >
                                @error('email')
                                    <p id="email-error" class="dash-field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="dash-field">
                                <label for="no_hp" class="dash-label">No. HP / WhatsApp</label>
                                <input
                                    id="no_hp"
                                    name="no_hp"
                                    type="text"
                                    class="dash-input"
                                    value="{{ old('no_hp') }}"
                                    placeholder="0812xxxxxxxx"
                                    autocomplete="tel"
                                    required
                                    aria-invalid="{{ $errors->has('no_hp') ? 'true' : 'false' }}"
                                    @if ($errors->has('no_hp')) aria-describedby="no-hp-error" @endif
                                >
                                @error('no_hp')
                                    <p id="no-hp-error" class="dash-field-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div id="paguyuban-fields" @if ($peranTerpilih !== 'ketua_paguyuban') hidden @endif>
                            <div class="dash-field">
                                <label for="nama_paguyuban" class="dash-label">Nama Kelompok Paguyuban</label>
                                <input
                                    id="nama_paguyuban"
                                    name="nama_paguyuban"
                                    type="text"
                                    class="dash-input"
                                    value="{{ old('nama_paguyuban') }}"
                                    placeholder="Contoh: Paguyuban Kuliner Jl. Cut Nyak Dhien"
                                    aria-invalid="{{ $errors->has('nama_paguyuban') ? 'true' : 'false' }}"
                                    @if ($errors->has('nama_paguyuban')) aria-describedby="nama-paguyuban-error" @endif
                                >
                                @error('nama_paguyuban')
                                    <p id="nama-paguyuban-error" class="dash-field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="dash-field">
                                <label for="kawasan" class="dash-label">Kawasan</label>
                                <input
                                    id="kawasan"
                                    name="kawasan"
                                    type="text"
                                    class="dash-input"
                                    value="{{ old('kawasan') }}"
                                    placeholder="Contoh: Sukajadi, Pekanbaru"
                                    aria-invalid="{{ $errors->has('kawasan') ? 'true' : 'false' }}"
                                    @if ($errors->has('kawasan')) aria-describedby="kawasan-error" @endif
                                >
                                @error('kawasan')
                                    <p id="kawasan-error" class="dash-field-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="dash-field-row">
                            <div class="dash-field">
                                <label for="password" class="dash-label">Kata Sandi</label>
                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    class="dash-input"
                                    placeholder="Minimal 8 karakter"
                                    autocomplete="new-password"
                                    required
                                    aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                    @if ($errors->has('password')) aria-describedby="password-error" @endif
                                >
                                @error('password')
                                    <p id="password-error" class="dash-field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="dash-field">
                                <label for="password_confirmation" class="dash-label">Konfirmasi Kata Sandi</label>
                                <input
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    class="dash-input"
                                    placeholder="Ulangi kata sandi"
                                    autocomplete="new-password"
                                    required
                                >
                            </div>
                        </div>

                        <p class="dash-field-hint" style="margin-bottom: 1rem;">
                            Akun petugas Satpol PP dan Disperindag dikelola secara internal oleh Pemko.
                        </p>

                        <button type="submit" id="btn-submit-register" class="dash-btn dash-btn--primary">
                            Daftar &amp; Lanjut ke Form Lapak
                        </button>
                    </form>

                    <div class="dash-auth-footer" style="display: flex; flex-direction: column; gap: 0.5rem; align-items: center;">
                        <a href="{{ route('login') }}" class="dash-auth-back-link">
                            Sudah punya akun? Masuk di sini
                        </a>
                        <a href="{{ route('peta.index') }}" class="dash-auth-back-link">
                            &larr; Kembali ke Peta Publik
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const radios = document.querySelectorAll('input[name="peran"]');
            const paguyubanFields = document.getElementById('paguyuban-fields');
            const namaPaguyuban = document.getElementById('nama_paguyuban');
            const kawasan = document.getElementById('kawasan');

            function syncPaguyubanFields() {
                const selected = document.querySelector('input[name="peran"]:checked')?.value;
                const isKetua = selected === 'ketua_paguyuban';
                if (paguyubanFields) {
                    paguyubanFields.hidden = !isKetua;
                }
                if (namaPaguyuban) {
                    namaPaguyuban.required = isKetua;
                }
                if (kawasan) {
                    kawasan.required = isKetua;
                }
            }

            radios.forEach((radio) => {
                radio.addEventListener('change', syncPaguyubanFields);
            });
            syncPaguyubanFields();
        });
    </script>
@endpush
