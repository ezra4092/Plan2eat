@extends('layouts.main')

@section('title', ($mitra->nama_vendor ?? 'Mitra Catering') . ' - Daftar Menu Katering | Plan2Eat')
@section('body_class', 'page-customer-menu')
@section('page_pill', 'Beranda')

@section('content')
@php
  $storeName = $mitra->nama_vendor ?? 'Mitra Catering';
  $isVerified = isset($mitra) ? $mitra->isTerverifikasi() : false;
  $daftarMenu = $menus ?? collect();

  $initialPorsi = (int) ($cartSummary->total_porsi ?? 0);
  $initialSubtotal = (int) ($cartSummary->subtotal ?? 0);
@endphp

<div class="cmn-page">
  {{-- Baris Kembali ke Daftar Mitra --}}
  <div class="cmn-back-row">
    <a href="{{ route('pelanggan.mitra') }}" class="cmn-back-link">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <line x1="19" y1="12" x2="5" y2="12"/>
        <polyline points="12 19 5 12 12 5"/>
      </svg>
      <span>Kembali ke Menu Mitra</span>
    </a>
  </div>

  {{-- Header Judul & Identitas Mitra --}}
  <header class="cmn-header-row">
    <div class="cmn-header-left">
      <h1 class="cmn-page-title">Daftar Menu Katering</h1>
    </div>

    <div class="cmn-header-right" style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
      <span class="cmn-mitra-name">{{ $storeName }}</span>
      @if ($isMitraTutup ?? false)
        <span style="padding: 4px 10px; border-radius: 999px; background: #FEE2E2; color: #B91C1C; font-size: 11.5px; font-weight: 700;">
          Toko Tutup
        </span>
      @endif
    </div>
  </header>

  @if ($isMitraTutup ?? false)
    <section style="background: #FEF2F2; border: 1px solid #FECACA; border-radius: 18px; padding: 28px 22px; text-align: center; margin-top: 12px;">
      <div style="display: inline-flex; width: 52px; height: 52px; border-radius: 50%; background: #FEE2E2; color: #B91C1C; align-items: center; justify-content: center; margin-bottom: 12px;">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M3 9l2-5h14l2 5"/>
          <path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/>
          <line x1="2" y1="2" x2="22" y2="22"/>
        </svg>
      </div>
      <h2 style="margin: 0 0 8px; font-size: 18px; font-weight: 800; color: #991B1B;">Toko Sedang Tutup</h2>
      <p style="margin: 0 auto 18px; max-width: 480px; font-size: 13.5px; line-height: 1.55; color: #7F1D1D;">
        {{ $tutupAlasan ?? 'Toko sedang tutup sementara dan belum menerima pesanan saat ini.' }}
      </p>
      <a href="{{ route('pelanggan.mitra') }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 10px 18px; border-radius: 12px; background: #16442B; color: #FFFFFF; font-weight: 700; font-size: 13.5px; text-decoration: none;">
        <span>Cari Mitra Catering Lain</span>
      </a>
    </section>
  @else
  @if (session('error'))
    <div id="cmnCartAlert" style="background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; padding: 12px 16px; border-radius: 12px; font-size: 13.5px; font-weight: 600; margin-bottom: 14px;">
      {{ session('error') }}
    </div>
  @else
    <div id="cmnCartAlert" style="display: none; background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; padding: 12px 16px; border-radius: 12px; font-size: 13.5px; font-weight: 600; margin-bottom: 14px;"></div>
  @endif

  {{-- Grid Kartu Menu Katering --}}
  <section class="cmn-menu-grid" aria-label="Daftar Menu Katering">
    @forelse ($daftarMenu as $item)
      @php
        $menuId = $item->id_menu;
        $menuName = $item->nama_makanan;
        $menuPrice = (int) $item->harga_normal;
        $menuKalori = (int) ($item->kandungan_kalori ?? 0);
        $menuMacro = $item->deskripsi_makanan ?: 'Porsi sehat terukur';
        $menuQty = (int) ($cartQuantities[$menuId] ?? 0);
        $maxStok = (int) ($item->stok_harian ?? 0);

        $badgeLabel = $item->jenisMenu->nama ?? 'Menu Sehat';
        $badgeLower = strtolower($badgeLabel);
        $badgeClass = match(true) {
          str_contains($badgeLower, 'defisit') => 'is-amber',
          str_contains($badgeLower, 'carb') => 'is-blue',
          str_contains($badgeLower, 'nusantara') => 'is-olive',
          default => 'is-teal',
        };

        $fotoUrl = \App\Models\Menu::resolveFotoUrl(
            $item->foto_menu ?? null,
            'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=500&q=80'
        );
      @endphp

      <article class="cmn-card" data-menu-id="{{ $menuId }}" data-price="{{ $menuPrice }}" data-max-stok="{{ $maxStok }}">
        {{-- Bagian Foto Menu (Klik menuju detail menu) + Badge Kalori & Kategori --}}
        <a href="{{ route('pelanggan.menu-detail', ['id_menu' => $menuId]) }}" class="cmn-card-media" style="display:block; text-decoration:none;">
          <img
            src="{{ $fotoUrl }}"
            alt="{{ $menuName }}"
            class="cmn-card-img"
            loading="lazy"
            onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=500&q=80';"
          >

          {{-- Pill Kalori (Kiri Atas) --}}
          <span class="cmn-kcal-badge">
            <svg width="11" height="11" viewBox="0 0 24 24" fill="#F97316" aria-hidden="true">
              <path d="M12 2C12 2 7 7.2 7 12.5C7 15.5 9.2 18 12 18C14.8 18 17 15.5 17 12.5C17 10.6 16.1 8.8 15 7.5C14.7 9.1 13.7 10 12.8 10C13.3 7.4 12 2 12 2Z"/>
            </svg>
            <span>{{ $menuKalori }} kkal</span>
          </span>

          {{-- Pill Tag Gizi (Kiri Bawah) --}}
          <span class="cmn-tag-badge {{ $badgeClass }}">
            {{ $badgeLabel }}
          </span>
        </a>

        {{-- Bagian Detail Menu & Kontrol Kuantitas --}}
        <div class="cmn-card-body">
          <div class="cmn-card-text">
            <a href="{{ route('pelanggan.menu-detail', ['id_menu' => $menuId]) }}" style="text-decoration:none; color:inherit;">
              <h2 class="cmn-card-title">{{ $menuName }}</h2>
            </a>
            <p class="cmn-card-macro">{{ $menuMacro }}</p>
          </div>

          <div class="cmn-card-footer">
            <span class="cmn-card-price">Rp{{ number_format($menuPrice, 0, ',', '.') }}</span>

            {{-- Kontrol Kuantitas (- qty + atau tombol +) --}}
            <div class="cmn-qty-control" data-qty="{{ $menuQty }}">
              @if($menuQty > 0)
                <div class="cmn-qty-pill">
                  <button type="button" class="cmn-qty-minus" aria-label="Kurangi porsi {{ $menuName }}">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round">
                      <line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                  </button>
                  <span class="cmn-qty-val">{{ $menuQty }}</span>
                  <button type="button" class="cmn-qty-plus is-in-pill" aria-label="Tambah porsi {{ $menuName }}">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round">
                      <line x1="12" y1="5" x2="12" y2="19"/>
                      <line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                  </button>
                </div>
              @else
                <button type="button" class="cmn-qty-plus" aria-label="Tambah porsi {{ $menuName }}">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round">
                    <line x1="12" y1="5" x2="12" y2="19"/>
                    <line x1="5" y1="12" x2="19" y2="12"/>
                  </svg>
                </button>
              @endif
            </div>
          </div>
        </div>
      </article>
    @empty
      <div style="grid-column: 1 / -1; text-align: center; padding: 48px 20px; background: #FFFFFF; border-radius: 16px; border: 1px dashed #CBD5E1; color: #64748B; font-size: 14px;">
        Belum ada menu aktif yang tersedia di mitra ini saat ini.
      </div>
    @endforelse
  </section>
</div>

{{-- Form Sinkronisasi Pesanan ke Keranjang --}}
<form id="cmnSyncForm" action="{{ route('pelanggan.keranjang-update', [], false) }}" method="POST" style="display:none;">
  @csrf
  <input type="hidden" name="sync_from_menu" value="1">
  <input type="hidden" name="id_umkm" value="{{ $mitra->id_umkm }}">
  <div id="cmnSyncInputs"></div>
</form>

{{-- Sticky Bottom Checkout Bar --}}
<div class="cmn-checkout-bar">
  <div class="cmn-checkout-inner">
    <div class="cmn-subtotal-group">
      <span class="cmn-subtotal-label">SUBTOTAL (<span id="cmnTotalPorsi">{{ $initialPorsi }}</span> PORSI)</span>
      <strong class="cmn-subtotal-amount" id="cmnSubtotalText">Rp{{ number_format($initialSubtotal, 0, ',', '.') }}</strong>
    </div>

    <div class="cmn-checkout-actions">
      <button type="button" id="cmnCartBtn" class="cmn-cart-btn" style="border:none; cursor:pointer;" aria-label="Lihat Keranjang">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
          <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
          <line x1="3" y1="6" x2="21" y2="6"/>
          <path d="M16 10a4 4 0 0 1-8 0"/>
        </svg>
        <span class="cmn-cart-badge" id="cmnCartBadge">{{ $initialPorsi }}</span>
      </button>

      <button type="button" id="cmnOrderBtn" class="cmn-order-btn" style="border:none; cursor:pointer;">
        <span>Pesan Katering</span>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <line x1="5" y1="12" x2="19" y2="12"/>
          <polyline points="12 5 19 12 12 19"/>
        </svg>
      </button>
    </div>
  </div>
</div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const cards = document.querySelectorAll('.cmn-card');
  const totalPorsiEl = document.getElementById('cmnTotalPorsi');
  const subtotalTextEl = document.getElementById('cmnSubtotalText');
  const cartBadgeEl = document.getElementById('cmnCartBadge');
  const cartAlertEl = document.getElementById('cmnCartAlert');
  const syncForm = document.getElementById('cmnSyncForm');
  const syncInputs = document.getElementById('cmnSyncInputs');
  const cartBtn = document.getElementById('cmnCartBtn');
  const orderBtn = document.getElementById('cmnOrderBtn');
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
  const updateCartUrl = "{{ route('pelanggan.keranjang-update', [], false) }}";

  function formatRupiah(angka) {
    return 'Rp' + angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function showCartError(msg) {
    if (!cartAlertEl) return;
    cartAlertEl.textContent = msg;
    cartAlertEl.style.display = 'block';
    cartAlertEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  function hideCartError() {
    if (cartAlertEl) {
      cartAlertEl.style.display = 'none';
    }
  }

  function recalculateCart() {
    let totalQty = 0;
    let totalPrice = 0;

    cards.forEach(card => {
      const price = parseInt(card.dataset.price || '0', 10);
      const control = card.querySelector('.cmn-qty-control');
      const qty = parseInt(control.dataset.qty || '0', 10);
      totalQty += qty;
      totalPrice += price * qty;
    });

    totalPorsiEl.textContent = totalQty;
    cartBadgeEl.textContent = totalQty;
    subtotalTextEl.textContent = formatRupiah(totalPrice);
  }

  function syncCartBackend(menuId, qty) {
    if (!csrfToken) return;
    fetch(updateCartUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken
      },
      body: JSON.stringify({
        id_menu: menuId,
        qty: qty
      })
    }).catch(() => {});
  }

  function submitSelectedMenusToKeranjang() {
    if (!syncForm || !syncInputs) return;
    syncInputs.innerHTML = '';
    let selectedCount = 0;

    cards.forEach(card => {
      const menuId = card.dataset.menuId;
      const control = card.querySelector('.cmn-qty-control');
      const qty = parseInt(control?.dataset.qty || '0', 10);
      if (qty > 0) {
        selectedCount += qty;
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = `menu_quantities[${menuId}]`;
        input.value = qty;
        syncInputs.appendChild(input);
      }
    });

    if (selectedCount <= 0) {
      showCartError('Silakan pilih minimal 1 menu terlebih dahulu dengan menekan tombol + pada menu yang diinginkan.');
      return;
    }

    hideCartError();
    syncForm.submit();
  }

  if (cartBtn) {
    cartBtn.addEventListener('click', submitSelectedMenusToKeranjang);
  }
  if (orderBtn) {
    orderBtn.addEventListener('click', submitSelectedMenusToKeranjang);
  }

  function renderControl(control, qty) {
    control.dataset.qty = qty;
    if (qty > 0) {
      control.innerHTML = `
        <div class="cmn-qty-pill">
          <button type="button" class="cmn-qty-minus" aria-label="Kurangi porsi">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round">
              <line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
          </button>
          <span class="cmn-qty-val">${qty}</span>
          <button type="button" class="cmn-qty-plus is-in-pill" aria-label="Tambah porsi">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round">
              <line x1="12" y1="5" x2="12" y2="19"/>
              <line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
          </button>
        </div>
      `;
    } else {
      control.innerHTML = `
        <button type="button" class="cmn-qty-plus" aria-label="Tambah porsi">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round">
            <line x1="12" y1="5" x2="12" y2="19"/>
            <line x1="5" y1="12" x2="19" y2="12"/>
          </svg>
        </button>
      `;
    }
  }

  cards.forEach(card => {
    const menuId = card.dataset.menuId;
    const maxStok = parseInt(card.dataset.maxStok || '0', 10);
    const control = card.querySelector('.cmn-qty-control');

    control.addEventListener('click', function (e) {
      const plusBtn = e.target.closest('.cmn-qty-plus');
      const minusBtn = e.target.closest('.cmn-qty-minus');
      let currentQty = parseInt(control.dataset.qty || '0', 10);

      if (plusBtn) {
        if (maxStok > 0 && currentQty >= maxStok) {
          return;
        }
        currentQty += 1;
        hideCartError();
        renderControl(control, currentQty);
        recalculateCart();
        syncCartBackend(menuId, currentQty);
      } else if (minusBtn && currentQty > 0) {
        currentQty -= 1;
        renderControl(control, currentQty);
        recalculateCart();
        syncCartBackend(menuId, currentQty);
      }
    });
  });
});
</script>
@endpush