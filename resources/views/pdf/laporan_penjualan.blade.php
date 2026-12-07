<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
    h2 { margin: 0; color: #6f4e37; }
    table { width: 100%; border-collapse: collapse; margin-top: 12px; }
    th, td { border: 1px solid #ccc; padding: 5px 7px; text-align: left; }
    th { background: #6f4e37; color: #fff; }
    .num { text-align: right; }
  </style>
</head>
<body>
  <h2>Kopi Senja — Laporan Penjualan</h2>
  <div>Periode: {{ $dari ?: 'awal' }} s/d {{ $sampai ?: 'sekarang' }} · Status: {{ $statusFilter }}</div>
  <table>
    <thead><tr><th>No Pembayaran</th><th>No Pesanan</th><th>Pelanggan</th><th>Tanggal</th><th>Metode</th><th>Status</th><th class="num">Total</th></tr></thead>
    <tbody>
      @forelse($pembayaran as $item)
        <tr>
          <td>{{ $item->id_pembayaran }}</td>
          <td>{{ $item->pemesanan->id_pesanan ?? '-' }}</td>
          <td>{{ $item->pemesanan->Pelanggan->nama_pelanggan ?? '-' }}</td>
          <td>{{ $item->tanggal_pembayaran?->format('d/m/Y H:i') ?? '-' }}</td>
          <td>{{ ucfirst($item->metode_pembayaran ?? '-') }}</td>
          <td>{{ ucfirst($item->status_pembayaran) }}</td>
          <td class="num">Rp {{ number_format($item->total_pembayaran, 0, ',', '.') }}</td>
        </tr>
      @empty
        <tr><td colspan="7">Tidak ada data.</td></tr>
      @endforelse
      <tr><th colspan="6">Total lunas</th><th class="num">Rp {{ number_format($pembayaran->where('status_pembayaran', 'lunas')->sum('total_pembayaran'), 0, ',', '.') }}</th></tr>
    </tbody>
  </table>
</body>
</html>
