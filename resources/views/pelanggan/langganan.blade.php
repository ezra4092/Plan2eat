@extends('layouts.main', ['activeMenu' => 'langganan'])

@section('title', 'Langganan - Plan2Eat')
@section('page_badge', 'Langganan')

@section('content')
@php
    $status = $subscriptionStatus ?? 'empty';
    $order = $activeOrder ?? null;
    $scheduleDays = $days ?? [];
    $selectedDay = collect($scheduleDays)->firstWhere('selected', true) ?? ($scheduleDays[0] ?? null);
    $step = (int) ($order['progress_step'] ?? 1);
    $progressPercent = $step <= 1 ? 0 : ($step === 2 ? 50 : 100);
@endphp

<div class="lgn-page">
    @if (session('success'))
        <div class="lgn-alert is-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="lgn-alert is-error">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="lgn-alert is-error">{{ $errors->first() }}</div>
    @endif

    @if (!empty($umkmCancelledNotices) && $status !== 'cancelled')
        @foreach ($umkmCancelledNotices as $notice)
            <div class="lgn-umkm-cancel-notice" role="status">
                <div>
                    <strong>Pesanan #P2E-{{ $notice['id_pesanan'] }} ({{ $notice['menu_name'] }}) dibatalkan oleh {{ $notice['mitra_name'] }}.</strong>
                    <div class="lgn-umkm-cancel-sub">
                        {{ $notice['catatan'] }} &bull; Dana <strong>Rp {{ number_format((float) $notice['total'], 0, ',', '.') }}</strong> telah otomatis direfund ke saldo Anda.
                    </div>
                </div>
                <a href="{{ $notice['detail_url'] }}" class="lgn-btn-contact">Lihat Detail</a>
            </div>
        @endforeach
    @endif

    {{-- =====================================================================
         BAGIAN 1: STATUS PESANAN HARI INI
         ===================================================================== --}}
    <section class="lgn-section lgn-status-section">
        <div class="lgn-status-head-row">
            <h2 class="lgn-section-title">Status Pesanan</h2>
            <span class="lgn-saldo-chip" title="Saldo refund dari pembatalan pesanan">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="2" y="5" width="20" height="14" rx="2"/>
                    <path d="M16 12h4"/>
                </svg>
                <span>Saldo Anda: Rp {{ number_format((float) ($userSaldo ?? 0), 0, ',', '.') }}</span>
            </span>
        </div>

        @if ($status === 'cancelled' && !empty($cancelledOrder))
            {{-- KONDISI BARU: Pesanan Baru Saja Dibatalkan --}}
            <div class="lgn-status-card is-cancelled">
                <div class="lgn-cancelled-banner">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="15" y1="9" x2="9" y2="15"/>
                        <line x1="9" y1="9" x2="15" y2="15"/>
                    </svg>
                    <span>{{ str_starts_with((string) ($cancelledOrder['catatan'] ?? ''), 'Dibatalkan oleh UMKM:') ? 'Pesanan Dibatalkan oleh UMKM' : 'Pesanan Dibatalkan' }}</span>
                </div>

                <div class="lgn-order-product">
                    <img
                        src="{{ $cancelledOrder['image'] }}"
                        alt="{{ $cancelledOrder['menu_name'] }}"
                        class="lgn-product-thumb"
                        onerror="this.src='https://images.unsplash.com/photo-1512058564366-18510be2db19?auto=format&fit=crop&w=400&q=80';"
                    >
                    <div class="lgn-product-info">
                        <div class="lgn-vendor-row">
                            <span>{{ $cancelledOrder['mitra_name'] }} &bull; #P2E-{{ $cancelledOrder['id_pesanan'] }}</span>
                        </div>
                        <h3 class="lgn-dish-title">{{ $cancelledOrder['menu_name'] }}</h3>
                        <p class="lgn-dish-meta">{{ $cancelledOrder['portion_detail'] }} &bull; Jadwal {{ $cancelledOrder['tgl_mulai'] }}</p>
                    </div>
                </div>

                <div class="lgn-cancel-reason-box">
                    <strong>Alasan Pembatalan:</strong> {{ $cancelledOrder['catatan'] }}
                    @if (!empty($cancelledOrder['total']))
                        <div style="margin-top: 4px; color: #166534; font-weight: 700;">
                            Dana sebesar Rp {{ number_format((float) $cancelledOrder['total'], 0, ',', '.') }} telah otomatis dikembalikan ke Saldo Akun Plan2Eat Anda.
                        </div>
                    @endif
                </div>

                <div class="lgn-contact-wrap btl-action-row">
                    <a href="{{ $cancelledOrder['detail_url'] }}" class="lgn-btn-contact">
                        <span>Lihat Detail Pesanan</span>
                    </a>
                    <a href="{{ route('pelanggan.mitra') }}" class="lgn-btn-add-order" style="margin: 0;">
                        <span>Pesan Makanan Lagi</span>
                    </a>
                </div>
            </div>

        @elseif ($status === 'empty' || !$order)
            {{-- KONDISI 1: Belum memesan makanan apapun --}}
            <div class="lgn-status-card is-empty">
                <div class="lgn-mint-banner">
                    Anda belum memesan makanan apapun saat ini
                </div>
                <a href="{{ route('pelanggan.mitra') }}" class="lgn-btn-add-order">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round">
                        <line x1="12" y1="5" x2="12" y2="19"/>
                        <line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    <span>Tambahkan Pesanan</span>
                </a>
            </div>

        @elseif ($status === 'holiday')
            {{-- KONDISI 2: Toko / Mitra sedang tutup --}}
            <div class="lgn-status-card is-holiday">
                <div class="lgn-holiday-pill">
                    Mitra tutup
                </div>
            </div>

        @else
            {{-- KONDISI 3: Pesanan hari ini aktif --}}
            <div class="lgn-status-card is-active">
                {{-- Pill Jadwal Pengantaran --}}
                <div class="lgn-schedule-pill">
                    <span class="lgn-green-dot"></span>
                    <span>{{ $order['schedule_label'] }}</span>
                </div>

                {{-- Info Menu Pesanan Hari Ini --}}
                <div class="lgn-order-product">
                    <img
                        src="{{ $order['image'] }}"
                        alt="{{ $order['menu_name'] }}"
                        class="lgn-product-thumb"
                        onerror="this.src='https://images.unsplash.com/photo-1512058564366-18510be2db19?auto=format&fit=crop&w=400&q=80';"
                    >
                    <div class="lgn-product-info">
                        <div class="lgn-vendor-row">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 9l1.5-5h15L21 9"/>
                                <path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/>
                                <path d="M5 12v8h14v-8"/>
                            </svg>
                            <span>{{ $order['mitra_name'] }}</span>
                        </div>
                        <h3 class="lgn-dish-title">{{ $order['menu_name'] }}</h3>
                        <p class="lgn-dish-meta">{{ $order['portion_detail'] }}</p>
                        <span class="lgn-today-badge">{{ $order['badge_text'] }}</span>
                    </div>
                </div>

                {{-- Box Putih Progress (Prep -> Masak -> Siap) --}}
                <div class="lgn-progress-box">
                    <div class="lgn-progress-head">
                        <span class="lgn-progress-title">Progress</span>
                        <span class="lgn-progress-status">{{ $order['progress_label'] }}</span>
                    </div>

                    <div class="lgn-stepper" style="--lgn-progress: {{ $progressPercent }};">
                        <div class="lgn-stepper-track">
                            <span class="lgn-stepper-fill"></span>
                        </div>

                        <div class="lgn-step {{ $step >= 1 ? 'is-done' : '' }}">
                            <span class="lgn-step-circle">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </span>
                            <span class="lgn-step-label">Prep</span>
                        </div>

                        <div class="lgn-step {{ $step >= 2 ? 'is-done' : '' }}">
                            <span class="lgn-step-circle">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </span>
                            <span class="lgn-step-label">Masak</span>
                        </div>

                        <div class="lgn-step {{ $step >= 3 ? 'is-done' : '' }}">
                            <span class="lgn-step-circle">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </span>
                            <span class="lgn-step-label">Siap</span>
                        </div>
                    </div>
                </div>

                {{-- Tombol Detail & Batalkan Pesanan --}}
                <div class="lgn-contact-wrap btl-action-row">
                    <a href="{{ $order['detail_url'] }}" class="lgn-btn-contact">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                            <line x1="16" y1="13" x2="8" y2="13"/>
                            <line x1="16" y1="17" x2="8" y2="17"/>
                        </svg>
                        <span>Lihat Detail Pesanan</span>
                    </a>

                    @php
                        $orderId = $order['id_pesanan'] ?? ($order['id'] ?? null);
                        $cancelUrl = ($orderId && Route::has('pelanggan.pesanan-batal'))
                            ? route('pelanggan.pesanan-batal', $orderId)
                            : '#';
                        $canCancel = !empty($order['can_cancel']);
                        $canConfirmComplete = !empty($order['can_confirm_complete']);
                    @endphp

                    @if ($canConfirmComplete && !empty($order['complete_url']))
                        <form action="{{ $order['complete_url'] }}" method="POST" style="margin: 0; display: inline-block;">
                            @csrf
                            <button type="submit" class="lgn-btn-complete">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                                <span>Konfirmasi Pesanan Selesai</span>
                            </button>
                        </form>
                    @endif

                    @if ($canCancel)
                        <button
                            type="button"
                            class="btl-btn-trigger"
                            onclick="openCancelModal(this)"
                            data-mitra="{{ $order['mitra_name'] }}"
                            data-menu="{{ $order['menu_name'] }}"
                            data-deadline="{{ $order['cancel_deadline_text'] ?? '' }}"
                            data-action="{{ $cancelUrl }}"
                        >
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="15" y1="9" x2="9" y2="15"/>
                                <line x1="9" y1="9" x2="15" y2="15"/>
                            </svg>
                            <span>Batalkan Pesanan</span>
                        </button>
                    @elseif (! $canConfirmComplete)
                        <button
                            type="button"
                            class="btl-btn-trigger is-disabled"
                            disabled
                            title="{{ $order['cancel_disabled_reason'] ?? 'Pesanan tidak dapat dibatalkan' }}"
                        >
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="15" y1="9" x2="9" y2="15"/>
                                <line x1="9" y1="9" x2="15" y2="15"/>
                            </svg>
                            <span>Batalkan Pesanan</span>
                        </button>
                    @endif
                </div>

                @if (!empty($order['is_pending_cancel']) && !empty($order['cancel_reason']))
                    <p class="btl-rule-note" style="color: #B45309; font-weight: 600;">
                        Alasan pengajuan batal: {{ $order['cancel_reason'] }}
                    </p>
                @endif

                @if ($canCancel && !empty($order['cancel_deadline_text']))
                    <p class="btl-rule-note is-allowed">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        <span>{{ $order['cancel_deadline_text'] }}</span>
                    </p>
                @elseif (!empty($order['cancel_disabled_reason']))
                    <p class="btl-rule-note">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <span>{{ $order['cancel_disabled_reason'] }}</span>
                    </p>
                @endif
            </div>
        @endif
    </section>

    {{-- =====================================================================
         BAGIAN 2: DETAIL PEMESANAN & KALENDER 7 HARI
         ===================================================================== --}}
    <section class="lgn-section lgn-detail-section">
        <div class="lgn-detail-header">
            <h2 class="lgn-section-title">Detail Pemesanan</h2>
            <a href="#riwayatPesananSection" class="lgn-see-all">
                <span>Lihat Riwayat</span>
                <span aria-hidden="true">&gt;</span>
            </a>
        </div>

        {{-- Strip Kalender 7 Hari (Hari Ini + 6 Hari Ke Depan) --}}
        <div class="lgn-calendar-grid is-7days" id="lgnCalendarGrid">
            @foreach ($scheduleDays as $item)
                <button
                    type="button"
                    class="lgn-day-card is-{{ $item['state'] }} {{ !empty($item['selected']) ? 'is-selected' : '' }}"
                    data-full-date="{{ $item['full_date'] }}"
                    data-label-date="{{ $item['label_date'] }}"
                    data-is-holiday="{{ !empty($item['is_holiday']) ? '1' : '0' }}"
                    data-items='@json($item['items'])'
                >
                    <span class="lgn-day-num">{{ $item['date'] }}</span>
                    <span class="lgn-day-name">{{ $item['day'] }}</span>
                </button>
            @endforeach
        </div>

        {{-- Card Jadwal / Meal Plan untuk Tanggal yang Dipilih --}}
        <div id="lgnDayScheduleWrap" class="lgn-day-schedule-wrap">
            <div class="lgn-day-schedule-header">
                <span id="lgnSelectedDateLabel">
                    Jadwal Tanggal {{ $selectedDay['label_date'] ?? now()->format('d M Y') }}
                </span>
                <a href="{{ route('pelanggan.meal_plan') }}" style="font-size: 12px; color: #16442B; text-decoration: none; font-weight: 700;">
                    Kelola Meal Plan &rarr;
                </a>
            </div>

            <div id="lgnDayCardsContainer" style="display: flex; flex-direction: column; gap: 10px;">
                @if (!empty($selectedDay['items']))
                    @foreach ($selectedDay['items'] as $dItem)
                        <div class="lgn-day-item-card">
                            <div>
                                <p class="lgn-day-item-main">{{ $dItem['menu_nama'] }} - {{ $dItem['waktu'] }}</p>
                                <p class="lgn-day-item-sub">{{ $dItem['mitra'] }} &bull; {{ $dItem['kuantitas'] }}x Porsi</p>
                            </div>
                            <span class="lgn-source-badge {{ $dItem['source'] === 'Meal Plan' ? 'is-plan' : '' }}">
                                {{ $dItem['source'] }}
                            </span>
                        </div>
                    @endforeach
                @else
                    <div class="lgn-no-plan-card">
                        <p>Belum ada pesanan atau meal plan di tanggal ini.</p>
                        <a href="{{ route('pelanggan.meal_plan', ['tanggal' => $selectedDay['full_date'] ?? now()->toDateString()]) }}" class="lgn-btn-meal-plan">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
                                <line x1="12" y1="5" x2="12" y2="19"/>
                                <line x1="5" y1="12" x2="19" y2="12"/>
                            </svg>
                            <span>Buat Meal Plan</span>
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- =====================================================================
         BAGIAN 3: RIWAYAT PESANAN PELANGGAN (TABEL + PESAN LAGI)
         ===================================================================== --}}
    <section class="lgn-section lgn-history-section" id="riwayatPesananSection">
        <div class="lgn-history-card">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                <h2 class="lgn-section-title" style="margin: 0;">Riwayat Pesanan</h2>
                <span style="font-size: 12.5px; color: #6B7280;">Total: {{ count($riwayatPesanan ?? []) }} pesanan</span>
            </div>

            <div class="lgn-table-responsive">
                <table class="lgn-history-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Menu</th>
                            <th>Nama Mitra</th>
                            <th>Tanggal</th>
                            <th>Total Belanja</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($riwayatPesanan ?? [] as $idx => $ord)
                            @php
                                $menuNames = $ord->detailPesanan
                                    ->map(fn ($d) => ($d->menu->nama_makanan ?? 'Menu') . ' (' . $d->kuantitas . 'x)')
                                    ->implode(', ');

                                $ordStatusLower = strtolower((string) $ord->status_pesanan);
                                [$ordStatusLabel, $ordStatusClass] = match ($ordStatusLower) {
                                    'menunggu pembayaran' => ['Menunggu Pembayaran', 'is-unpaid'],
                                    'persiapan' => ['Persiapan', 'is-prep'],
                                    'masak' => ['Sedang Dimasak', 'is-cook'],
                                    'siap diambil' => ['Siap Diambil', 'is-ready'],
                                    'selesai' => ['Selesai', 'is-done'],
                                    'dibatalkan' => ['Dibatalkan', 'is-cancelled'],
                                    default => [ucfirst($ordStatusLower), 'is-unpaid'],
                                };
                            @endphp
                            <tr>
                                <td><strong>{{ $idx + 1 }}</strong></td>
                                <td>{{ $menuNames ?: '-' }}</td>
                                <td>{{ $ord->umkm->nama_vendor ?? 'Mitra Plan2Eat' }}</td>
                                <td>{{ $ord->tgl_mulai ? \Carbon\Carbon::parse($ord->tgl_mulai)->format('d M Y') : '-' }}</td>
                                <td><strong>Rp {{ number_format((float) $ord->total_pembayaran, 0, ',', '.') }}</strong></td>
                                <td>
                                    <span class="lgn-status-pill {{ $ordStatusClass }}">{{ $ordStatusLabel }}</span>
                                </td>
                                <td>
                                    <div class="lgn-action-group">
                                        <button type="button" class="lgn-btn-review" data-customer-review="{{ $ord->id_pesanan }}">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                <circle cx="12" cy="12" r="3"/>
                                            </svg>
                                            <span>Tinjau</span>
                                        </button>

                                        <form action="{{ route('pelanggan.pesanan-reorder', $ord->id_pesanan) }}" method="POST" style="margin: 0; display: inline-block;">
                                            @csrf
                                            <button type="submit" class="lgn-btn-reorder">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                                    <polyline points="23 4 23 10 17 10"/>
                                                    <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
                                                </svg>
                                                <span>Pesan lagi</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align: center; color: #6B7280; padding: 28px 16px;">
                                    Belum ada riwayat pesanan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
    {{-- Modal Tinjau Pesanan dari Riwayat Pesanan --}}
    <div class="lgn-review-backdrop is-hidden" id="lgnReviewModal" role="dialog" aria-modal="true" aria-labelledby="lgnReviewDishTitle">
        <div class="lgn-review-dialog">
            <button type="button" class="lgn-review-close" id="lgnReviewClose" aria-label="Tutup">&times;</button>

            <div class="lgn-review-card">
                <div class="lgn-review-schedule">
                    <span class="lgn-pill-dot"></span>
                    <span id="lgnReviewSchedule">-</span>
                </div>

                <div class="lgn-active-main">
                    <img
                        id="lgnReviewImg"
                        src=""
                        alt="Menu Katering"
                        class="lgn-product-thumb"
                        onerror="this.src='https://images.unsplash.com/photo-1512058564366-18510be2db19?auto=format&fit=crop&w=400&q=80';"
                    >
                    <div class="lgn-product-info">
                        <div class="lgn-vendor-row">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 9l1.5-5h15L21 9"/>
                                <path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/>
                                <path d="M5 12v8h14v-8"/>
                            </svg>
                            <span id="lgnReviewMitra">-</span>
                        </div>
                        <h3 class="lgn-dish-title" id="lgnReviewDishTitle">-</h3>
                        <p class="lgn-dish-meta" id="lgnReviewPortion" style="margin-bottom: 0;">-</p>
                    </div>
                </div>

                <div class="lgn-progress-box">
                    <div class="lgn-progress-head">
                        <span class="lgn-progress-title">Progress</span>
                        <span class="lgn-progress-status" id="lgnReviewProgressLabel">-</span>
                    </div>

                    <div class="lgn-stepper" id="lgnReviewStepper" style="--lgn-progress: 0;">
                        <div class="lgn-stepper-track">
                            <span class="lgn-stepper-fill"></span>
                        </div>

                        <div class="lgn-step" data-review-step="1">
                            <span class="lgn-step-circle">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </span>
                            <span class="lgn-step-label">Prep</span>
                        </div>

                        <div class="lgn-step" data-review-step="2">
                            <span class="lgn-step-circle">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </span>
                            <span class="lgn-step-label">Masak</span>
                        </div>

                        <div class="lgn-step" data-review-step="3">
                            <span class="lgn-step-circle">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            </span>
                            <span class="lgn-step-label">Siap</span>
                        </div>
                    </div>
                </div>

                <div class="lgn-contact-wrap btl-action-row">
                    <a href="#" class="lgn-btn-contact" id="lgnReviewDetailLink">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                            <line x1="16" y1="13" x2="8" y2="13"/>
                            <line x1="16" y1="17" x2="8" y2="17"/>
                        </svg>
                        <span>Lihat Detail Pesanan</span>
                    </a>

                    <form id="lgnReviewCompleteForm" action="#" method="POST" hidden style="margin: 0;">
                        @csrf
                        <button type="submit" class="lgn-btn-complete">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            <span>Konfirmasi Pesanan Selesai</span>
                        </button>
                    </form>

                    <button type="button" class="btl-btn-trigger" id="lgnReviewCancelBtn">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="15" y1="9" x2="9" y2="15"/>
                            <line x1="9" y1="9" x2="15" y2="15"/>
                        </svg>
                        <span id="lgnReviewCancelText">Batalkan Pesanan</span>
                    </button>
                </div>

                <p class="btl-rule-note" id="lgnReviewRuleNote" hidden></p>
            </div>
        </div>
    </div>

    @include('pelanggan.pembatalan')
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const riwayatCards = @json($riwayatCards ?? []);
    const reviewModal = document.getElementById('lgnReviewModal');
    const reviewClose = document.getElementById('lgnReviewClose');
    const reviewCancelBtn = document.getElementById('lgnReviewCancelBtn');
    const reviewCompleteForm = document.getElementById('lgnReviewCompleteForm');

    function closeCustomerReviewModal() {
        if (reviewModal) {
            reviewModal.classList.add('is-hidden');
            document.body.style.overflow = '';
        }
    }

    function openCustomerReviewModal(orderId) {
        const data = riwayatCards[orderId];
        if (!data || !reviewModal) return;

        document.getElementById('lgnReviewSchedule').textContent = data.schedule_label || '-';
        document.getElementById('lgnReviewImg').src = data.image || '';
        document.getElementById('lgnReviewMitra').textContent = data.mitra_name || 'Mitra Plan2Eat';
        document.getElementById('lgnReviewDishTitle').textContent = data.menu_name || 'Menu Katering';
        const totalFormatted = 'Rp ' + Number(data.total_pembayaran || 0).toLocaleString('id-ID');
        document.getElementById('lgnReviewPortion').textContent = `${data.portion_detail || '1x Porsi'} • ${totalFormatted} • ${data.metode_pengiriman || 'Diambil'}`;
        document.getElementById('lgnReviewProgressLabel').textContent = data.progress_label || '-';
        document.getElementById('lgnReviewDetailLink').href = data.detail_url || '#';

        const step = Number(data.progress_step || 0);
        const pct = step <= 1 ? 0 : (step === 2 ? 50 : 100);
        document.getElementById('lgnReviewStepper').style.setProperty('--lgn-progress', String(pct));
        reviewModal.querySelectorAll('[data-review-step]').forEach(function (el) {
            const idx = Number(el.dataset.reviewStep);
            el.classList.toggle('is-done', step > 0 && idx <= step);
        });

        const canConfirmComplete = Boolean(data.can_confirm_complete && data.complete_url);
        if (reviewCompleteForm) {
            if (canConfirmComplete) {
                reviewCompleteForm.setAttribute('action', data.complete_url);
                reviewCompleteForm.hidden = false;
            } else {
                reviewCompleteForm.setAttribute('action', '#');
                reviewCompleteForm.hidden = true;
            }
        }

        const ruleNote = document.getElementById('lgnReviewRuleNote');
        const cancelText = document.getElementById('lgnReviewCancelText');

        if (data.can_cancel) {
            reviewCancelBtn.hidden = false;
            reviewCancelBtn.disabled = false;
            reviewCancelBtn.classList.remove('is-disabled');
            reviewCancelBtn.title = '';
            reviewCancelBtn.setAttribute('data-action', data.cancel_url || '#');
            reviewCancelBtn.setAttribute('data-menu', data.menu_name || '');
            reviewCancelBtn.setAttribute('data-mitra', data.mitra_name || '');
            reviewCancelBtn.setAttribute('data-deadline', data.cancel_deadline_text || '');
            cancelText.textContent = 'Batalkan Pesanan';

            if (data.cancel_deadline_text) {
                ruleNote.textContent = data.cancel_deadline_text;
                ruleNote.className = 'btl-rule-note is-allowed';
                ruleNote.hidden = false;
            } else {
                ruleNote.hidden = true;
            }
        } else {
            reviewCancelBtn.hidden = canConfirmComplete;
            reviewCancelBtn.disabled = true;
            reviewCancelBtn.classList.add('is-disabled');
            reviewCancelBtn.title = data.cancel_disabled_reason || 'Pesanan tidak dapat dibatalkan';
            cancelText.textContent = data.is_pending_cancel ? 'Menunggu Konfirmasi UMKM' : 'Batalkan Pesanan';

            const noteMsg = canConfirmComplete
                ? 'Pesanan sudah siap. Klik Konfirmasi Pesanan Selesai setelah pesanan Anda terima.'
                : (data.is_pending_cancel && data.cancel_reason
                    ? 'Menunggu konfirmasi pembatalan UMKM — Alasan: ' + data.cancel_reason
                    : (data.cancel_disabled_reason || ''));
            if (noteMsg) {
                ruleNote.textContent = noteMsg;
                ruleNote.className = 'btl-rule-note';
                ruleNote.hidden = false;
            } else {
                ruleNote.hidden = true;
            }
        }

        reviewModal.classList.remove('is-hidden');
        document.body.style.overflow = 'hidden';
    }

    document.querySelectorAll('[data-customer-review]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openCustomerReviewModal(btn.dataset.customerReview);
        });
    });

    reviewCancelBtn?.addEventListener('click', function () {
        if (reviewCancelBtn.disabled) return;
        closeCustomerReviewModal();
        if (typeof openCancelModal === 'function') {
            openCancelModal(reviewCancelBtn);
        }
    });

    reviewClose?.addEventListener('click', closeCustomerReviewModal);
    reviewModal?.addEventListener('click', function (e) {
        if (e.target === reviewModal) closeCustomerReviewModal();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && reviewModal && !reviewModal.classList.contains('is-hidden')) {
            closeCustomerReviewModal();
        }
    });

    const dayCards = document.querySelectorAll('#lgnCalendarGrid .lgn-day-card');
    const selectedDateLabel = document.getElementById('lgnSelectedDateLabel');
    const cardsContainer = document.getElementById('lgnDayCardsContainer');
    const mealPlanBaseUrl = @json(route('pelanggan.meal_plan'));

    if (!dayCards.length || !cardsContainer) return;

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    dayCards.forEach(function (card) {
        card.addEventListener('click', function () {
            dayCards.forEach(c => c.classList.remove('is-selected'));
            card.classList.add('is-selected');

            const fullDate = card.dataset.fullDate;
            const labelDate = card.dataset.labelDate;
            const isHoliday = card.dataset.isHoliday === '1';
            let items = [];
            try {
                items = JSON.parse(card.dataset.items || '[]');
            } catch (e) {
                items = [];
            }

            if (selectedDateLabel) {
                selectedDateLabel.textContent = 'Jadwal Tanggal ' + labelDate;
            }

            if (items.length > 0) {
                let html = '';
                if (isHoliday) {
                    html += '<div style="background: #FEF3C7; color: #92400E; padding: 10px 14px; border-radius: 10px; font-size: 12.5px; font-weight: 700;">Mitra tutup pada tanggal ini</div>';
                }
                items.forEach(function (it) {
                    const isPlan = it.source === 'Meal Plan';
                    html += `
                        <div class="lgn-day-item-card">
                            <div>
                                <p class="lgn-day-item-main">${escapeHtml(it.menu_nama)} - ${escapeHtml(it.waktu)}</p>
                                <p class="lgn-day-item-sub">${escapeHtml(it.mitra)} &bull; ${escapeHtml(String(it.kuantitas || 1))}x Porsi</p>
                            </div>
                            <span class="lgn-source-badge ${isPlan ? 'is-plan' : ''}">${escapeHtml(it.source)}</span>
                        </div>
                    `;
                });
                cardsContainer.innerHTML = html;
            } else {
                const targetUrl = mealPlanBaseUrl + '?tanggal=' + encodeURIComponent(fullDate);
                cardsContainer.innerHTML = `
                    <div class="lgn-no-plan-card">
                        <p>Belum ada pesanan atau meal plan di tanggal ini.</p>
                        <a href="${targetUrl}" class="lgn-btn-meal-plan">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
                                <line x1="12" y1="5" x2="12" y2="19"/>
                                <line x1="5" y1="12" x2="19" y2="12"/>
                            </svg>
                            <span>Buat Meal Plan</span>
                        </a>
                    </div>
                `;
            }
        });
    });
});
</script>
@endpush
