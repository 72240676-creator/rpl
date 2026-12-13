@extends('layouts.app')
@section('title', 'Lupa Kata Sandi - EV Charge')

@section('content')

<style>
    .ev-login-page {
        width: 100%;
        max-width: 1450px;
        height: min(680px, calc(100vh - 120px));
        min-height: 560px;
        display: grid;
        grid-template-columns: 1.05fr 0.95fr;
        background: white;
        border-radius: 28px;
        overflow: hidden;
        box-shadow: 0 20px 60px rgba(30,64,175,.10);
        border: 1px solid #e5edf8;
        margin: auto;
    }

    .ev-hero {
        position: relative;
        min-height: 0;
        overflow: hidden;
        background: #dff2ff;
    }

    .ev-hero img {
        position: absolute;
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center;
        inset: 0;
    }

    .hero-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(219,240,255,.05), transparent 60%, rgba(4,50,90,.12));
        pointer-events: none;
    }

    .ev-login-right {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 25px 45px;
        background: #fff;
        min-width: 0;
    }

    .login-box {
        width: 100%;
        max-width: 450px;
    }

    .login-brand {
        text-align: center;
        margin-bottom: 16px;
    }

    .login-brand .logo {
        font-size: 32px;
        font-weight: 800;
        color: #059669;
        letter-spacing: -1px;
    }

    .login-brand .logo span {
        color: #2563eb;
    }

    .login-heading {
        text-align: center;
        margin-bottom: 20px;
    }

    .login-heading h2 {
        font-size: 26px;
        color: #0f172a;
        margin-bottom: 6px;
        font-weight: 700;
    }

    .login-heading p {
        color: #64748b;
        font-size: 13px;
        margin: 0;
    }

    .input-group {
        margin-bottom: 14px;
        display: flex;
        flex-direction: column;
    }

    .input-group label {
        font-size: 12px;
        font-weight: 600;
        color: #334155;
        margin-bottom: 5px;
    }

    .input-group input {
        padding: 10px 14px;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        font-size: 13px;
        outline: none;
        transition: 0.2s;
    }

    .input-group input:focus {
        border-color: #059669;
        box-shadow: 0 0 0 3px rgba(5,150,105,0.12);
    }

    .error-text {
        color: #ef4444;
        font-size: 11px;
        margin-top: 4px;
    }

    .btn-submit {
        width: 100%;
        padding: 12px;
        background: #059669;
        color: white;
        border: none;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: 0.2s;
        margin-top: 10px;
    }

    .btn-submit:hover {
        background: #047857;
    }

    .back-wrapper {
        text-align: center;
        margin-top: 18px;
        font-size: 13px;
        color: #64748b;
    }

    .back-wrapper a {
        color: #2563eb;
        text-decoration: none;
        font-weight: 600;
    }

    .back-wrapper a:hover {
        text-decoration: underline;
    }

    @media(max-width: 900px) {
        .ev-login-page {
            grid-template-columns: 1fr;
            max-width: 550px;
            height: auto;
        }
        .ev-hero {
            display: none;
        }
    }
</style>

<div class="ev-login-page">

    <div class="ev-hero">
        <img src="{{ asset('images/ev-login-hero.png') }}" alt="SPKLU EV Charge">
        <div class="hero-overlay"></div>
    </div>

    <div class="ev-login-right">
        <div class="login-box">

            <div class="login-brand">
                <div class="logo">⚡ EV <span>Charge</span></div>
            </div>

            <div class="login-heading">
                <h2>Pulihkan Kata Sandi</h2>
                <p>Masukkan email dan nomor telepon terdaftar Anda untuk mengatur ulang kata sandi.</p>
            </div>

            <form action="{{ route('password.update') }}" method="POST">
                @csrf

                <div class="input-group">
                    <label for="email">Alamat Email Terdaftar</label>
                    <input type="email" name="email" id="email" value="{{ old('email', request('email')) }}" required placeholder="nama@email.com">
                    @error('email')
                        <span class="error-text">{{ $message }}</span>
                    @enderror
                </div>

                <div class="input-group">
                    <label for="nomor_telepon">Nomor Telepon / WhatsApp</label>
                    <input type="text" name="nomor_telepon" id="nomor_telepon" value="{{ old('nomor_telepon') }}" required placeholder="Contoh: 081234567890">
                    @error('nomor_telepon')
                        <span class="error-text">{{ $message }}</span>
                    @enderror
                </div>

                <div class="input-group">
                    <label for="password">Kata Sandi Baru</label>
                    <input type="password" name="password" id="password" required minlength="8" placeholder="Minimal 8 karakter">
                    @error('password')
                        <span class="error-text">{{ $message }}</span>
                    @enderror
                </div>

                <div class="input-group">
                    <label for="password_confirmation">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required minlength="8" placeholder="Ulangi kata sandi baru">
                </div>

                <button type="submit" class="btn-submit">
                    🔐 Simpan Kata Sandi Baru
                </button>

                <div class="back-wrapper">
                    <p>Ingat kata sandi Anda? <a href="{{ route('login') }}">Kembali ke Login</a></p>
                </div>
            </form>

        </div>
    </div>

</div>

@endsection
