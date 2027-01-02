@extends('auth.layout')
@section('title', 'Masuk')
@section('content')
    <h1>Masuk</h1>
    <p class="muted">Untuk pelanggan, karyawan, dan owner.</p>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <label class="label" for="email">Email</label>
        <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
        @error('email') <p class="err" id="email-error">{{ $message }}</p> @enderror

        <label class="label" for="password">Kata sandi</label>
        <input class="input" id="password" type="password" name="password" required autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
        @error('password') <p class="err" id="password-error">{{ $message }}</p> @enderror

        <label class="check"><input type="checkbox" name="remember"> Ingat saya</label>
        <button class="btn btn--primary btn--block">Masuk</button>
    </form>
    <p class="muted">Belum punya akun? <a href="{{ route('register') }}" class="link">Daftar</a></p>
@endsection
