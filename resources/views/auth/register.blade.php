@extends('auth.layout')
@section('title', 'Daftar')
@section('content')
    <h1>Buat akun</h1>
    <p class="muted">Supaya kamu bisa memesan dan memantau pesanan.</p>
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <label class="label" for="name">Nama</label>
        <input class="input" id="name" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
        @error('name') <p class="err" id="name-error">{{ $message }}</p> @enderror

        <label class="label" for="email">Email</label>
        <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
        @error('email') <p class="err" id="email-error">{{ $message }}</p> @enderror

        <label class="label" for="phone">Nomor HP / WA</label>
        <input class="input" id="phone" type="tel" name="phone" value="{{ old('phone') }}" required placeholder="08xxxxxxxxxx" autocomplete="tel" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
        @error('phone') <p class="err" id="phone-error">{{ $message }}</p> @enderror

        <label class="label" for="password">Kata sandi (minimal 8 karakter)</label>
        <input class="input" id="password" type="password" name="password" required minlength="8" autocomplete="new-password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
        @error('password') <p class="err" id="password-error">{{ $message }}</p> @enderror

        <label class="label" for="password_confirmation">Ulangi kata sandi</label>
        <input class="input" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">

        <button class="btn btn--primary btn--block">Daftar</button>
    </form>
    <p class="muted">Sudah punya akun? <a href="{{ route('login') }}" class="link">Masuk</a></p>
@endsection
