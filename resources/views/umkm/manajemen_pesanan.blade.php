@extends('layouts.main')

@section('title', 'Manajemen Pesanan - Plan2Eat')
@section('nav_active', 'pesanan')
@section('page_badge', 'Manajemen Pesanan')
@section('body_class', 'page-order-management')

@php
    $safe = fn ($name, $param = null) => Route::has($name)
        ? ($param !== null ? route($name, $param) : route($name))
        : '#';

    $urlStatus  = $safe('umkm.pesanan-status', '__ID__');

    $stages = [
        'persiapan'    => ['step' => 1, 'tab' => 'Masuk',      'badge' => 'is-red',  'btn' => 'Proses Masak'],
        'masak'        => ['step' => 2, 'tab' => 'Dimasak',    'badge' => 'is-dark', 'btn' => 'Siap Diambil'],
        'siap diambil' => ['step' => 3, 'tab' => 'Siap Ambil', 'badge' => 'is-mint', 'btn' => 'Menunggu Pelanggan'],
    ];

    $orders = collect($pesanan ?? [])->map(fn ($p) => (object) $p)
        ->filter(fn ($p) => isset($stages[$p->status_pesanan]))->values();

    $count = [];
    foreach ($stages as $key => $s) {
        $count[$key] = $orders->where('status_pesanan', $key)->count();
    }

    $activeKey = request('tab');
    if (!isset($stages[$activeKey])) {
        $activeKey = collect(array_keys($stages))->first(fn ($k) => $count[$k] > 0) ?? 'persiapan';
    }
    $step = $stages[$activeKey]['step'];

    $stepDefs = [
        1 => ['label' => 'Prep',  'icon' => '<rect x="2.5" y="4" width="15" height="14" rx="3"/><path d="M2.5 9h15M7 2v4M13 2v4"/><circle cx="17" cy="17" r="4.5"/><path d="M17 14.7V17l1.5 1"/>'],
        2 => ['label' => 'Masak', 'icon' => '<path d="M12 22c4 0 7-2.7 7-6.5 0-2.6-1.5-4.4-3-6-.3 1.3-1 2.2-2 2.7.3-2.7-.8-5.3-3-7.2-.2 3-2.2 4.5-3.6 6.3C6.2 12.9 5 14.2 5 15.8 5 19.5 8 22 12 22z"/>'],
        3 => ['label' => 'Siap',  'icon' => '<path d="M18 6 7 17l-5-5"/><path d="m22 10-7.5 7.5L13 16"/>'],
    ];

    $cancelReqs = collect($cancellationRequests ?? []);
    $riwayatList = collect($riwayatPesanan ?? [])->values();
    $riwayatMap = $riwayatList->keyBy('id_pesanan')->all();
@endphp

@section('content')
<div class="po-page"
     data-url-status="{{ $urlStatus }}"
     data-active="{{ $activeKey }}">

    @if (session('success'))
        <div class="po-alert is-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="po-alert is-error">{{ session('error') }}</div>
    @endif

    @if ($cancelReqs->isNotEmpty())
        <section class="po-cancel-card" aria-label="Pengajuan pembatalan pesanan">
            <div class="po-cancel-head">
                <h2 class="po-cancel-title">Permintaan Pembatalan Pelanggan</h2>
                <span class="po-cancel-count">{{ $cancelReqs->count() }} Menunggu Konfirmasi</span>
            </div>
            <div class="po-cancel-list">
                @foreach ($cancelReqs as $req)
                    <div class="po-cancel-item">
                        <div class="po-cancel-meta">
                            <div>
                                <strong>#P2E-{{ str_pad($req['id_pesanan'], 4, '0', STR_PAD_LEFT) }}</strong>
                                &middot; {{ $req['nama_pelanggan'] }}
                                &middot; {{ $req['menu_summary'] }}
                            </div>
                            <div>
                                Jadwal: <strong>{{ $req['tgl_mulai'] }}</strong>
                                &middot; Refund: <strong>Rp {{ number_format($req['total_pembayaran'], 0, ',', '.') }}</strong>
                            </div>
                            <div class="po-cancel-reason">
                                Alasan pelanggan: {{ $req['alasan_pembatalan'] }}
                            </div>
                        </div>
                        <button type="button"
                                class="po-cancel-confirm-btn"
                                data-open-cancel-confirm
                                data-action="{{ route('umkm.pesanan-batal-konfirmasi', $req['id_pesanan']) }}"
                                data-order-code="#P2E-{{ str_pad($req['id_pesanan'], 4, '0', STR_PAD_LEFT) }}"
                                data-customer="{{ $req['nama_pelanggan'] }}"
                                data-menu="{{ $req['menu_summary'] }}"
                                data-reason="{{ $req['alasan_pembatalan'] }}"
                                data-refund="Rp {{ number_format($req['total_pembayaran'], 0, ',', '.') }}">
                            Konfirmasi Pembatalan &amp; Refund
                        </button>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ===== Alur Masak ===== --}}
    <section class="po-flow-card" aria-label="Alur masak">
        <div class="po-flow-inner">
            <div class="po-flow-head">
                <h2 class="po-flow-title">Alur Masak</h2>
                <span class="po-flow-step" id="poStepText">Step {{ $step }} dari 3</span>
            </div>

            <div class="po-track" style="--po-progress: {{ ($step - 1) * 50 }}">
                <span class="po-line"><span class="po-line-fill"></span></span>
                @foreach ($stepDefs as $i => $def)
                    @php $state = $i < $step ? 'is-done' : ($i === $step ? 'is-current' : 'is-upcoming'); @endphp
                    <div class="po-step {{ $state }}" data-step="{{ $i }}">
                        <span class="po-step-circle">
                            <svg class="po-ic-check" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                            <svg class="po-ic-main" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $def['icon'] !!}</svg>
                        </span>
                        <span class="po-step-label">{{ $def['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ===== Manajemen Pesanan ===== --}}
    <section class="po-orders-card" aria-label="Daftar pesanan">
        <div class="po-orders-head">
            <h2 class="po-orders-title">Manajemen Pesanan</h2>
            <span class="po-live">Live Update</span>
        </div>

        <div class="po-tabs" role="tablist">
            @foreach ($stages as $key => $s)
                <button type="button" role="tab"
                        class="po-tab {{ $key === $activeKey ? 'is-active' : '' }}"
                        data-tab="{{ $key }}">
                    <span>{{ $s['tab'] }}</span>
                    <span class="po-badge {{ $s['badge'] }}" data-count="{{ $key }}">{{ $count[$key] }}</span>
                </button>
            @endforeach
        </div>

        <div class="po-order-list">
            @foreach ($orders as $o)
                @php
                    $stageActionLabel = $stages[$o->status_pesanan]['btn'] ?? 'Proses';
                    $noteText = trim((string) ($o->catatan ?? ''));
                    $isPendingCancel = !empty($o->is_pending_cancel);
                @endphp
                <article class="po-order {{ $o->status_pesanan === $activeKey ? '' : 'is-hidden' }}"
                         data-id="{{ $o->id_pesanan }}"
                         data-status="{{ $o->status_pesanan }}"
                         data-pending-cancel="{{ $isPendingCancel ? '1' : '0' }}">
                    <div class="po-order-head">
                        <div class="po-order-head-left">
                            <span class="po-order-code">#P2E-{{ str_pad($o->id_pesanan, 4, '0', STR_PAD_LEFT) }}</span>
                            <span class="po-order-divider"></span>
                            <span class="po-order-name">{{ $o->nama_pelanggan }}@if (!empty($o->lokasi)) ({{ $o->lokasi }})@endif</span>
                            @if ($isPendingCancel)
                                <span class="po-pending-badge">Pengajuan Pembatalan</span>
                            @endif
                        </div>
                        <span class="po-order-schedule">{{ $o->jadwal ?? '-' }}</span>
                    </div>

                    @if (!empty($o->preferensi))
                        <div class="po-pref-row" aria-label="Preferensi makanan pelanggan">
                            @foreach ($o->preferensi as $prefLabel)
                                <span class="po-pref-badge">{{ $prefLabel }}</span>
                            @endforeach
                        </div>
                    @endif

                    <ul class="po-order-items">
                        @foreach (($o->items ?? []) as $it)
                            <li>
                                <span>{{ data_get($it, 'kuantitas', 1) }}x {{ data_get($it, 'nama') }}</span>
                                @if (!empty(data_get($it, 'waktu')))
                                    <span class="po-item-time">{{ data_get($it, 'waktu') }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    <div class="po-order-note">
                        <span class="po-order-note-label">Catatan:</span>
                        <span class="po-order-note-text {{ $noteText === '' ? 'is-empty' : '' }}">
                            {{ $noteText !== '' ? $noteText : 'Tidak ada catatan' }}
                        </span>
                    </div>

                    <div class="po-order-foot">
                        <span class="po-order-meta">
                            Rp {{ number_format((float) ($o->total_pembayaran ?? 0), 0, ',', '.') }} &middot; {{ $o->metode_pembayaran ?? '-' }}
                        </span>
                        <div class="po-order-foot-actions">
                            @if (! $isPendingCancel)
                                @php
                                    $itemSummary = collect($o->items ?? [])->map(fn ($it) => data_get($it, 'kuantitas', 1) . 'x ' . data_get($it, 'nama', 'Menu'))->implode(', ');
                                @endphp
                                <button type="button"
                                        class="po-order-cancel-btn"
                                        data-open-umkm-cancel
                                        data-action="{{ route('umkm.pesanan-batal', $o->id_pesanan) }}"
                                        data-order-code="#P2E-{{ str_pad($o->id_pesanan, 4, '0', STR_PAD_LEFT) }}"
                                        data-customer="{{ $o->nama_pelanggan }}"
                                        data-menu="{{ $itemSummary !== '' ? $itemSummary : 'Menu Katering' }}"
                                        data-refund="Rp {{ number_format((float) ($o->total_pembayaran ?? 0), 0, ',', '.') }}">
                                    Batalkan
                                </button>
                            @endif

                            <button type="button"
                                    class="po-order-btn"
                                    data-advance-single="{{ $o->id_pesanan }}"
                                    @if ($isPendingCancel)
                                        disabled title="Harap konfirmasi pengajuan pembatalan pelanggan di atas terlebih dahulu."
                                    @elseif ($o->status_pesanan === 'siap diambil')
                                        disabled title="Menunggu pelanggan menekan Konfirmasi Pesanan Selesai."
                                    @endif>
                                {{ $isPendingCancel ? 'Menunggu Konfirmasi Batal' : $stageActionLabel }}
                            </button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="po-empty {{ $count[$activeKey] > 0 ? 'is-hidden' : '' }}" id="poEmpty">
            Belum ada pesanan di tahap ini.
        </div>

        {{-- Tombol aksi massal (mengikuti step aktif) --}}
        <div id="poActions" class="{{ $count[$activeKey] > 0 ? '' : 'is-hidden' }}">
            <div class="po-actions {{ $step === 1 ? '' : 'is-hidden' }}" data-actions="1">
                <button type="button" class="po-btn is-dark is-block" data-advance="1">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12h20"/><path d="M20 12v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8"/><path d="m4 8 16-4"/><path d="m8.86 6.78-.45-1.81a2 2 0 0 1 1.45-2.43l1.94-.48a2 2 0 0 1 2.43 1.46l.45 1.8"/></svg>
                    Proses Masak Semua
                </button>
            </div>

            <div class="po-actions {{ $step === 2 ? '' : 'is-hidden' }}" data-actions="2">
                <button type="button" class="po-btn is-dark" data-advance="2">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 7 17l-5-5"/><path d="m22 10-7.5 7.5L13 16"/></svg>
                    Siap Diambil Semua
                </button>
            </div>

            <div class="po-actions {{ $step === 3 ? '' : 'is-hidden' }}" data-actions="3">
                <div class="po-wait-customer-note">
                    Pesanan pada tahap ini sudah siap. Konfirmasi pesanan selesai dilakukan oleh pelanggan setelah makanan diterima.
                </div>
            </div>
        </div>
    </section>

    {{-- ===== Histori Pesanan UMKM ===== --}}
    <section class="po-history-card" aria-label="Histori pesanan">
        <div class="po-history-head">
            <h2 class="po-history-title">Histori Pesanan</h2>
            <span class="po-badge is-mint">{{ $riwayatList->count() }} Pesanan</span>
        </div>

        @if ($riwayatList->isEmpty())
            <div class="po-empty">Belum ada histori pesanan yang selesai atau dibatalkan.</div>
        @else
            <div class="po-history-table-wrap">
                <table class="po-history-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Menu</th>
                            <th>Nama Pelanggan</th>
                            <th>Tanggal</th>
                            <th>Total Belanja</th>
                            <th>Status</th>
                            <th>Bintang</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($riwayatList as $idx => $row)
                            @php
                                $isDone = ($row['status_pesanan'] ?? '') === 'selesai';
                            @endphp
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td>
                                    <strong>{{ $row['menu_summary'] }}</strong>
                                </td>
                                <td>{{ $row['nama_pelanggan'] }}</td>
                                <td>{{ $row['tanggal'] }}</td>
                                <td><strong>Rp {{ number_format((float) $row['total_pembayaran'], 0, ',', '.') }}</strong></td>
                                <td>
                                    <span class="po-history-status {{ $isDone ? 'is-done' : 'is-cancelled' }}">
                                        {{ $isDone ? 'Selesai' : 'Dibatalkan' }}
                                    </span>
                                </td>
                                <td>
                                    @if (!empty($row['rating']))
                                        <span class="po-stars">★ {{ $row['rating'] }}/5</span>
                                    @else
                                        <span style="color:#9ca3af;">Belum ada</span>
                                    @endif
                                </td>
                                <td>
                                    <button type="button" class="po-review-btn" data-review-order="{{ $row['id_pesanan'] }}">
                                        Tinjau
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Modal Tinjau Histori Pesanan UMKM --}}
    <div id="poReviewModal" class="po-modal-backdrop" hidden role="dialog" aria-modal="true" aria-labelledby="poReviewTitle">
        <div class="po-modal-dialog">
            <div class="po-modal-head">
                <div>
                    <h3 id="poReviewTitle" style="margin:0 0 4px; font-size:18px; font-weight:800; color:#111827;">Detail &amp; Tinjauan Pesanan</h3>
                    <div id="poReviewCode" style="font-size:12.5px; color:#6b7280;"></div>
                </div>
                <button type="button" class="po-modal-close" id="poReviewClose" aria-label="Tutup">&times;</button>
            </div>

            <div class="po-modal-grid">
                <div>
                    <span class="po-modal-label">Pelanggan</span>
                    <span class="po-modal-val" id="poReviewCustomer">-</span>
                </div>
                <div>
                    <span class="po-modal-label">Status</span>
                    <span class="po-modal-val" id="poReviewStatus">-</span>
                </div>
                <div>
                    <span class="po-modal-label">Tanggal / Jadwal</span>
                    <span class="po-modal-val" id="poReviewDate">-</span>
                </div>
                <div>
                    <span class="po-modal-label">Total Belanja</span>
                    <span class="po-modal-val" id="poReviewTotal">-</span>
                </div>
                <div>
                    <span class="po-modal-label">Pengiriman</span>
                    <span class="po-modal-val" id="poReviewDelivery">-</span>
                </div>
                <div>
                    <span class="po-modal-label">Pembayaran</span>
                    <span class="po-modal-val" id="poReviewPayment">-</span>
                </div>
            </div>

            <div class="po-modal-box">
                <span class="po-modal-label" style="margin-bottom:6px; font-weight:700; color:#374151;">Daftar Menu Dipesan</span>
                <ul id="poReviewItems" style="margin:0; padding-left:18px; line-height:1.6;"></ul>
                <div id="poReviewNote" style="margin-top:8px; color:#4b5563;"></div>
                <div id="poReviewCancelReason" style="margin-top:8px; color:#b91c1c; font-weight:600;" hidden></div>
            </div>

            <div class="po-modal-review-box">
                <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:6px;">
                    <strong style="color:#92400e;">Ulasan &amp; Rating Pelanggan</strong>
                    <span id="poReviewStars" class="po-stars"></span>
                </div>
                <p id="poReviewText" style="margin:0; color:#374151; line-height:1.55;"></p>
                <img id="poReviewPhoto" class="po-modal-review-photo" alt="Foto ulasan pelanggan" hidden>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Pembatalan & Refund Pelanggan (Menggantikan window confirm) --}}
    <div id="poCancelConfirmModal" class="po-modal-backdrop" hidden role="dialog" aria-modal="true" aria-labelledby="poCancelConfirmTitle">
        <div class="po-modal-dialog" style="max-width: 480px;">
            <div class="po-modal-head">
                <div>
                    <h3 id="poCancelConfirmTitle" style="margin:0 0 4px; font-size:18px; font-weight:800; color:#991B1B;">Konfirmasi Pembatalan Pesanan</h3>
                    <div id="poCancelConfirmCode" style="font-size:12.5px; color:#6b7280;">-</div>
                </div>
                <button type="button" class="po-modal-close" id="poCancelConfirmClose" aria-label="Tutup">&times;</button>
            </div>

            <div class="po-modal-box">
                <div style="margin-bottom: 6px;"><strong>Pelanggan:</strong> <span id="poCancelConfirmCustomer">-</span></div>
                <div style="margin-bottom: 6px;"><strong>Menu:</strong> <span id="poCancelConfirmMenu">-</span></div>
                <div style="margin-bottom: 6px;"><strong>Dana Refund ke Saldo:</strong> <span id="poCancelConfirmRefund" style="color:#991B1B; font-weight:700;">-</span></div>
                <div class="po-cancel-reason" style="margin-top: 8px;">
                    <strong>Alasan pelanggan:</strong> <span id="poCancelConfirmReason">-</span>
                </div>
            </div>

            <p style="font-size: 13px; color: #4B5563; line-height: 1.5; margin: 0 0 16px;">
                Setelah Anda mengonfirmasi, status pesanan akan berubah menjadi <strong>Dibatalkan</strong>, stok menu dikembalikan, dan dana akan otomatis direfund ke saldo pelanggan.
            </p>

            <form id="poCancelConfirmForm" method="POST" action="#" style="display:flex; justify-content:flex-end; gap:10px; margin:0;">
                @csrf
                <button type="button" class="po-btn" id="poCancelConfirmDismiss" style="background:#F3F4F6; color:#374151; border:1px solid #D1D5DB;">Batal</button>
                <button type="submit" class="po-cancel-confirm-btn">Ya, Konfirmasi &amp; Refund</button>
            </form>
        </div>
    </div>

    {{-- Modal Batalkan Pesanan Langsung oleh UMKM --}}
    <div id="poUmkmCancelModal" class="po-modal-backdrop" hidden role="dialog" aria-modal="true" aria-labelledby="poUmkmCancelTitle">
        <div class="po-modal-dialog" style="max-width: 480px;">
            <div class="po-modal-head">
                <div>
                    <h3 id="poUmkmCancelTitle" style="margin:0 0 4px; font-size:18px; font-weight:800; color:#991B1B;">Batalkan Pesanan Pelanggan</h3>
                    <div id="poUmkmCancelCode" style="font-size:12.5px; color:#6b7280;">-</div>
                </div>
                <button type="button" class="po-modal-close" id="poUmkmCancelClose" aria-label="Tutup">&times;</button>
            </div>

            <div class="po-modal-box">
                <div style="margin-bottom: 6px;"><strong>Pelanggan:</strong> <span id="poUmkmCancelCustomer">-</span></div>
                <div style="margin-bottom: 6px;"><strong>Menu:</strong> <span id="poUmkmCancelMenu">-</span></div>
                <div><strong>Dana Refund Otomatis ke Pelanggan:</strong> <span id="poUmkmCancelRefund" style="color:#991B1B; font-weight:700;">-</span></div>
            </div>

            <form id="poUmkmCancelForm" method="POST" action="#" style="margin:0;">
                @csrf
                <div style="margin-bottom: 14px;">
                    <label for="poUmkmCancelReason" class="po-modal-label" style="font-weight:700; color:#374151; margin-bottom:6px;">
                        Alasan Pembatalan <span style="color:#DC2626;">*</span>
                    </label>
                    <textarea id="poUmkmCancelReason"
                              name="catatan"
                              rows="3"
                              class="po-umkm-cancel-textarea"
                              placeholder="Tuliskan alasan pembatalan (mis. bahan baku habis / dapur tutup mendadak)..."
                              required></textarea>
                </div>

                <p style="font-size: 12.5px; color: #4B5563; line-height: 1.5; margin: 0 0 16px;">
                    Pesanan akan langsung dibatalkan tanpa konfirmasi pelanggan, stok dikembalikan, dan dana otomatis masuk ke saldo pelanggan. Informasi pembatalan akan tampil di halaman Beranda &amp; Langganan pelanggan.
                </p>

                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="po-btn" id="poUmkmCancelDismiss" style="background:#F3F4F6; color:#374151; border:1px solid #D1D5DB;">Tutup</button>
                    <button type="submit" class="po-cancel-confirm-btn">Ya, Batalkan Pesanan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const root = document.querySelector('.po-page');
    const urlTpl = root.dataset.urlStatus;
    const csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content;
    const stages = {
        persiapan:      { step: 1, next: 'masak',        btnLabel: 'Siap Diambil' },
        masak:          { step: 2, next: 'siap diambil', btnLabel: 'Menunggu Pelanggan' },
        'siap diambil': { step: 3, next: null,           btnLabel: 'Menunggu Pelanggan' }
    };
    const keys = Object.keys(stages);
    let active = root.dataset.active;

    const $  = (s) => root.querySelector(s);
    const $$ = (s) => Array.from(root.querySelectorAll(s));

    function notify(msg, isError) {
        if (typeof window.showAppPopup === 'function') {
            window.showAppPopup({
                type: isError ? 'error' : 'success',
                title: isError ? 'Gagal Memperbarui' : 'Berhasil',
                message: msg
            });
        }
    }

    function render() {
        const step = stages[active].step;
        $('.po-track').style.setProperty('--po-progress', (step - 1) * 50);
        $('#poStepText').textContent = 'Step ' + step + ' dari 3';

        $$('.po-step').forEach((el) => {
            const i = Number(el.dataset.step);
            el.classList.toggle('is-done', i < step);
            el.classList.toggle('is-current', i === step);
            el.classList.toggle('is-upcoming', i > step);
        });

        let shown = 0;
        $$('.po-order').forEach((el) => {
            const show = el.dataset.status === active;
            el.classList.toggle('is-hidden', !show);
            if (show) shown++;
        });

        keys.forEach((k) => {
            const n = $$('.po-order').filter((el) => el.dataset.status === k).length;
            $('[data-count="' + k + '"]').textContent = n;
        });

        $$('.po-tab').forEach((t) => t.classList.toggle('is-active', t.dataset.tab === active));
        $('#poEmpty').classList.toggle('is-hidden', shown > 0);
        $('#poActions').classList.toggle('is-hidden', shown === 0);
        $$('[data-actions]').forEach((a) => a.classList.toggle('is-hidden', Number(a.dataset.actions) !== step));
    }

    async function sendStatusUpdate(orderIds, toStatus) {
        if (urlTpl === '#') return;
        const responses = await Promise.all(orderIds.map((id) => fetch(urlTpl.replace('__ID__', id), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': csrf,
                'Accept': 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({ _method: 'PUT', status_pesanan: toStatus })
        })));
        if (responses.some((r) => !r.ok)) throw new Error('gagal');
    }

    async function advanceCards(cards, btn, stayOnTabIfRemaining) {
        if (!cards.length) return;
        const fromStatus = cards[0].dataset.status;
        const stageCfg = stages[fromStatus] || {};
        const to = stageCfg.next;
        if (!to) return;

        const nextBtnLabel = stageCfg.btnLabel;
        btn.disabled = true;
        let movedToWaitCustomer = false;

        try {
            await sendStatusUpdate(cards.map((c) => c.dataset.id), to);

            cards.forEach((c) => {
                c.dataset.status = to;
                const singleBtn = c.querySelector('[data-advance-single]');
                if (singleBtn) {
                    if (nextBtnLabel) {
                        singleBtn.textContent = nextBtnLabel;
                    }
                    if (to === 'siap diambil') {
                        singleBtn.disabled = true;
                        singleBtn.title = 'Menunggu pelanggan menekan Konfirmasi Pesanan Selesai.';
                    }
                }
            });

            if (to === 'siap diambil' && btn.hasAttribute('data-advance-single')) {
                movedToWaitCustomer = true;
            }

            const remainingHere = $$('.po-order').filter((el) => el.dataset.status === active).length;
            if (!stayOnTabIfRemaining || remainingHere === 0) {
                active = to;
            }

            notify('Status pesanan diperbarui.');
            render();
        } catch (e) {
            notify('Gagal memperbarui status. Memuat ulang...', true);
            setTimeout(() => location.reload(), 1500);
        } finally {
            if (!movedToWaitCustomer) {
                btn.disabled = false;
            }
        }
    }

    $$('.po-tab').forEach((t) => t.addEventListener('click', () => { active = t.dataset.tab; render(); }));
    $$('[data-advance]').forEach((b) => b.addEventListener('click', () => {
        const cards = $$('.po-order').filter((el) => el.dataset.status === active && el.dataset.pendingCancel !== '1');
        advanceCards(cards, b, false);
    }));
    $$('[data-advance-single]').forEach((b) => b.addEventListener('click', () => {
        const card = b.closest('.po-order');
        if (card && card.dataset.pendingCancel !== '1') advanceCards([card], b, true);
    }));

    const cancelConfirmModal = $('#poCancelConfirmModal');
    const cancelConfirmForm = $('#poCancelConfirmForm');
    const cancelConfirmClose = $('#poCancelConfirmClose');
    const cancelConfirmDismiss = $('#poCancelConfirmDismiss');

    function closeCancelConfirmModal() {
        if (cancelConfirmModal) {
            cancelConfirmModal.hidden = true;
        }
    }

    $$('[data-open-cancel-confirm]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!cancelConfirmModal || !cancelConfirmForm) return;
            cancelConfirmForm.setAttribute('action', btn.dataset.action || '#');
            $('#poCancelConfirmCode').textContent = btn.dataset.orderCode || '-';
            $('#poCancelConfirmCustomer').textContent = btn.dataset.customer || 'Pelanggan';
            $('#poCancelConfirmMenu').textContent = btn.dataset.menu || '-';
            $('#poCancelConfirmRefund').textContent = btn.dataset.refund || '-';
            $('#poCancelConfirmReason').textContent = btn.dataset.reason || '-';
            cancelConfirmModal.hidden = false;
        });
    });

    cancelConfirmClose?.addEventListener('click', closeCancelConfirmModal);
    cancelConfirmDismiss?.addEventListener('click', closeCancelConfirmModal);
    cancelConfirmModal?.addEventListener('click', (e) => {
        if (e.target === cancelConfirmModal) closeCancelConfirmModal();
    });

    const umkmCancelModal = $('#poUmkmCancelModal');
    const umkmCancelForm = $('#poUmkmCancelForm');
    const umkmCancelReasonInput = $('#poUmkmCancelReason');
    const umkmCancelClose = $('#poUmkmCancelClose');
    const umkmCancelDismiss = $('#poUmkmCancelDismiss');

    function closeUmkmCancelModal() {
        if (umkmCancelModal) {
            umkmCancelModal.hidden = true;
        }
    }

    $$('[data-open-umkm-cancel]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!umkmCancelModal || !umkmCancelForm) return;
            umkmCancelForm.setAttribute('action', btn.dataset.action || '#');
            $('#poUmkmCancelCode').textContent = btn.dataset.orderCode || '-';
            $('#poUmkmCancelCustomer').textContent = btn.dataset.customer || 'Pelanggan';
            $('#poUmkmCancelMenu').textContent = btn.dataset.menu || '-';
            $('#poUmkmCancelRefund').textContent = btn.dataset.refund || '-';
            if (umkmCancelReasonInput) {
                umkmCancelReasonInput.value = '';
            }
            umkmCancelModal.hidden = false;
            setTimeout(() => umkmCancelReasonInput?.focus(), 50);
        });
    });

    umkmCancelClose?.addEventListener('click', closeUmkmCancelModal);
    umkmCancelDismiss?.addEventListener('click', closeUmkmCancelModal);
    umkmCancelModal?.addEventListener('click', (e) => {
        if (e.target === umkmCancelModal) closeUmkmCancelModal();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (cancelConfirmModal && !cancelConfirmModal.hidden) closeCancelConfirmModal();
            if (umkmCancelModal && !umkmCancelModal.hidden) closeUmkmCancelModal();
            if (reviewModal && !reviewModal.hidden) reviewModal.hidden = true;
        }
    });

    const historyOrders = @json($riwayatMap);
    const reviewModal = $('#poReviewModal');
    const reviewClose = $('#poReviewClose');

    function formatRupiah(val) {
        return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
    }

    function openUmkmReviewModal(orderId) {
        const data = historyOrders[orderId];
        if (!data || !reviewModal) return;

        $('#poReviewCode').textContent = '#P2E-' + String(data.id_pesanan).padStart(4, '0');
        $('#poReviewCustomer').textContent = (data.nama_pelanggan || 'Pelanggan') + (data.email_pelanggan && data.email_pelanggan !== '-' ? ' (' + data.email_pelanggan + ')' : '');
        $('#poReviewStatus').textContent = data.status_pesanan === 'selesai' ? 'Selesai' : 'Dibatalkan';
        $('#poReviewDate').textContent = data.jadwal || data.tanggal || '-';
        $('#poReviewTotal').textContent = formatRupiah(data.total_pembayaran);
        $('#poReviewDelivery').textContent = data.metode_pengiriman || '-';
        $('#poReviewPayment').textContent = data.metode_pembayaran || '-';

        const itemsEl = $('#poReviewItems');
        itemsEl.innerHTML = '';
        (data.items || []).forEach((it) => {
            const li = document.createElement('li');
            li.textContent = `${it.kuantitas || 1}x ${it.nama || 'Menu'}${it.waktu ? ' (' + it.waktu + ' WIB)' : ''}`;
            itemsEl.appendChild(li);
        });

        $('#poReviewNote').textContent = data.catatan ? ('Catatan: ' + data.catatan) : 'Catatan: Tidak ada catatan';

        const cancelEl = $('#poReviewCancelReason');
        if (data.status_pesanan === 'dibatalkan' && data.alasan_pembatalan) {
            cancelEl.textContent = 'Alasan pembatalan: ' + data.alasan_pembatalan;
            cancelEl.hidden = false;
        } else {
            cancelEl.hidden = true;
        }

        const starsEl = $('#poReviewStars');
        const textEl = $('#poReviewText');
        const photoEl = $('#poReviewPhoto');

        if (data.rating) {
            starsEl.textContent = '★'.repeat(Number(data.rating)) + ' (' + data.rating + '/5)';
            textEl.textContent = data.ulasan || '(Pelanggan memberikan rating tanpa komentar tertulis)';
        } else {
            starsEl.textContent = 'Belum ada rating';
            textEl.textContent = 'Pelanggan belum memberikan ulasan untuk pesanan ini.';
        }

        if (data.foto_ulasan) {
            photoEl.src = data.foto_ulasan;
            photoEl.hidden = false;
        } else {
            photoEl.removeAttribute('src');
            photoEl.hidden = true;
        }

        reviewModal.hidden = false;
    }

    $$('[data-review-order]').forEach((btn) => {
        btn.addEventListener('click', () => openUmkmReviewModal(btn.dataset.reviewOrder));
    });

    reviewClose?.addEventListener('click', () => { reviewModal.hidden = true; });
    reviewModal?.addEventListener('click', (e) => {
        if (e.target === reviewModal) reviewModal.hidden = true;
    });
})();
</script>
@endpush
