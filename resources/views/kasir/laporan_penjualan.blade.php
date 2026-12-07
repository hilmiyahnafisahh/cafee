@extends('kasir.layout')
@section('title', 'Laporan Penjualan')

@section('content')
<div class="k-pageheader">
  <div>
    <h1>Laporan Penjualan</h1>
    <p>Saring berdasarkan tanggal dan status, lalu unduh PDF.</p>
  </div>
</div>

<form method="GET" action="{{ route('kasir.laporan_penjualan') }}" class="k-filter-bar">
  <input type="date" name="dari" value="{{ request('dari') }}">
  <input type="date" name="sampai" value="{{ request('sampai') }}">
  <select name="status">
    @foreach(['semua' => 'Semua status', 'lunas' => 'Lunas', 'pending' => 'Pending', 'batal' => 'Batal'] as $key => $label)
      <option value="{{ $key }}" @selected(request('status', 'semua') === $key)>{{ $label }}</option>
    @endforeach
  </select>
  <button type="submit" class="k-btn-action">Terapkan</button>
  <a href="{{ route('kasir.laporan_penjualan.pdf', request()->query()) }}" class="k-btn-action">Unduh PDF</a>
</form>

<section class="k-panel">
  <div class="k-panel-head">
    <h2>Transaksi</h2>
    <span class="k-badge">Lunas: Rp {{ number_format($pembayaran->where('status_pembayaran', 'lunas')->sum('total_pembayaran'), 0, ',', '.') }}</span>
  </div>

  @if($pembayaran->isEmpty())
    <div class="k-empty">Belum ada transaksi.</div>
  @else
    <div class="k-table-wrap">
      <table class="k-table">
        <thead><tr><th>No Pembayaran</th><th>No Pesanan</th><th>Pelanggan</th><th>Tanggal</th><th>Metode</th><th>Status</th><th style="text-align:right;">Total</th></tr></thead>
        <tbody>
          @foreach($pembayaran as $item)
            <tr>
              <td>{{ $item->id_pembayaran }}</td>
              <td>{{ $item->pemesanan->id_pesanan ?? '-' }}</td>
              <td>{{ $item->pemesanan->Pelanggan->nama_pelanggan ?? '-' }}</td>
              <td>{{ $item->tanggal_pembayaran?->translatedFormat('d M Y H:i') ?? '-' }}</td>
              <td>{{ ucfirst($item->metode_pembayaran ?? '-') }}</td>
              <td>{{ ucfirst($item->status_pembayaran) }}</td>
              <td class="k-num" style="text-align:right;">Rp {{ number_format($item->total_pembayaran, 0, ',', '.') }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>
@endsection
