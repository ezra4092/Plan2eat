@extends('layouts.main', ['activeMenu' => 'beranda'])

@section('title', 'Pembayaran Pesanan - Plan2Eat')
@section('page_badge', 'Pembayaran')

@section('content')
<div class="pay-page-wrap">

  <!-- Step Wizard Indicator -->
  <div class="pay-steps-bar">
    <div class="pay-step-item is-done">
      <div class="pay-step-circle"><i class="fa-solid fa-check"></i></div>
      <span>Keranjang</span>
    </div>
    <div class="pay-step-sep is-done"></div>
    <div class="pay-step-item is-active">
      <div class="pay-step-circle">2</div>
      <span>Pembayaran</span>
    </div>
    <div class="pay-step-sep"></div>
    <div class="pay-step-item">
      <div class="pay-step-circle">3</div>
      <span>Selesai</span>
    </div>
  </div>

  <form id="payOrderForm" action="{{ route('pelanggan.pesanan-create') }}" method="POST">
    @csrf
    <input type="hidden" name="id_umkm" value="{{ $umkm->id_umkm }}">
    @php
      $isMealPlanCheckout = !empty($cart['id_plan']);
      $nowWibPay = now('Asia/Jakarta');
      $selectedDeliveryPay = old('metode_pengiriman', $cart['metode_pengiriman'] ?? 'Diantar');
      if ($selectedDeliveryPay === 'Antar Kurir') {
        $selectedDeliveryPay = 'Diantar';
      } elseif ($selectedDeliveryPay === 'Ambil di Warung') {
        $selectedDeliveryPay = 'Ambil Sendiri';
      }
      $tglMulaiHidden = $isMealPlanCheckout
        ? ($cart['tgl_mulai'] ?? $nowWibPay->copy()->addDay()->toDateString())
        : $nowWibPay->toDateString();
    @endphp
    @if($isMealPlanCheckout)
      <input type="hidden" name="id_plan" value="{{ $cart['id_plan'] }}">
    @endif
    <input type="hidden" name="tgl_mulai" value="{{ $tglMulaiHidden }}">
    @if($isMealPlanCheckout && !empty($cart['tgl_selesai']))
      <input type="hidden" name="tgl_selesai" value="{{ $cart['tgl_selesai'] }}">
    @endif
    <input type="hidden" name="status_pesanan" value="persiapan">

    <!-- 1. Ringkasan Pesanan Card -->
    <div class="pay-card">
      <div class="pay-card-title">
        <span><i class="fa-solid fa-clipboard-list" style="color: #10B981;"></i> Ringkasan Pesanan</span>
        <span style="font-size: 12px; font-weight: normal; color: #6B7280;">Dapur: <strong>{{ $umkm->nama_vendor }}</strong></span>
      </div>

      <div>
        @foreach($cart['items'] as $index => $item)
          @php $subtotal = $item['harga_satuan'] * $item['kuantitas']; @endphp

          <!-- Hidden inputs pesanan -->
          <input type="hidden" name="items[{{ $index }}][id_menu]" value="{{ $item['id_menu'] }}">
          <input type="hidden" name="items[{{ $index }}][kuantitas]" value="{{ $item['kuantitas'] }}">
          <input type="hidden" name="items[{{ $index }}][waktu]" value="{{ $item['waktu'] }}">
          @if(!empty($item['id_flash_sale']))
            <input type="hidden" name="items[{{ $index }}][id_flash_sale]" value="{{ $item['id_flash_sale'] }}">
          @endif

          <div class="pay-item-row">
            <div>
              <div class="pay-item-name">{{ $item['nama_makanan'] }}</div>
              <div class="pay-item-meta">
                {{ $item['kuantitas'] }}x @ Rp {{ number_format($item['harga_satuan'], 0, ',', '.') }}
                &bull; <i class="fa-regular fa-clock" style="color: #10B981;"></i> Jam makan: <strong>{{ $item['waktu'] }} WIB</strong>
              </div>
            </div>
            <div class="pay-item-price">
              Rp {{ number_format($subtotal, 0, ',', '.') }}
            </div>
          </div>
        @endforeach

        @php
          $subtotalDisplay = $subtotalMenu ?? collect($cart['items'])->sum(fn ($i) => $i['harga_satuan'] * $i['kuantitas']);
          $biayaAdminDisplay = $biayaAdmin ?? round($subtotalDisplay * 0.05);
        @endphp

        <div style="border-top: 1px dashed #E5E7EB; padding-top: 12px; margin-top: 4px; display: flex; flex-direction: column; gap: 6px;">
          <div style="display: flex; justify-content: space-between; align-items: center; font-size: 13px; color: #4B5563;">
            <span>Subtotal Menu</span>
            <strong>Rp {{ number_format($subtotalDisplay, 0, ',', '.') }}</strong>
          </div>
          <div style="display: flex; justify-content: space-between; align-items: center; font-size: 13px; color: #4B5563;">
            <span>Biaya Admin Plan2Eat (5%)</span>
            <strong>Rp {{ number_format($biayaAdminDisplay, 0, ',', '.') }}</strong>
          </div>
        </div>

        <div class="pay-total-row">
          <span style="font-size: 14px; font-weight: 700; color: #374151;">Total Pembayaran</span>
          <span class="pay-total-amount">Rp {{ number_format($totalHarga, 0, ',', '.') }}</span>
        </div>
      </div>
    </div>

    <!-- 2. Detail Pengiriman Card -->
    <div class="pay-card">
      <div class="pay-card-title">
        <span><i class="fa-solid fa-truck-fast" style="color: #10B981;"></i> Pengiriman &amp; Jadwal</span>
      </div>

      <div class="pay-form-group">
        <label for="metode_pengiriman" class="pay-form-label">Metode Pengiriman</label>
        <select name="metode_pengiriman" id="metode_pengiriman" class="pay-form-select" required>
          <option value="Diantar" {{ $selectedDeliveryPay === 'Diantar' ? 'selected' : '' }}>Diantar ke Alamat Saya</option>
          <option value="Ambil Sendiri" {{ $selectedDeliveryPay === 'Ambil Sendiri' ? 'selected' : '' }}>Ambil Sendiri di Warung / Dapur (Self Pick-up)</option>
        </select>
      </div>

      <div class="pay-form-group" style="margin-bottom: 14px;">
        <label for="jadwal_pengiriman" class="pay-form-label">
          {{ $isMealPlanCheckout ? 'Jadwal Pengantaran Pertama (Meal Plan Min. H+1)' : 'Jadwal Pengiriman / Pengambilan (Hari Ini)' }}
        </label>
        @php
          if ($isMealPlanCheckout) {
            $minDeliveryDateTime = $nowWibPay->copy()->addDay()->format('Y-m-d') . 'T00:00';
            $defaultDeliveryDateTime = ($cart['tgl_mulai'] ?? $nowWibPay->copy()->addDay()->toDateString()) . 'T' . ($cart['items'][0]['waktu'] ?? '12:00');
          } else {
            $minDeliveryDateTime = $nowWibPay->format('Y-m-d') . 'T00:00';
            $opsiDadakan = $cart['opsi_waktu_dadakan'] ?? 'sekarang';
            $defaultDeliveryDateTime = match ($opsiDadakan) {
              '2_jam' => $nowWibPay->copy()->addHours(2)->format('Y-m-d\TH:i'),
              '3_jam' => $nowWibPay->copy()->addHours(3)->format('Y-m-d\TH:i'),
              'custom' => $nowWibPay->toDateString() . 'T' . ($cart['jam_dadakan'] ?? ($cart['items'][0]['waktu'] ?? $nowWibPay->format('H:i'))),
              default => $nowWibPay->format('Y-m-d\TH:i'),
            };
          }
        @endphp
        <input type="datetime-local"
          name="jadwal_pengiriman"
          id="jadwal_pengiriman"
          class="pay-form-input"
          min="{{ $minDeliveryDateTime }}"
          value="{{ $defaultDeliveryDateTime }}"
          required>
      </div>

      <div class="pay-form-group" style="margin-bottom: 0;">
        <label for="catatan_pesanan" class="pay-form-label">Catatan untuk Dapur (Opsional)</label>
        <textarea name="catatan" id="catatan_pesanan" rows="2" class="pay-form-input" style="resize: vertical;" placeholder="Contoh: Jangan terlalu pedas, pisah sambal, atau patokan alamat...">{{ old('catatan') }}</textarea>
      </div>
    </div>

    <!-- 3. Metode Pembayaran Card -->
    <div class="pay-card">
      <div class="pay-card-title">
        <span><i class="fa-solid fa-wallet" style="color: #10B981;"></i> Pilih Metode Pembayaran</span>
      </div>

      <!-- Radio cards -->
      <div class="pay-method-grid">
        <label class="pay-method-card is-selected" id="optQRIS" onclick="selectMethod('QRIS')">
          <input type="radio" name="metode_pembayaran" value="QRIS" checked>
          <i class="fa-solid fa-qrcode" style="font-size: 20px; color: #16442B;"></i>
          <div>
            <div class="pay-method-label">QRIS</div>
            <small style="font-size: 11px; color: #6B7280;">E-Wallet &amp; m-Banking</small>
          </div>
        </label>

        <label class="pay-method-card" id="optBank" onclick="selectMethod('Transfer Bank')">
          <input type="radio" name="metode_pembayaran" value="Transfer Bank">
          <i class="fa-solid fa-building-columns" style="font-size: 20px; color: #16442B;"></i>
          <div>
            <div class="pay-method-label">Transfer Bank</div>
            <small style="font-size: 11px; color: #6B7280;">BCA, Mandiri, BRI</small>
          </div>
        </label>

        <label class="pay-method-card" id="optTunai" onclick="selectMethod('Tunai')">
          <input type="radio" name="metode_pembayaran" value="Tunai">
          <i class="fa-solid fa-money-bill-wave" style="font-size: 20px; color: #16442B;"></i>
          <div>
            <div class="pay-method-label">Tunai / COD</div>
            <small style="font-size: 11px; color: #6B7280;">Bayar saat tiba</small>
          </div>
        </label>
      </div>

      <!-- Container Tampilan QRIS (Fake QR Code) -->
      <div id="boxQRIS" class="pay-detail-box is-visible">
        <div class="pay-qris-container">
          <div class="pay-qris-header">
            <span class="pay-qris-logo-text">QRIS</span>
            <span style="font-size: 11px; font-weight: 800; color: #1F2937;">GPN NASIONAL</span>
          </div>

          <div class="pay-qris-merchant-info">
            <h4>PLAN2EAT - {{ $umkm->nama_vendor }}</h4>
            <span>NMID: ID1020261118001 &bull; Katering Sehat</span>
          </div>

          <!-- Fake QR SVG -->
          <div class="pay-qr-code-box">
            <svg class="pay-qr-svg" viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg">
              <rect width="200" height="200" fill="white"/>
              <!-- Marker Top Left -->
              <rect x="15" y="15" width="45" height="45" rx="6" fill="#16442B"/>
              <rect x="23" y="23" width="29" height="29" rx="3" fill="white"/>
              <rect x="29" y="29" width="17" height="17" rx="2" fill="#16442B"/>

              <!-- Marker Top Right -->
              <rect x="140" y="15" width="45" height="45" rx="6" fill="#16442B"/>
              <rect x="148" y="23" width="29" height="29" rx="3" fill="white"/>
              <rect x="154" y="29" width="17" height="17" rx="2" fill="#16442B"/>

              <!-- Marker Bottom Left -->
              <rect x="15" y="140" width="45" height="45" rx="6" fill="#16442B"/>
              <rect x="23" y="148" width="29" height="29" rx="3" fill="white"/>
              <rect x="29" y="154" width="17" height="17" rx="2" fill="#16442B"/>

              <!-- Fake Matrix Modules -->
              <rect x="70" y="20" width="10" height="10" fill="#16442B"/>
              <rect x="90" y="20" width="20" height="10" fill="#16442B"/>
              <rect x="120" y="20" width="10" height="10" fill="#16442B"/>
              <rect x="70" y="40" width="30" height="10" fill="#16442B"/>
              <rect x="110" y="40" width="20" height="10" fill="#16442B"/>

              <rect x="20" y="70" width="20" height="10" fill="#16442B"/>
              <rect x="50" y="70" width="10" height="10" fill="#16442B"/>
              <rect x="70" y="70" width="60" height="10" fill="#16442B"/>
              <rect x="140" y="70" width="40" height="10" fill="#16442B"/>

              <rect x="20" y="90" width="10" height="20" fill="#16442B"/>
              <rect x="40" y="90" width="20" height="10" fill="#16442B"/>
              <rect x="140" y="90" width="20" height="20" fill="#16442B"/>
              <rect x="170" y="90" width="10" height="10" fill="#16442B"/>

              <!-- Center Logo Box -->
              <rect x="80" y="80" width="40" height="40" rx="8" fill="#10B981"/>
              <circle cx="100" cy="100" r="12" fill="white"/>
              <path d="M96 100L99 103L105 97" stroke="#16442B" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>

              <!-- Bottom Matrix -->
              <rect x="70" y="140" width="20" height="20" fill="#16442B"/>
              <rect x="100" y="140" width="40" height="10" fill="#16442B"/>
              <rect x="150" y="140" width="30" height="20" fill="#16442B"/>
              <rect x="70" y="170" width="40" height="10" fill="#16442B"/>
              <rect x="120" y="160" width="20" height="20" fill="#16442B"/>
            </svg>
          </div>

          <div style="font-size: 14px; font-weight: 800; color: #16442B; margin-bottom: 6px;">
            Total: Rp {{ number_format($totalHarga, 0, ',', '.') }}
          </div>
          <p class="pay-qris-footer-text">
            Buka aplikasi m-Banking atau E-Wallet apa saja (GoPay, OVO, Dana, ShopeePay, BCA, dll.), lalu arahkan kamera ke kode QR di atas.
          </p>
        </div>
      </div>

      <!-- Container Tampilan Transfer Bank -->
      <div id="boxBank" class="pay-detail-box">
        <div class="pay-bank-box">
          <h4 style="font-size: 14px; font-weight: 800; color: #1F2937; margin: 0 0 12px;">
            Daftar Nomor Rekening Tujuan:
          </h4>

          <div class="pay-bank-row">
            <div>
              <div class="pay-bank-name"><i class="fa-solid fa-building-columns"></i> Bank Central Asia (BCA)</div>
              <div class="pay-bank-norek" id="rekBCA">8801 2345 6789 001</div>
              <small style="color: #6B7280;">a.n. PT PLAN2EAT MITRA SEHAT</small>
            </div>
            <button type="button" class="pay-btn-copy" onclick="copyRek('880123456789001', this)">
              <i class="fa-regular fa-copy"></i> Salin
            </button>
          </div>

          <div class="pay-bank-row">
            <div>
              <div class="pay-bank-name"><i class="fa-solid fa-building-columns"></i> Bank Mandiri</div>
              <div class="pay-bank-norek" id="rekMandiri">1330 0987 6543 210</div>
              <small style="color: #6B7280;">a.n. PT PLAN2EAT MITRA SEHAT</small>
            </div>
            <button type="button" class="pay-btn-copy" onclick="copyRek('133009876543210', this)">
              <i class="fa-regular fa-copy"></i> Salin
            </button>
          </div>

          <div style="background: #ECFDF5; border: 1px solid #A7F3D0; padding: 10px 14px; border-radius: 10px; font-size: 12px; color: #065F46;">
            <i class="fa-solid fa-circle-check"></i> Transfer tepat sebesar <strong>Rp {{ number_format($totalHarga, 0, ',', '.') }}</strong> agar pesanan terverifikasi otomatis.
          </div>
        </div>
      </div>

      <!-- Container Tampilan Tunai -->
      <div id="boxTunai" class="pay-detail-box">
        <div class="pay-cash-box">
          <i class="fa-solid fa-hand-holding-dollar" style="font-size: 24px;"></i>
          <div>
            <strong>Pembayaran Tunai di Tempat:</strong><br>
            Siapkan uang pas sebesar <strong>Rp {{ number_format($totalHarga, 0, ',', '.') }}</strong> untuk diserahkan ke kurir saat makanan tiba.
          </div>
        </div>
      </div>
    </div>

    <!-- Actions Bar -->
    <div class="pay-actions-bar">
      <a href="{{ route('pelanggan.keranjang') }}" class="pay-btn-back">
        <i class="fa-solid fa-arrow-left"></i> Kembali ke Keranjang
      </a>

      <!-- Tombol Trigger Pembayaran dengan Simulasi Jeda 5 Detik -->
      <button type="button" id="btnTriggerPay" class="pay-btn-submit" onclick="startSimulatedPayment()">
        <span>Konfirmasi &amp; Bayar Sekarang</span>
        <i class="fa-solid fa-shield-check"></i>
      </button>
    </div>
  </form>

</div>

<!-- MODAL SIMULASI PEMBAYARAN OTOMATIS (Jeda 5 Detik) -->
<div class="pay-modal-backdrop" id="simModal">
  <div class="pay-modal-card">
    <div class="pay-spinner-circle" id="paySpinner"></div>
    <div class="pay-success-icon" id="paySuccessIcon">
      <i class="fa-solid fa-check"></i>
    </div>

    <h3 class="pay-modal-title" id="simTitle">Memverifikasi Pembayaran...</h3>
    <p class="pay-modal-sub" id="simSub">
      Mohon tunggu sebentar, sistem sedang mendeteksi konfirmasi pembayaran Anda...
    </p>

    <!-- Progress Bar 5 Detik -->
    <div class="pay-progress-track">
      <div class="pay-progress-bar" id="simProgressBar"></div>
    </div>

    <div class="pay-countdown-pill" id="simCountdownPill">
      Verifikasi otomatis dalam <span id="secCount">5</span> detik...
    </div>

    <div>
      <button type="button" class="pay-btn-skip" onclick="finishPaymentNow()">
        <i class="fa-solid fa-forward-step"></i> Saya Sudah Bayar (Lewati)
      </button>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
  function selectMethod(method) {
    document.querySelectorAll('.pay-method-card').forEach(c => c.classList.remove('is-selected'));
    document.querySelectorAll('.pay-detail-box').forEach(b => b.classList.remove('is-visible'));

    if (method === 'QRIS') {
      document.getElementById('optQRIS').classList.add('is-selected');
      document.getElementById('boxQRIS').classList.add('is-visible');
    } else if (method === 'Transfer Bank') {
      document.getElementById('optBank').classList.add('is-selected');
      document.getElementById('boxBank').classList.add('is-visible');
    } else if (method === 'Tunai') {
      document.getElementById('optTunai').classList.add('is-selected');
      document.getElementById('boxTunai').classList.add('is-visible');
    }
  }

  function copyRek(text, btn) {
    navigator.clipboard.writeText(text).then(() => {
      const orig = btn.innerHTML;
      btn.innerHTML = '<i class="fa-solid fa-check"></i> Tersalin!';
      btn.style.background = '#10B981';
      btn.style.color = '#FFFFFF';
      setTimeout(() => {
        btn.innerHTML = orig;
        btn.style.background = '';
        btn.style.color = '';
      }, 2000);
    });
  }

  // ==========================================
  // SIMULASI PEMBAYARAN DENGAN JEDA 5 DETIK
  // ==========================================
  let simInterval = null;
  let remainingSeconds = 5;

  function startSimulatedPayment() {
    const modal = document.getElementById('simModal');
    modal.classList.add('is-open');

    remainingSeconds = 5;
    document.getElementById('secCount').textContent = remainingSeconds;
    const pBar = document.getElementById('simProgressBar');
    pBar.style.width = '0%';

    let progress = 0;
    const totalDuration = 5000; // 5000 ms = 5 detik
    const intervalTime = 100;
    const step = 100 / (totalDuration / intervalTime);

    simInterval = setInterval(() => {
      progress += step;
      if (progress > 100) progress = 100;
      pBar.style.width = progress + '%';

      const secLeft = Math.ceil((100 - progress) / 20);
      document.getElementById('secCount').textContent = Math.max(1, secLeft);

      if (progress >= 100) {
        clearInterval(simInterval);
        finishPaymentNow();
      }
    }, intervalTime);
  }

  function finishPaymentNow() {
    if (simInterval) clearInterval(simInterval);

    // Ubah tampilan modal menjadi sukses
    document.getElementById('paySpinner').style.display = 'none';
    const sIcon = document.getElementById('paySuccessIcon');
    sIcon.style.display = 'flex';

    document.getElementById('simTitle').textContent = 'Pembayaran Lunas!';
    document.getElementById('simTitle').style.color = '#10B981';
    document.getElementById('simSub').textContent = 'Pembayaran berhasil diverifikasi. Membuat pesanan katering Anda...';
    document.getElementById('simCountdownPill').style.display = 'none';
    document.getElementById('simProgressBar').style.width = '100%';

    // Submit form setelah sedikit delay agar animasi checkmark terlihat
    setTimeout(() => {
      document.getElementById('payOrderForm').submit();
    }, 700);
  }
</script>
@endpush