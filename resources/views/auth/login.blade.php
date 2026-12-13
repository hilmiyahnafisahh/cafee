@extends('auth.layout')
@section('title', 'Masuk')
@section('content')
    <h1 class="h1-sm">Masuk</h1>
    <p class="muted-sm">Untuk customer, karyawan, dan owner.</p>
    <form method="POST" action="{{ route('login') }}" class="form">
        @csrf
        <label class="label" for="email">Email</label>
        <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
        @error('email') <p class="err">{{ $message }}</p> @enderror

        <label class="label" for="password">Kata sandi</label>
        <input class="input" id="password" type="password" name="password" required autocomplete="current-password">
        @error('password') <p class="err">{{ $message }}</p> @enderror

        <label class="check"><input type="checkbox" name="remember"> Ingat saya</label>
        <button class="btn-order btn-block">Masuk</button>
    </form>
    <p class="muted-sm center">Belum punya akun? <a href="{{ route('register') }}" class="link">Daftar gratis</a></p>
@endsection
