<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title') | Kasir Kopi Senja</title>
  <link rel="stylesheet" href="{{ asset('css/cafe-kasir.css') }}">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
<div class="kasir-shell">
  <aside class="kasir-sidebar">
    <div class="k-brand">
      <img src="{{ asset('images/logo-cafe.png') }}" alt="Logo" style="border-radius:50%;">
      <div>
        <div class="k-name">Kopi Senja</div>
        <div class="k-sub">Panel Kasir</div>
      </div>
    </div>
    <div class="mb-4">
      @foreach(['kasir.dashboard' => 'Dashboard', 'kasir.pesanan' => 'Pesanan Masuk', 'kasir.pembayaran' => 'Pembayaran', 'kasir.stok_menu' => 'Stok & Menu', 'kasir.laporan_penjualan' => 'Laporan Penjualan'] as $r => $label)
        <a href="{{ route($r) }}" class="d-block p-3 rounded-3 mb-2 {{ request()->routeIs($r) ? 'active' : '' }}">{{ $label }}</a>
      @endforeach
    </div>
    <form action="{{ route('kasir.logout') }}" method="POST">
      @csrf
      <button type="submit" class="k-logout-btn"><i class="bi bi-box-arrow-right"></i> Keluar</button>
    </form>
  </aside>

  <main class="kasir-main">
    @if(session('success'))<div class="k-alert is-success"><div>{{ session('success') }}</div></div>@endif
    @if(session('error'))<div class="k-alert is-error"><div>{{ session('error') }}</div></div>@endif
    @yield('content')
  </main>
</div>
</body>
</html>
