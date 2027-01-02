<!DOCTYPE html>
<html lang="id">
<head>
    <title>{{ $title ?? 'Pesan' }} | Kopi Senja</title>
    @include('partials.head')
</head>
<body>
    @include('partials.nav')

    @if (session('status'))
        <div class="wrap"><div class="note note--good" role="status">{{ session('status') }}</div></div>
    @endif

    {{ $slot }}

    <div role="status" aria-live="polite" x-data="{ show: false, msg: '', timer: null }"
         x-on:toast.window="msg = $event.detail.message; show = true; clearTimeout(timer); timer = setTimeout(() => show = false, 2200)">
        <div x-show="show" x-cloak x-transition.opacity class="toast" x-text="msg"></div>
    </div>
</body>
</html>
