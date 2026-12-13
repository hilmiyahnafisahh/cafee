@extends('auth.layout')
@section('title', 'Daftar')
@section('content')
    <h1 class="h1-sm">Buat akun</h1>
    <p class="muted-sm">Cuma butuh 1 menit.</p>
    <form method="POST" action="{{ route('register') }}" class="form">
        @csrf
        <label class="label" for="name">Nama</label>
        <input class="input" id="name" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name">
        @error('name') <p class="err">{{ $message }}</p> @enderror

        <label class="label" for="email">Email</label>
        <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
        @error('email') <p class="err">{{ $message }}</p> @enderror

        <label class="label" for="phone">Nomor HP / WA</label>
        <input class="input" id="phone" name="phone" value="{{ old('phone') }}" required inputmode="tel" placeholder="08xxxxxxxxxx" autocomplete="tel">
        @error('phone') <p class="err">{{ $message }}</p> @enderror

        <label class="label" for="password">Kata sandi (min. 8 karakter)</label>
        <input class="input" id="password" type="password" name="password" required autocomplete="new-password">
        @error('password') <p class="err">{{ $message }}</p> @enderror

        <label class="label" for="password_confirmation">Ulangi kata sandi</label>
        <input class="input" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">

        <button class="btn-order btn-block">Daftar & mulai pesan</button>
    </form>
    <p class="muted-sm center">Sudah punya akun? <a href="{{ route('login') }}" class="link">Masuk</a></p>
@endsection
