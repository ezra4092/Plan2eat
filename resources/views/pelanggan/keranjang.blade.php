@extends('layouts.main', ['activeMenu' => 'beranda'])

@section('title', 'Keranjang Pesanan - Plan2Eat')
@section('page_badge', 'Keranjang')

@section('content')
<div class="cart-page-wrap">

  <!-- Step Wizard Indicator -->
  <div class="cart-steps-bar">
    <div class="cart-step-item is-active">
      <div class="cart-step-circle">1</div>
      <span>Atur Keranjang</span>
    </div>
    <div class="cart-step-sep"></div>
    <div class="cart-step-item">
      <div class="cart-step-circle">2</div>
      <span>Pembayaran</span>
    </div>
    <div class="cart-step-sep"></div>
    <div class="cart-step-item">
      <div class="cart-step-circle">3</div>
      <span>Selesai</span>
    </div>
  </div>

  @if(session('success'))
    <div class="cart-alert cart-alert-success">
      <i class="fa-solid fa-circle-check"></i>
      <span>{{ session('success') }}</span>
    </div>
  @endif

  @if(session('error'))
    <div class="cart-alert cart-alert-danger">
      <i class="fa-solid fa-circle-exclamation"></i>
      <span>{{ session('error') }}</span>
    </div>
  @endif

  @if(session('deleted'))
    <div class="cart-alert cart-alert-danger">
      <i class="fa-solid fa-trash-can"></i>
      <span>{{ session('deleted') }}</span>
    </div>
  @endif

  @if($errors->any())
    <div class="cart-alert cart-alert-danger">
      <i class="fa-solid fa-circle-exclamation"></i>
      <span>{{ $errors->first() }}</span>
    </div>
  @endif

  @if(empty($cart['items']))
    <div class="cart-empty-box">
      <div class="cart-empty-icon">
        <i class="fa-solid fa-basket-shopping"></i>
      </div>
      <h3>Keranjang Anda Masih Kosong</h3>
      <p>Silakan pilih paket menu katering atau menu satuan sehat dari beranda.</p>
      <a href="{{ route('pelanggan.beranda') }}" class="cart-btn-checkout">
        <i class="fa-solid fa-arrow-left"></i>
        <span>Pilih Menu di Beranda</span>
      </a>
    </div>
  @else
    <form action="{{ route('pelanggan.keranjang-update') }}" method="POST">
      @csrf

      <!-- Info Mitra / Toko Catering -->
      <div class="cart-card">
        <div class="cart-umkm-box">
          <div class="cart-umkm-info">
            <span style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #10B981; letter-spacing: 0.5px;">Dapur Mitra Terpilih</span>
            <h2>{{ $umkm->nama_vendor ?? 'Mitra Plan2Eat' }}</h2>
            <p><i class="fa-solid fa-location-dot" style="color: #10B981;"></i> {{ $umkm->alamat_lengkap ?? 'Bogor' }}</p>
          </div>
          <span class="cart-umkm-badge">
            <i class="fa-solid fa-bag-shopping"></i> {{ count($cart['items']) }} Menu dalam Pesanan
          </span>
        </div>
      </div>

      <!-- Daftar Item Pesanan -->
      <div class="cart-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
          <h3 style="font-size: 15px; font-weight: 800; color: #1F2937; margin: 0; font-family: 'Plus Jakarta Sans', sans-serif;">
            Atur Jam Makan &amp; Porsi Menu
          </h3>
          <span style="font-size: 12px; color: #6B7280;">Sesuaikan waktu pengantaran untuk setiap menu</span>
        </div>

        @php
          $isMealPlanCart = !empty($cart['id_plan']);
          $nowWib = now('Asia/Jakarta');
          $selectedDelivery = old('metode_pengiriman', $cart['metode_pengiriman'] ?? 'Diantar');
          if ($selectedDelivery === 'Antar Kurir') {
            $selectedDelivery = 'Diantar';
          } elseif ($selectedDelivery === 'Ambil di Warung') {
            $selectedDelivery = 'Ambil Sendiri';
          }
          $opsiWaktuDadakan = old('opsi_waktu_dadakan', $cart['opsi_waktu_dadakan'] ?? 'sekarang');
          $jamNowWib = $nowWib->format('H:i');
          $jamPlus2 = $nowWib->copy()->addHours(2)->format('H:i');
          $jamPlus3 = $nowWib->copy()->addHours(3)->format('H:i');
          $defaultJamDadakan = old('jam_dadakan', $cart['jam_dadakan'] ?? $jamNowWib);
          $hasFlashSale = collect($cart['items'])->contains(fn ($i) => !empty($i['id_flash_sale']));
        @endphp

        @foreach($cart['items'] as $index => $item)
          <div class="cart-item-card">
            <div class="cart-item-top">
              <div class="cart-item-title-group">
                <!-- Badges -->
                @if($isMealPlanCart)
                  <span class="cart-badge-paket">
                    <i class="fa-solid fa-calendar-check"></i> Item {{ $index + 1 }}: Meal Plan
                  </span>
                @elseif($item['is_paket'])
                  <span class="cart-badge-paket">
                    <i class="fa-solid fa-boxes-stacked"></i> Menu {{ $index + 1 }}: {{ $item['jenis_nama'] ?? 'Paket Catering' }}
                  </span>
                @else
                  <span class="cart-badge-satuan">
                    <i class="fa-solid fa-bowl-food"></i> Menu Satuan (A La Carte)
                  </span>
                @endif

                @if(!empty($item['id_flash_sale']))
                  <span class="cart-badge-fs">
                    <i class="fa-solid fa-bolt"></i> Flash Sale
                  </span>
                @endif

                <h4 class="cart-item-name">{{ $item['nama_makanan'] }}</h4>
                <div class="cart-item-price">
                  Rp {{ number_format($item['harga_satuan'], 0, ',', '.') }}
                  <small style="font-size: 11px; color: #6B7280; font-weight: normal;">{{ $item['is_paket'] ? '/paket' : '/porsi' }}</small>
                </div>
              </div>

              <button type="button" class="cart-btn-del"
                data-confirm="Hapus menu ini dari keranjang?"
                data-confirm-title="Hapus Item Keranjang"
                data-confirm-ok="Ya, Hapus"
                data-confirm-danger="true"
                data-confirm-form="delete-item-{{ $index }}">
                <i class="fa-solid fa-trash-can"></i> Hapus
              </button>
            </div>

            <!-- Petunjuk Sesuai Kondisi -->
            @if($item['is_paket'])
              <div class="cart-condition-notice">
                <i class="fa-solid fa-circle-info"></i>
                <strong>Menu Paket:</strong> Kuantitas otomatis dihitung 1 paket. Sesuaikan jam makan/pengantaran menu ini.
              </div>
            @else
              <div class="cart-condition-notice is-satuan">
                <i class="fa-solid fa-circle-info"></i>
                <strong>Menu Satuan:</strong> Silakan atur jumlah porsi dan jam penyajian/pengantaran.
              </div>
            @endif

            <!-- Kontrol Porsi & Jam Makan -->
            <div class="cart-item-controls">
              <!-- KONDISI 1: Menu Paketan (Kuantitas Tetap 1) -->
              @if($item['is_paket'])
                <div class="cart-field-group">
                  <label class="cart-field-label">Jumlah Paket</label>
                  <div style="background: #E5E7EB; color: #374151; padding: 8px 14px; border-radius: 10px; font-weight: 700; font-size: 13px; width: fit-content;">
                    <i class="fa-solid fa-lock" style="font-size: 11px;"></i> 1 Paket Catering (Otomatis)
                  </div>
                  <input type="hidden" name="items[{{ $index }}][kuantitas]" value="1">
                </div>
              <!-- KONDISI 2: Menu Satuan (Bisa Atur Berapa Porsi) -->
              @else
                <div class="cart-field-group">
                  <label class="cart-field-label" for="qty_{{ $index }}">Jumlah Porsi (Maks. {{ $item['stok_maks'] }})</label>
                  <div class="cart-qty-stepper">
                    <button type="button" class="cart-stepper-btn" onclick="stepQty('qty_{{ $index }}', -1)">-</button>
                    <input type="number"
                      id="qty_{{ $index }}"
                      name="items[{{ $index }}][kuantitas]"
                      class="cart-stepper-input"
                      value="{{ $item['kuantitas'] }}"
                      min="1"
                      max="{{ $item['stok_maks'] }}"
                      required>
                    <button type="button" class="cart-stepper-btn" onclick="stepQty('qty_{{ $index }}', 1)">+</button>
                  </div>
                </div>
              @endif

              <!-- Jam Makan Item -->
              <div class="cart-field-group">
                <label class="cart-field-label" for="waktu_{{ $index }}">
                  <i class="fa-regular fa-clock" style="color: #10B981;"></i> Jam Makan / Pengantaran (Menu {{ $index + 1 }})
                </label>
                <div class="cart-time-input-wrap">
                  <input type="time"
                    id="waktu_{{ $index }}"
                    name="items[{{ $index }}][waktu]"
                    class="cart-time-input js-item-time"
                    value="{{ $item['waktu'] ?? ($isMealPlanCart ? ($index === 0 ? '08:00' : '17:00') : $defaultJamDadakan) }}"
                    required>

                  <div class="cart-time-presets">
                    @if($isMealPlanCart)
                      <button type="button" class="cart-preset-btn" onclick="setTime('waktu_{{ $index }}', '08:00')">08:00 (Pagi)</button>
                      <button type="button" class="cart-preset-btn" onclick="setTime('waktu_{{ $index }}', '12:00')">12:00 (Siang)</button>
                      <button type="button" class="cart-preset-btn" onclick="setTime('waktu_{{ $index }}', '17:00')">17:00 (Sore)</button>
                      <button type="button" class="cart-preset-btn" onclick="setTime('waktu_{{ $index }}', '19:00')">19:00 (Malam)</button>
                    @else
                      <button type="button" class="cart-preset-btn" onclick="setTime('waktu_{{ $index }}', '{{ $jamNowWib }}')">Sekarang</button>
                      <button type="button" class="cart-preset-btn" onclick="setTime('waktu_{{ $index }}', '{{ $jamPlus2 }}')">+2 Jam ({{ $jamPlus2 }})</button>
                      <button type="button" class="cart-preset-btn" onclick="setTime('waktu_{{ $index }}', '{{ $jamPlus3 }}')">+3 Jam ({{ $jamPlus3 }})</button>
                    @endif
                  </div>
                </div>
              </div>
            </div>
          </div>
        @endforeach

        <!-- Pengaturan Opsi Pengiriman & Jadwal Sesuai Mode Pemesanan -->
        <div style="border-top: 1px solid #E5E7EB; padding-top: 16px; margin-top: 6px;">
          <div class="cart-field-group" style="margin-bottom: 16px;">
            <label for="metode_pengiriman" class="cart-field-label">
              <i class="fa-solid fa-truck-fast" style="color: #10B981;"></i> Opsi Pengiriman / Pengambilan Makanan
            </label>
            <select id="metode_pengiriman" name="metode_pengiriman" class="cart-select-input" required>
              <option value="Diantar" {{ $selectedDelivery === 'Diantar' ? 'selected' : '' }}>Diantar (Dikirim ke Alamat Anda)</option>
              <option value="Ambil Sendiri" {{ $selectedDelivery === 'Ambil Sendiri' ? 'selected' : '' }}>Ambil Sendiri di Warung / Dapur (Self Pick-up)</option>
            </select>
          </div>

          @if($isMealPlanCart)
            @php
              $minStartDate = $nowWib->copy()->addDay()->toDateString();
              $defaultStartDate = max($minStartDate, $cart['tgl_mulai'] ?? $minStartDate);
              $defaultEndDate = max($defaultStartDate, $cart['tgl_selesai'] ?? $defaultStartDate);
            @endphp
            <div class="cart-condition-notice">
              <i class="fa-solid fa-calendar-check"></i>
              <strong>Pesanan Meal Plan (Wajib Min. H-1):</strong> Pengantaran/pengambilan dijadwalkan minimal untuk esok hari ({{ \Carbon\Carbon::parse($minStartDate)->locale('id')->translatedFormat('d M Y') }}). Dapat dibatalkan maksimal 6 jam setelah pembayaran berhasil.
            </div>

            <div class="cart-date-row">
              <div>
                <label for="tgl_mulai" class="cart-field-label">Tanggal Mulai Meal Plan (Min. Besok)</label>
                <input type="date" id="tgl_mulai" name="tgl_mulai" class="cart-date-input"
                  value="{{ old('tgl_mulai', $defaultStartDate) }}"
                  min="{{ $minStartDate }}" required>
              </div>

              <div>
                <label for="tgl_selesai" class="cart-field-label">Tanggal Selesai Meal Plan (Opsional)</label>
                <input type="date" id="tgl_selesai" name="tgl_selesai" class="cart-date-input"
                  value="{{ old('tgl_selesai', $defaultEndDate) }}"
                  min="{{ $minStartDate }}">
              </div>
            </div>
          @else
            <div class="cart-condition-notice is-satuan">
              <i class="fa-solid fa-bolt"></i>
              <strong>{{ $hasFlashSale ? 'Pesanan Flash Sale / Langsung Hari Ini' : 'Pesanan Langsung (Hari Ini)' }}:</strong>
              Pesanan diproses hari ini (<strong>{{ $nowWib->locale('id')->translatedFormat('d M Y') }}</strong>) segera setelah pembayaran berhasil — tanpa pengaturan tanggal mulai/selesai. Silakan pilih waktu penyajian hari ini.
            </div>

            <div class="cart-field-group">
              <label class="cart-field-label">
                <i class="fa-regular fa-clock" style="color: #10B981;"></i> Waktu Pengantaran / Pengambilan (Hari Ini)
              </label>

              <div class="cart-quick-options" id="quickTimeOptions">
                <label class="cart-quick-option {{ $opsiWaktuDadakan === 'sekarang' ? 'is-active' : '' }}" onclick="selectDadakanTime('sekarang', '{{ $jamNowWib }}', this)">
                  <input type="radio" name="opsi_waktu_dadakan" value="sekarang" {{ $opsiWaktuDadakan === 'sekarang' ? 'checked' : '' }}>
                  <span class="cart-quick-title">Pesan Sekarang</span>
                  <span class="cart-quick-sub">Langsung diproses ({{ $jamNowWib }} WIB)</span>
                </label>

                <label class="cart-quick-option {{ $opsiWaktuDadakan === '2_jam' ? 'is-active' : '' }}" onclick="selectDadakanTime('2_jam', '{{ $jamPlus2 }}', this)">
                  <input type="radio" name="opsi_waktu_dadakan" value="2_jam" {{ $opsiWaktuDadakan === '2_jam' ? 'checked' : '' }}>
                  <span class="cart-quick-title">+2 Jam Lagi</span>
                  <span class="cart-quick-sub">± {{ $jamPlus2 }} WIB</span>
                </label>

                <label class="cart-quick-option {{ $opsiWaktuDadakan === '3_jam' ? 'is-active' : '' }}" onclick="selectDadakanTime('3_jam', '{{ $jamPlus3 }}', this)">
                  <input type="radio" name="opsi_waktu_dadakan" value="3_jam" {{ $opsiWaktuDadakan === '3_jam' ? 'checked' : '' }}>
                  <span class="cart-quick-title">+3 Jam Lagi</span>
                  <span class="cart-quick-sub">± {{ $jamPlus3 }} WIB</span>
                </label>

                <label class="cart-quick-option {{ $opsiWaktuDadakan === 'custom' ? 'is-active' : '' }}" onclick="selectDadakanTime('custom', null, this)">
                  <input type="radio" name="opsi_waktu_dadakan" value="custom" {{ $opsiWaktuDadakan === 'custom' ? 'checked' : '' }}>
                  <span class="cart-quick-title">Pilih Jam Sendiri</span>
                  <span class="cart-quick-sub">Atur jam hari ini</span>
                </label>
              </div>

              <div class="cart-time-input-wrap">
                <label for="jam_dadakan" style="font-size: 12px; color: #4B5563; font-weight: 600;">Jam Target Hari Ini (WIB):</label>
                <input type="time" id="jam_dadakan" name="jam_dadakan" class="cart-time-input" value="{{ $defaultJamDadakan }}" required onchange="onCustomDadakanTimeChange(this.value)">
              </div>
            </div>
          @endif
        </div>
      </div>

      <!-- Tambah Menu Pendamping Lain dari Mitra yang Sama -->
      @if($menuLainUmkm->count() > 1)
        <div class="cart-card">
          <h4 style="font-size: 13.5px; font-weight: 800; color: #1F2937; margin: 0 0 4px;">
            <i class="fa-solid fa-plus-circle" style="color: #10B981;"></i> Tambah Menu Lain ke Paket Anda dari {{ $umkm->nama_vendor }}
          </h4>
          <p style="font-size: 12px; color: #6B7280; margin: 0 0 10px;">
            Ingin menambah variasi makanan di jam makan lainnya? Tambahkan menu lain dari dapur yang sama:
          </p>
          <div class="cart-companion-wrap">
            @foreach($menuLainUmkm as $mLain)
              @php
                $alreadyInCart = collect($cart['items'])->contains('id_menu', $mLain->id_menu);
              @endphp
              @if(!$alreadyInCart)
                <a href="{{ route('pelanggan.keranjang', ['menu' => $mLain->id_menu, 'companion' => 1]) }}" class="cart-companion-link">
                  <i class="fa-solid fa-plus"></i>
                  <span>{{ $mLain->nama_makanan }}</span>
                  <span style="opacity: 0.8;">(Rp {{ number_format($mLain->harga_normal, 0, ',', '.') }})</span>
                </a>
              @endif
            @endforeach
          </div>
        </div>
      @endif

      <!-- Actions Bar -->
      <div class="cart-actions-bar">
        <a href="{{ route('pelanggan.beranda') }}" class="cart-btn-back">
          <i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda
        </a>
        <button type="submit" class="cart-btn-checkout">
          <span>Lanjut ke Pembayaran</span>
          <i class="fa-solid fa-arrow-right"></i>
        </button>
      </div>
    </form>

    <!-- Hidden Form Delete Items -->
    @foreach($cart['items'] as $index => $item)
      <form id="delete-item-{{ $index }}" action="{{ route('pelanggan.keranjang-hapus', $index) }}" method="POST" hidden>
        @csrf
        @method('DELETE')
      </form>
    @endforeach
  @endif

</div>
@endsection

@push('scripts')
<script>
  function stepQty(inputId, delta) {
    const el = document.getElementById(inputId);
    if (!el) return;
    const min = parseInt(el.min || 1, 10);
    const max = parseInt(el.max || 999, 10);
    let val = parseInt(el.value || 1, 10) + delta;
    if (val < min) val = min;
    if (val > max) val = max;
    el.value = val;
  }

  function setTime(inputId, timeVal) {
    const el = document.getElementById(inputId);
    if (el) el.value = timeVal;
  }

  function selectDadakanTime(mode, timeVal, labelEl) {
    document.querySelectorAll('#quickTimeOptions .cart-quick-option').forEach(el => el.classList.remove('is-active'));
    if (labelEl) labelEl.classList.add('is-active');

    const jamInput = document.getElementById('jam_dadakan');
    if (timeVal && jamInput) {
      jamInput.value = timeVal;
      document.querySelectorAll('.js-item-time').forEach(el => {
        el.value = timeVal;
      });
    } else if (mode === 'custom' && jamInput) {
      jamInput.focus();
    }
  }

  function onCustomDadakanTimeChange(timeVal) {
    const customLabel = document.querySelector('#quickTimeOptions input[value="custom"]')?.closest('.cart-quick-option');
    if (customLabel) {
      document.querySelectorAll('#quickTimeOptions .cart-quick-option').forEach(el => el.classList.remove('is-active'));
      customLabel.classList.add('is-active');
      const radio = customLabel.querySelector('input[type="radio"]');
      if (radio) radio.checked = true;
    }
    if (timeVal) {
      document.querySelectorAll('.js-item-time').forEach(el => {
        el.value = timeVal;
      });
    }
  }
</script>
@endpush