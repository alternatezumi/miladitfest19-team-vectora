@extends('layouts.app')

@section('title', 'Masuk — PKL Tertata')

@push('styles')
    @vite(['resources/css/dashboard-theme.css'])
@endpush

@section('content')
<section class="dash-page" aria-labelledby="auth-heading">
    <div class="dash-container dash-container--auth">
        <div class="dash-auth-single">
            <div class="dash-card dash-animate-in">
                <header class="dash-card__navy-header">
                    <div class="dash-card__navy-top">
                        <p class="dash-card__eyebrow">PKL Tertata · Pemerintah Kota Pekanbaru</p>
                        <span class="dash-glass-badge">Akses Terpadu</span>
                    </div>
                    <h1 id="auth-heading" class="dash-card__title">Masuk ke Sistem</h1>
                    <p class="dash-card__subtitle">
                        Gunakan akun terdaftar untuk pendaftaran lapak, verifikasi Satpol PP, atau pengelolaan retribusi.
                    </p>
                </header>

                <div class="dash-card__body">
                    @if (session('sukses'))
                        <div class="dash-alert dash-alert--success" role="status">
                            {{ session('sukses') }}
                        </div>
                    @endif

                    @if (session('galat'))
                        <div class="dash-alert dash-alert--error" role="alert">
                            {{ session('galat') }}
                        </div>
                    @elseif ($errors->any())
                        <div class="dash-alert dash-alert--error" role="alert">
                            Email atau kata sandi belum sesuai. Silakan periksa kembali isian Anda.
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.proses') }}" novalidate>
                        @csrf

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
                                autofocus
                                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                                @if ($errors->has('email')) aria-describedby="email-error" @endif
                            >
                            @error('email')
                                <p id="email-error" class="dash-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="dash-field">
                            <label for="password" class="dash-label">Kata Sandi</label>
                            <div class="dash-input-wrap">
                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    class="dash-input dash-input--with-toggle"
                                    placeholder="Masukkan kata sandi"
                                    autocomplete="current-password"
                                    required
                                    aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                    aria-describedby="{{ $errors->has('password') ? 'password-error' : 'password-hint' }}"
                                >
                                <button
                                    type="button"
                                    id="toggle-password-btn"
                                    class="dash-toggle-pw"
                                    aria-controls="password"
                                    aria-pressed="false"
                                >
                                    Lihat
                                </button>
                            </div>
                            @error('password')
                                <p id="password-error" class="dash-field-error">{{ $message }}</p>
                            @else
                                <p id="password-hint" class="dash-field-hint">
                                    Gunakan kata sandi akun Anda.
                                </p>
                            @enderror
                        </div>

                        <label class="dash-checkbox-row" for="ingat">
                            <input
                                id="ingat"
                                name="ingat"
                                type="checkbox"
                                value="1"
                                {{ old('ingat') ? 'checked' : '' }}
                            >
                            <span>Ingat sesi masuk saya di perangkat ini</span>
                        </label>

                        <button type="submit" id="btn-submit-login" class="dash-btn dash-btn--primary">
                            Masuk
                        </button>
                    </form>

                    <div class="dash-auth-footer" style="display: flex; flex-direction: column; gap: 0.5rem; align-items: center;">
                        <a href="{{ route('register') }}" class="dash-auth-back-link">
                            Belum punya akun PKL atau Ketua Paguyuban? Daftar di sini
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
    @vite(['resources/js/dashboard-ui.js'])
@endpush