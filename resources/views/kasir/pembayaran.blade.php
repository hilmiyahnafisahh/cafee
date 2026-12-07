@extends('kasir.layout')
@section('title', 'Pembayaran')

@section('content')
<div class="k-pageheader">
  <div>
    <h1>Konfirmasi Pembayaran</h1>
    <p>Lihat status pembayaran pesanan dan konfirmasi transaksi tunai.</p>
  </div>
</div>

<div class="k-filter-bar">
  @foreach(['belum_bayar' => 'Belum Bayar', 'lunas' => 'Lunas', 'semua' => 'Semua'] as $key => $label)
    <a href="{{ route('kasir.pembayaran', ['status' => $key]) }}" class="k-filter-pill {{ $statusParam === $key ? 'active' : '' }}">{{ $label }}</a>
  @endforeach
</div>

<section class="k-panel">
  <div class="k-panel-head">
    <h2>Daftar Pembayaran</h2>
    <span class="k-badge">{{ $pembayaran->count() }} data</span>
  </div>

  @if($pembayaran->isEmpty())
    <div class="k-empty">Tidak ada data pembayaran.</div>
  @else
    <div class="k-table-wrap">
      <table class="k-table">
        <thead>
          <tr><th>No Pembayaran</th><th>No Pesanan</th><th>Pelanggan</th><th>Status</th><th>Tanggal</th><th>Metode</th><th>Aksi</th><th style="text-align:right;">Total</th></tr>
        </thead>
        <tbody>
          @foreach($pembayaran as $item)
            <tr>
              <td>{{ $item->id_pembayaran }}</td>
              <td>{{ $item->pemesanan->id_pesanan ?? '-' }}</td>
              <td>{{ $item->pemesanan->Pelanggan->nama_pelanggan ?? '-' }}</td>
              <td><span class="k-badge {{ $item->status_pembayaran === 'lunas' ? 'is-success' : 'is-info' }}">{{ ucfirst($item->status_pembayaran) }}</span></td>
              <td>{{ $item->tanggal_pembayaran?->translatedFormat('d M Y H:i') ?? '-' }}</td>
              <td>{{ ucfirst($item->metode_pembayaran ?? '-') }}</td>
              <td>
                @if($item->status_pembayaran === 'pending' && strtolower($item->metode_pembayaran ?? '') === 'tunai')
                  <form action="{{ route('kasir.pembayaran.bayar', $item->id) }}" method="POST" style="margin:0;">
                    @csrf
                    <button type="submit" class="k-btn-action">Terima Tunai</button>
                  </form>
                @else
                  <span class="k-dash">—</span>
                @endif
              </td>
              <td class="k-num" style="text-align:right;">Rp {{ number_format($item->total_pembayaran, 0, ',', '.') }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>
@endsection
