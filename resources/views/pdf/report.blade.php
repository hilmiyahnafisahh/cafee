@php($rp = fn ($v) => 'Rp '.number_format((int) $v, 0, ',', '.'))
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #2b1a10; }
        h1 { font-size: 18px; margin: 0; } h2 { font-size: 13px; margin: 18px 0 6px; color: #6b3f1f; }
        .muted { color: #8b8178; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 5px 6px; border-bottom: 1px solid #ece4dc; text-align: left; }
        th { background: #faf6f1; font-size: 10px; text-transform: uppercase; }
        td.r, th.r { text-align: right; }
        .stats td { border: 1px solid #ece4dc; padding: 10px; width: 33%; }
        .big { font-size: 15px; font-weight: bold; }
    </style>
</head>
<body>
    <h1>{{ $cafe }} — Laporan Keuangan</h1>
    <p class="muted">Periode {{ $r['from']->translatedFormat('d M Y') }} s/d {{ $r['to']->translatedFormat('d M Y') }} · dicetak {{ now()->translatedFormat('d M Y H:i') }}</p>

    <table class="stats"><tr>
        <td>Omzet<br><span class="big">{{ $rp($r['revenue']) }}</span><br><span class="muted">{{ $r['count'] }} pesanan</span></td>
        <td>Pengeluaran<br><span class="big">{{ $rp($r['expense']) }}</span></td>
        <td>Laba kotor<br><span class="big">{{ $rp($r['profit']) }}</span></td>
    </tr></table>

    <h2>Penjualan per hari</h2>
    <table><thead><tr><th>Tanggal</th><th class="r">Pesanan</th><th class="r">Omzet</th></tr></thead><tbody>
        @forelse ($r['daily'] as $d)
            <tr><td>{{ \Illuminate\Support\Carbon::parse($d->d)->translatedFormat('D, d M Y') }}</td><td class="r">{{ $d->n }}</td><td class="r">{{ $rp($d->t) }}</td></tr>
        @empty <tr><td colspan="3" class="muted">Tidak ada penjualan.</td></tr> @endforelse
    </tbody></table>

    <h2>Menu terlaris</h2>
    <table><thead><tr><th>Menu</th><th class="r">Terjual</th><th class="r">Omzet</th></tr></thead><tbody>
        @forelse ($r['topMenus'] as $m)
            <tr><td>{{ $m->menu_name }}</td><td class="r">{{ $m->qty }}</td><td class="r">{{ $rp($m->revenue) }}</td></tr>
        @empty <tr><td colspan="3" class="muted">Tidak ada data.</td></tr> @endforelse
    </tbody></table>

    <h2>Pengeluaran per kategori</h2>
    <table><tbody>
        @forelse ($r['expenses'] as $e)
            <tr><td>{{ \App\Models\Expense::CATEGORIES[$e->category] ?? $e->category }}</td><td class="r">{{ $rp($e->t) }}</td></tr>
        @empty <tr><td class="muted">Tidak ada data.</td></tr> @endforelse
    </tbody></table>
</body>
</html>
