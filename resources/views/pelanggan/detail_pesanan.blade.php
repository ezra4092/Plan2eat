@extends('layouts.main', ['activeMenu' => 'beranda'])

@section('title', 'Detail Pesanan #' . $pesanan->id_pesanan . ' - Plan2Eat')
@section('page_badge', 'Detail Pesanan')

@section('content')
<div class="detail-page-wrap">

  <!-- Step Wizard Indicator (Selesai) -->
  <div class="detail-steps-bar">
    <div class="detail-step-item">
      <div class="detail-step-circle"><i class="fa-solid fa-check"></i></div>
      <span>Keranjang</span>
    </div>
    <div class="detail-step-sep"></div>
    <div class="detail-step-item">
      <div class="detail-step-circle"><i class="fa-solid fa-check"></i></div>
      <span>Pembayaran</span>
    </div>
    <div class="detail-step-sep"></div>
    <div class="detail-step-item">
      <div class="detail-step-circle"><i class="fa-solid fa-check"></i></div>
      <span>Pesanan Selesai</span>
    </div>
  </div>

  <!-- Success Notification -->
  <div class="detail-success-banner">
    <div class="detail-success-icon">
      <i class="fa-solid fa-check"></i>
    </div>
    <div>
      <h3 style="margin: 0; font-size: 15px; font-weight: 800;">Pesanan Berhasil Dibuat &amp; Pembayaran Lunas!</h3>
      <p style="margin: 2px 0 0; font-size: 12.5px; opacity: 0.9;">
        Dapur mitra sedang mempersiapkan menu katering sehat Anda sesuai jadwal pengantaran yang telah ditentukan.
      </p>
    </div>
  </div>

  <div class="detail-card">
    <div class="detail-header-row">
      <div class="detail-title">
        <span style="font-size: 11.5px; color: #6B7280; font-weight: 700; text-transform: uppercase;">ID Pesanan #{{ $pesanan->id_pesanan }}</span>
        <h2>{{ $pesanan->umkm->nama_vendor ?? 'Mitra Plan2Eat' }}</h2>
      </div>
      <div class="detail-badge-status">
        Status: {{ $pesanan->status_pesanan }}
      </div>
    </div>

    <!-- Info Meta Pengiriman & Pembayaran -->
    <div class="detail-meta-grid">
      <div class="detail-meta-item">
        <span>Metode Pembayaran:</span>
        <strong><i class="fa-solid fa-wallet" style="color: #10B981;"></i> {{ $pesanan->metode_pembayaran }} (LUNAS)</strong>
      </div>
      <div class="detail-meta-item">
        <span>Metode Pengiriman:</span>
        <strong><i class="fa-solid fa-truck" style="color: #10B981;"></i> {{ $pesanan->metode_pengiriman }}</strong>
      </div>
      <div class="detail-meta-item">
        <span>Tanggal Mulai:</span>
        <strong><i class="fa-regular fa-calendar" style="color: #10B981;"></i> {{ \Carbon\Carbon::parse($pesanan->tgl_mulai)->format('d M Y') }}</strong>
      </div>
      <div class="detail-meta-item">
        <span>Jadwal Pengantaran Pertama:</span>
        <strong>
          <i class="fa-regular fa-clock" style="color: #10B981;"></i>
          {{ $pesanan->jadwal_pengiriman ? \Carbon\Carbon::parse($pesanan->jadwal_pengiriman)->format('d M Y, H:i') . ' WIB' : '-' }}
        </strong>
      </div>
    </div>

    <!-- Rincian Menu Dipesan -->
    <h3 style="font-size: 14px; font-weight: 800; color: #1F2937; margin: 0 0 10px;">
      Rincian Menu &amp; Jam Makan
    </h3>

    @foreach($pesanan->detailPesanan as $detail)
      <div class="detail-menu-row">
        <div>
          <div class="detail-menu-name">{{ $detail->menu->nama_makanan ?? 'Menu Katering' }}</div>
          <div class="detail-menu-sub">
            Jumlah: <strong>{{ $detail->kuantitas }}x</strong> &bull;
            Jam Makan: <strong><i class="fa-regular fa-clock" style="color: #10B981;"></i> {{ $detail->waktu ?? '-' }} WIB</strong>
          </div>
        </div>
        <div class="detail-menu-price">
          Rp {{ number_format($detail->subtotal, 0, ',', '.') }}
        </div>
      </div>
    @endforeach

    @php
      $subtotalDetail = $pesanan->detailPesanan->sum('subtotal');
      $biayaAdminDetail = (float) ($pesanan->biaya_admin ?? max(0, (float) $pesanan->total_pembayaran - $subtotalDetail));
    @endphp
    <div style="border-top: 1px dashed #E5E7EB; padding-top: 10px; margin-top: 6px; display: flex; flex-direction: column; gap: 5px; font-size: 13px; color: #4B5563;">
      <div style="display: flex; justify-content: space-between;">
        <span>Subtotal Menu</span>
        <strong>Rp {{ number_format($subtotalDetail, 0, ',', '.') }}</strong>
      </div>
      <div style="display: flex; justify-content: space-between;">
        <span>Biaya Admin (5%)</span>
        <strong>Rp {{ number_format($biayaAdminDetail, 0, ',', '.') }}</strong>
      </div>
    </div>

    <div class="detail-total-row">
      <span style="font-size: 14px; font-weight: 700; color: #374151;">Total Pembayaran</span>
      <span class="detail-total-amount">Rp {{ number_format($pesanan->total_pembayaran, 0, ',', '.') }}</span>
    </div>
  </div>

  <div style="text-align: center; margin-top: 20px;">
    <a href="{{ route('pelanggan.beranda') }}" class="detail-btn-home">
      <i class="fa-solid fa-house"></i>
      <span>Kembali ke Beranda</span>
    </a>
  </div>

</div>
@endsection
