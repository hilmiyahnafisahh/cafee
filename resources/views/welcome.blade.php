<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kopi Senja</title>
  <link rel="icon" type="image/png" href="{{ asset('images/logo-cafe.png') }}">
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px;
           font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; color: #2b1d12;
           background: linear-gradient(160deg, #f7efe3, #e7d5bd); }
    main { width: 100%; max-width: 420px; text-align: center; background: #fff; border-radius: 20px; padding: 36px 28px;
           box-shadow: 0 20px 50px rgba(75, 51, 34, .15); }
    img { width: 110px; height: 110px; }
    h1 { margin: 14px 0 6px; font-size: 1.8rem; color: #6f4e37; }
    p { margin: 0 0 26px; color: #7a6a5c; }
    a { display: block; padding: 14px; margin-top: 10px; border-radius: 12px; text-decoration: none; font-weight: 700;
        border: 2px solid #6f4e37; color: #6f4e37; }
    a.utama { background: #6f4e37; color: #fff; }
  </style>
</head>
<body>
  <main>
    <img src="{{ asset('images/logo-cafe.png') }}" alt="Logo Kopi Senja">
    <h1>Kopi Senja</h1>
    <p>Kopi hangat, camilan enak, pesan tanpa antre.</p>
    <a class="utama" href="{{ route('pelanggan.login') }}">Pesan Sekarang</a>
    <a href="{{ route('kasir.login') }}">Masuk Kasir</a>
    <a href="{{ url('/admin') }}">Masuk Admin</a>
  </main>
</body>
</html>
