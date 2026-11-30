<?php

namespace App\Http\Controllers;

use App\Models\DetailMealPlan;
use App\Models\Flashsale;
use App\Models\MealPlan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Umkm;
use App\Services\MediaStorageService;
use App\Services\OrderService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PesananController extends Controller
{
    /**
     * Halaman Keranjang:
     * - Jika ada parameter ?menu=ID, otomatis tambahkan ke session keranjang.
     * - Membedakan menu paketan (kuantitas = 1, atur jam makan setiap menu)
     *   vs menu satuan (atur kuantitas porsi + jam makan).
     */
    public function keranjang(Request $request): View|RedirectResponse
    {
        $cart = session('cart', [
            'id_umkm' => null,
            'items'   => [],
        ]);

        if ($request->filled('menu')) {
            $menu = Menu::with(['umkm.user', 'jenisMenu'])->findOrFail($request->query('menu'));

            if (! $menu->status || ! $menu->umkm || ! $menu->umkm->isBukaDanAktif()) {
                $namaToko = $menu->umkm?->nama_vendor ?? 'Mitra';

                return redirect()
                    ->route('pelanggan.mitra')
                    ->with('error', "Maaf, toko {$namaToko} sedang tutup sehingga menu tidak dapat dipesan saat ini.");
            }

            $isCompanion = $request->boolean('companion');
            $idFlashSale = $request->query('fs');
            $flashSale = $idFlashSale ? Flashsale::find($idFlashSale) : null;

            // Jika keranjang berisi menu dari UMKM berbeda, reset keranjang agar 1 pesanan = 1 UMKM
            // Jika menambah item dadakan / Flash Sale dari luar keranjang Meal Plan, pastikan id_plan dibersihkan
            if (!empty($cart['id_umkm']) && (int) $cart['id_umkm'] !== (int) $menu->id_umkm) {
                $cart = [
                    'id_umkm' => $menu->id_umkm,
                    'items'   => [],
                ];
            } elseif (! $isCompanion && ($flashSale || ! empty($cart['id_plan']))) {
                $cart = [
                    'id_umkm' => $menu->id_umkm,
                    'items'   => [],
                ];
            }

            $cart['id_umkm'] = $menu->id_umkm;
            if (empty($cart['metode_pengiriman'])) {
                $cart['metode_pengiriman'] = 'Diantar';
            }
            if (empty($cart['id_plan']) && empty($cart['opsi_waktu_dadakan'])) {
                $cart['opsi_waktu_dadakan'] = 'sekarang';
                $cart['jam_dadakan'] = now('Asia/Jakarta')->format('H:i');
            }

            // Tentukan apakah menu ini adalah menu paketan
            $isPaket = !is_null($menu->jenis_menu)
                || str_contains(strtolower($menu->nama_makanan), 'paket')
                || str_contains(strtolower($menu->nama_makanan), 'box')
                || str_contains(strtolower($menu->nama_makanan), 'plan');

            $hargaSatuan = $flashSale ? (float) $flashSale->harga_diskon : (float) $menu->harga_normal;

            // Cek apakah item yang sama sudah ada di keranjang
            $existingIndex = null;
            foreach ($cart['items'] as $idx => $item) {
                if ((int) $item['id_menu'] === (int) $menu->id_menu && ($item['id_flash_sale'] ?? null) == $idFlashSale) {
                    $existingIndex = $idx;
                    break;
                }
            }

            if ($existingIndex !== null) {
                if (!$isPaket) {
                    $cart['items'][$existingIndex]['kuantitas'] += 1;
                }
            } else {
                $cart['items'][] = [
                    'id_menu'       => $menu->id_menu,
                    'id_flash_sale' => $flashSale?->id_flash_sale,
                    'nama_makanan'  => $menu->nama_makanan,
                    'jenis_nama'    => $menu->jenisMenu?->nama ?? ($isPaket ? 'Menu Paketan' : 'Menu Satuan'),
                    'is_paket'      => $isPaket,
                    'harga_satuan'  => $hargaSatuan,
                    'stok_maks'     => $flashSale ? $flashSale->stok_sisa : $menu->stok_harian,
                    'kuantitas'     => 1,
                    'waktu'         => ! empty($cart['id_plan'])
                        ? ($isPaket ? '08:00' : '12:00')
                        : ($cart['jam_dadakan'] ?? now('Asia/Jakarta')->format('H:i')),
                ];

                // Jika menu paketan dan baru 1 menu di keranjang, sertakan menu pendamping dari UMKM yang sama sebagai Menu 2
                if ($isPaket && count($cart['items']) === 1) {
                    $companion = Menu::where('id_umkm', $menu->id_umkm)
                        ->where('id_menu', '!=', $menu->id_menu)
                        ->where('stok_harian', '>', 0)
                        ->first();

                    if ($companion) {
                        $cart['items'][] = [
                            'id_menu'       => $companion->id_menu,
                            'id_flash_sale' => null,
                            'nama_makanan'  => $companion->nama_makanan,
                            'jenis_nama'    => $companion->jenisMenu?->nama ?? 'Menu Pendamping Paket',
                            'is_paket'      => true,
                            'harga_satuan'  => (float) $companion->harga_normal,
                            'stok_maks'     => $companion->stok_harian,
                            'kuantitas'     => 1,
                            'waktu'         => '17:00', // Menu 2 paket default jam 17:00 (5 sore)
                        ];
                    }
                }
            }

            session(['cart' => $cart]);
            session()->save();

            // Redirect bersih tanpa query string
            return redirect()->route('pelanggan.keranjang');
        }

        $umkm = !empty($cart['id_umkm']) ? Umkm::with('user')->find($cart['id_umkm']) : null;
        if ($umkm && ! $umkm->isBukaDanAktif()) {
            session()->forget('cart');

            return redirect()
                ->route('pelanggan.mitra')
                ->with('error', "Maaf, toko {$umkm->nama_vendor} sedang tutup sehingga pesanan dari keranjang tidak dapat diproses saat ini.");
        }

        $menuLainUmkm = $umkm
            ? Menu::with('jenisMenu')->where('id_umkm', $umkm->id_umkm)->where('status', true)->where('stok_harian', '>', 0)->get()
            : collect();

        return view('pelanggan.keranjang', compact('cart', 'umkm', 'menuLainUmkm'));
    }

    /**
     * Menyimpan perubahan kuantitas, metode pengiriman, & jam/jadwal dari halaman Menu Mitra atau Keranjang.
     */
    public function updateKeranjang(Request $request): RedirectResponse|JsonResponse
    {
        if ($request->boolean('sync_from_menu')) {
            $idUmkm = (int) $request->input('id_umkm', 0);
            $umkm = Umkm::with('user')->where('id_umkm', $idUmkm)->terverifikasi()->first();

            if (! $umkm || ! $umkm->isBukaDanAktif()) {
                $namaToko = $umkm?->nama_vendor ?? 'Mitra';

                return redirect()
                    ->route('pelanggan.mitra')
                    ->with('error', "Maaf, toko {$namaToko} sedang tutup atau ditangguhkan sehingga pesanan tidak dapat diproses saat ini.");
            }

            $rawQuantities = (array) $request->input('menu_quantities', []);
            $selectedIds = collect($rawQuantities)
                ->filter(fn ($qty): bool => (int) $qty > 0)
                ->keys()
                ->map(fn ($id): int => (int) $id)
                ->values();

            if ($selectedIds->isEmpty()) {
                return redirect()
                    ->route('pelanggan.menu', ['id_umkm' => $idUmkm])
                    ->with('error', 'Silakan pilih minimal 1 menu terlebih dahulu.');
            }

            $menus = Menu::with('jenisMenu')
                ->where('id_umkm', $idUmkm)
                ->where('status', true)
                ->where('stok_harian', '>', 0)
                ->whereIn('id_menu', $selectedIds)
                ->get()
                ->keyBy('id_menu');

            $existingCart = session('cart', []);
            $sameManualUmkm = (int) ($existingCart['id_umkm'] ?? 0) === $idUmkm && empty($existingCart['id_plan']);
            $existingWaktuByMenu = [];
            if ($sameManualUmkm && ! empty($existingCart['items'])) {
                foreach ($existingCart['items'] as $existingItem) {
                    if (empty($existingItem['id_flash_sale'])) {
                        $existingWaktuByMenu[(int) $existingItem['id_menu']] = $existingItem['waktu'] ?? null;
                    }
                }
            }

            $nowWib = now('Asia/Jakarta');
            $defaultJam = $sameManualUmkm
                ? ($existingCart['jam_dadakan'] ?? $nowWib->format('H:i'))
                : $nowWib->format('H:i');

            $items = [];
            foreach ($rawQuantities as $menuId => $rawQty) {
                $menuIdInt = (int) $menuId;
                $qtyInt = (int) $rawQty;
                if ($qtyInt <= 0 || ! $menus->has($menuIdInt)) {
                    continue;
                }

                $menu = $menus->get($menuIdInt);
                $qty = max(1, min((int) $menu->stok_harian, $qtyInt));
                $isPaket = ! is_null($menu->jenis_menu)
                    || str_contains(strtolower($menu->nama_makanan), 'paket')
                    || str_contains(strtolower($menu->nama_makanan), 'box')
                    || str_contains(strtolower($menu->nama_makanan), 'plan');

                $items[] = [
                    'id_menu'       => $menu->id_menu,
                    'id_flash_sale' => null,
                    'nama_makanan'  => $menu->nama_makanan,
                    'jenis_nama'    => $menu->jenisMenu?->nama ?? ($isPaket ? 'Menu Paketan' : 'Menu Satuan'),
                    'is_paket'      => $isPaket,
                    'harga_satuan'  => (float) $menu->harga_normal,
                    'stok_maks'     => (int) $menu->stok_harian,
                    'kuantitas'     => $isPaket ? 1 : $qty,
                    'waktu'         => $existingWaktuByMenu[$menu->id_menu] ?? $defaultJam,
                ];
            }

            if (empty($items)) {
                return redirect()
                    ->route('pelanggan.menu', ['id_umkm' => $idUmkm])
                    ->with('error', 'Silakan pilih minimal 1 menu yang masih tersedia.');
            }

            $cart = [
                'id_umkm'            => $idUmkm,
                'metode_pengiriman'  => $sameManualUmkm ? ($existingCart['metode_pengiriman'] ?? 'Diantar') : 'Diantar',
                'opsi_waktu_dadakan' => $sameManualUmkm ? ($existingCart['opsi_waktu_dadakan'] ?? 'sekarang') : 'sekarang',
                'jam_dadakan'        => $defaultJam,
                'tgl_mulai'          => $nowWib->toDateString(),
                'tgl_selesai'        => null,
                'items'              => $items,
            ];

            session(['cart' => $cart]);
            session()->save();

            return redirect()->route('pelanggan.keranjang');
        }

        if ($request->expectsJson() || $request->has('id_menu')) {
            $idMenu = (int) $request->input('id_menu', 0);
            $requestedQty = max(0, (int) $request->input('qty', 0));
            $menu = Menu::with(['umkm.user', 'jenisMenu'])->find($idMenu);

            if (! $menu) {
                return response()->json([
                    'success' => false,
                    'message' => 'Menu tidak ditemukan.',
                ], 404);
            }

            if (! $menu->status || ! $menu->umkm || ! $menu->umkm->isBukaDanAktif()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Maaf, toko sedang tutup dan tidak menerima pesanan saat ini.',
                ], 422);
            }

            $cart = session('cart', [
                'id_umkm' => null,
                'items' => [],
            ]);

            if ((! empty($cart['id_umkm']) && (int) $cart['id_umkm'] !== (int) $menu->id_umkm) || ! empty($cart['id_plan'])) {
                $cart = [
                    'id_umkm' => $menu->id_umkm,
                    'items' => [],
                ];
            }

            $cart['id_umkm'] = $menu->id_umkm;
            if (empty($cart['metode_pengiriman'])) {
                $cart['metode_pengiriman'] = 'Diantar';
            }
            if (empty($cart['opsi_waktu_dadakan'])) {
                $cart['opsi_waktu_dadakan'] = 'sekarang';
            }
            if (empty($cart['jam_dadakan'])) {
                $cart['jam_dadakan'] = now('Asia/Jakarta')->format('H:i');
            }

            $qty = min((int) $menu->stok_harian, $requestedQty);

            $existingIndex = null;
            foreach ($cart['items'] as $idx => $item) {
                if ((int) $item['id_menu'] === (int) $menu->id_menu && empty($item['id_flash_sale'])) {
                    $existingIndex = $idx;
                    break;
                }
            }

            $isPaket = ! is_null($menu->jenis_menu)
                || str_contains(strtolower($menu->nama_makanan), 'paket')
                || str_contains(strtolower($menu->nama_makanan), 'box')
                || str_contains(strtolower($menu->nama_makanan), 'plan');

            if ($qty === 0) {
                if ($existingIndex !== null) {
                    unset($cart['items'][$existingIndex]);
                    $cart['items'] = array_values($cart['items']);
                }
                if (empty($cart['items'])) {
                    $cart['id_umkm'] = null;
                }
            } elseif ($existingIndex !== null) {
                $cart['items'][$existingIndex]['kuantitas'] = $qty;
                $cart['items'][$existingIndex]['stok_maks'] = (int) $menu->stok_harian;
            } else {
                $cart['items'][] = [
                    'id_menu' => $menu->id_menu,
                    'id_flash_sale' => null,
                    'nama_makanan' => $menu->nama_makanan,
                    'jenis_nama' => $menu->jenisMenu?->nama ?? ($isPaket ? 'Menu Paketan' : 'Menu Satuan'),
                    'is_paket' => $isPaket,
                    'harga_satuan' => (float) $menu->harga_normal,
                    'stok_maks' => (int) $menu->stok_harian,
                    'kuantitas' => $qty,
                    'waktu' => $cart['jam_dadakan'],
                ];
            }

            session(['cart' => $cart]);
            session()->save();

            $totalPorsi = 0;
            $subtotal = 0;
            foreach ($cart['items'] as $item) {
                $itemQty = (int) ($item['kuantitas'] ?? 0);
                $itemHarga = (float) ($item['harga_satuan'] ?? 0);
                $totalPorsi += $itemQty;
                $subtotal += $itemQty * $itemHarga;
            }

            return response()->json([
                'success' => true,
                'total_porsi' => $totalPorsi,
                'subtotal' => (int) $subtotal,
            ]);
        }

        $cart = session('cart');

        if (empty($cart['items'])) {
            return redirect()->route('pelanggan.beranda')->with('error', 'Keranjang Anda masih kosong.');
        }

        $cartUmkm = ! empty($cart['id_umkm']) ? Umkm::with('user')->find($cart['id_umkm']) : null;
        if ($cartUmkm && ! $cartUmkm->isBukaDanAktif()) {
            session()->forget('cart');

            return redirect()
                ->route('pelanggan.mitra')
                ->with('error', "Maaf, toko {$cartUmkm->nama_vendor} sedang tutup sehingga pesanan tidak dapat diproses saat ini.");
        }

        $isMealPlanCart = ! empty($cart['id_plan']);

        $rules = [
            'metode_pengiriman' => 'required|string|in:Diantar,Ambil Sendiri,Antar Kurir,Ambil di Warung',
        ];
        if ($isMealPlanCart) {
            $rules['tgl_mulai'] = 'required|date';
            $rules['tgl_selesai'] = 'nullable|date|after_or_equal:tgl_mulai';
        } else {
            $rules['opsi_waktu_dadakan'] = 'nullable|string|in:sekarang,2_jam,3_jam,custom';
            $rules['jam_dadakan'] = 'nullable|date_format:H:i';
        }

        $validated = $request->validate($rules, [
            'metode_pengiriman.required' => 'Silakan pilih opsi pengiriman (Diantar atau Ambil Sendiri).',
            'metode_pengiriman.in'       => 'Opsi metode pengiriman tidak valid.',
            'tgl_mulai.required'         => 'Tanggal mulai Meal Plan wajib diisi.',
            'tgl_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'jam_dadakan.date_format'    => 'Format jam pesanan tidak valid (HH:MM).',
        ]);

        $nowWib = now('Asia/Jakarta');
        $metodePengiriman = $validated['metode_pengiriman'];
        if ($metodePengiriman === 'Antar Kurir') {
            $metodePengiriman = 'Diantar';
        } elseif ($metodePengiriman === 'Ambil di Warung') {
            $metodePengiriman = 'Ambil Sendiri';
        }

        $cart['metode_pengiriman'] = $metodePengiriman;

        $itemsInput = $request->input('items', []);

        if ($isMealPlanCart) {
            $tomorrow = $nowWib->copy()->addDay()->toDateString();
            $tglMulai = Carbon::parse($validated['tgl_mulai'])->toDateString();
            if ($tglMulai < $tomorrow) {
                return back()->withInput()->with('error', 'Pemesanan dari Meal Plan hanya dapat dijadwalkan minimal untuk esok hari (H+1).');
            }

            $cart['tgl_mulai'] = $tglMulai;
            $cart['tgl_selesai'] = ! empty($validated['tgl_selesai'])
                ? Carbon::parse($validated['tgl_selesai'])->toDateString()
                : null;
            unset($cart['opsi_waktu_dadakan'], $cart['jam_dadakan']);

            foreach ($cart['items'] as $index => &$item) {
                if (isset($itemsInput[$index])) {
                    if ($item['is_paket']) {
                        $item['kuantitas'] = 1;
                    } else {
                        $qty = max(1, min((int) $item['stok_maks'], (int) ($itemsInput[$index]['kuantitas'] ?? 1)));
                        $item['kuantitas'] = $qty;
                    }
                    $item['waktu'] = $itemsInput[$index]['waktu'] ?? '12:00';
                }
            }
            unset($item);
        } else {
            // Pesanan manual / dadakan / Flash Sale: dikerjakan hari ini, tanpa tgl_mulai & tgl_selesai pilihan
            $opsiWaktu = (string) ($validated['opsi_waktu_dadakan'] ?? 'sekarang');
            $resolvedJam = match ($opsiWaktu) {
                '2_jam' => $nowWib->copy()->addHours(2)->format('H:i'),
                '3_jam' => $nowWib->copy()->addHours(3)->format('H:i'),
                'custom' => $validated['jam_dadakan'] ?? $nowWib->format('H:i'),
                default => $nowWib->format('H:i'),
            };

            $cart['tgl_mulai'] = $nowWib->toDateString();
            $cart['tgl_selesai'] = null;
            $cart['opsi_waktu_dadakan'] = $opsiWaktu;
            $cart['jam_dadakan'] = $resolvedJam;

            foreach ($cart['items'] as $index => &$item) {
                if (isset($itemsInput[$index])) {
                    if ($item['is_paket']) {
                        $item['kuantitas'] = 1;
                    } else {
                        $qty = max(1, min((int) $item['stok_maks'], (int) ($itemsInput[$index]['kuantitas'] ?? 1)));
                        $item['kuantitas'] = $qty;
                    }
                }
                $item['waktu'] = $itemsInput[$index]['waktu'] ?? $resolvedJam;
            }
            unset($item);
        }

        session(['cart' => $cart]);
        session()->save();

        return redirect()->route('pelanggan.checkout');
    }

    /**
     * Menghapus 1 item dari keranjang.
     */
    public function hapusItemKeranjang(int $index): RedirectResponse
    {
        $cart = session('cart');

        if (isset($cart['items'][$index])) {
            unset($cart['items'][$index]);
            $cart['items'] = array_values($cart['items']);

            if (empty($cart['items'])) {
                session()->forget('cart');
            } else {
                session(['cart' => $cart]);
            }
        }

        return redirect()->route('pelanggan.keranjang')->with('deleted', 'Item dihapus dari keranjang.');
    }

    /**
     * Halaman Pembayaran / Checkout.
     */
    public function checkoutPage(): View|RedirectResponse
    {
        $cart = session('cart');

        if (empty($cart['items'])) {
            return redirect()->route('pelanggan.beranda')->with('error', 'Silakan pilih menu terlebih dahulu.');
        }

        $umkm = Umkm::with('user')->findOrFail($cart['id_umkm']);

        if (! $umkm->isBukaDanAktif()) {
            session()->forget('cart');

            return redirect()
                ->route('pelanggan.mitra')
                ->with('error', "Maaf, toko {$umkm->nama_vendor} sedang tutup dan tidak dapat menerima pesanan saat ini.");
        }

        $subtotalMenu = collect($cart['items'])->sum(function ($item): float {
            return (float) $item['harga_satuan'] * (int) $item['kuantitas'];
        });
        $biayaAdmin = round($subtotalMenu * 0.05);
        $totalHarga = $subtotalMenu + $biayaAdmin;

        // Pembayaran dikelola terpusat oleh Plan2Eat
        $metodePembayaranUmkm = ['QRIS', 'Transfer Bank', 'Tunai'];

        return view('pelanggan.pembayaran', compact('cart', 'umkm', 'subtotalMenu', 'biayaAdmin', 'totalHarga', 'metodePembayaranUmkm'));
    }

    /**
     * Memproses penyimpanan pesanan & detail pesanan ke database via OrderService.
     */
    public function store(Request $request, OrderService $orderService): RedirectResponse
    {
        $validated = $request->validate([
            'id_umkm'               => 'required|exists:umkm,id_umkm',
            'id_plan'               => 'nullable|exists:meal_plan,id_plan',
            'metode_pembayaran'     => 'required|string',
            'metode_pengiriman'     => 'required|string',
            'jadwal_pengiriman'     => 'nullable|string',
            'tgl_mulai'             => 'nullable|string',
            'tgl_selesai'           => 'nullable|string',
            'items'                 => 'required|array|min:1',
            'items.*.id_menu'       => 'required|exists:menu,id_menu',
            'items.*.id_flash_sale' => 'nullable|exists:flash_sale,id_flash_sale',
            'items.*.kuantitas'     => 'required|integer|min:1',
            'items.*.waktu'         => 'nullable|string',
            'catatan'               => 'nullable|string|max:500',
            'status_pesanan'        => 'nullable|string',
        ]);

        try {
            if (! empty($validated['id_plan'])) {
                $tomorrow = now('Asia/Jakarta')->addDay()->toDateString();
                $tglMulaiCheck = ! empty($validated['tgl_mulai'])
                    ? Carbon::parse($validated['tgl_mulai'])->toDateString()
                    : now('Asia/Jakarta')->toDateString();
                $jadwalCheck = ! empty($validated['jadwal_pengiriman'])
                    ? Carbon::parse($validated['jadwal_pengiriman'])->toDateString()
                    : $tglMulaiCheck;

                if ($tglMulaiCheck < $tomorrow || $jadwalCheck < $tomorrow) {
                    return back()->with('error', 'Pemesanan dari Meal Plan hanya dapat dijadwalkan minimal untuk esok hari (H+1).');
                }
            } else {
                // Pesanan manual / dadakan / Flash Sale selalu diproses untuk hari ini
                $nowWib = now('Asia/Jakarta');
                $validated['tgl_mulai'] = $nowWib->toDateString();
                $validated['tgl_selesai'] = null;
                if (empty($validated['jadwal_pengiriman'])) {
                    $cart = session('cart', []);
                    $opsiWaktu = (string) ($cart['opsi_waktu_dadakan'] ?? 'sekarang');
                    $jadwalCarbon = match ($opsiWaktu) {
                        '2_jam' => $nowWib->copy()->addHours(2),
                        '3_jam' => $nowWib->copy()->addHours(3),
                        'custom' => ! empty($cart['jam_dadakan'])
                            ? Carbon::parse($nowWib->toDateString() . ' ' . $cart['jam_dadakan'], 'Asia/Jakarta')
                            : $nowWib->copy(),
                        default => $nowWib->copy(),
                    };
                    $validated['jadwal_pengiriman'] = $jadwalCarbon->format('Y-m-d H:i:s');
                }
            }

            // Karena pembayaran disimulasikan lunas setelah jeda 5 detik, status di-set ke 'persiapan'
            $validated['status_pesanan'] = 'persiapan';

            $userId = Auth::id() ?? 2;
            $pesanan = $orderService->buatPesanan($userId, $validated);

            // Kosongkan keranjang setelah pesanan berhasil dibuat
            session()->forget('cart');

            return redirect()
                ->route('pelanggan.pesanan-detail', $pesanan->id_pesanan)
                ->with('success', 'Pesanan berhasil dibuat! Pembayaran Anda telah terverifikasi lunas.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Halaman Detail Pesanan (konfirmasi akhir setelah bayar).
     */
    public function show(int|string $id_pesanan): View
    {
        $userId = Auth::id();

        $query = Pesanan::with(['umkm', 'detailPesanan.menu', 'detailPesanan.flashSale'])
            ->where('id_pesanan', $id_pesanan);

        if ($userId) {
            $query->where('id_user', $userId);
        }

        $pesanan = $query->firstOrFail();

        return view('pelanggan.detail_pesanan', compact('pesanan'));
    }

    /**
     * Menampilkan daftar pesanan masuk, pengajuan pembatalan, dan histori pesanan UMKM.
     */
    public function pesananMasuk(): View
    {
        $idUser = Auth::id();
        $umkm = $idUser ? Umkm::where('id_user', $idUser)->first() : null;

        if (! $umkm) {
            $umkm = Umkm::first();
        }

        $activeQuery = Pesanan::with(['user.profilKesehatan', 'detailPesanan.menu'])
            ->whereIn('status_pesanan', ['persiapan', 'masak', 'siap diambil'])
            ->orderBy('id_pesanan', 'desc');

        if ($umkm) {
            $activeQuery->where('id_umkm', $umkm->id_umkm);
        }

        $activeOrders = $activeQuery->get();

        $pesanan = $activeOrders->map(function (Pesanan $order): array {
            $jadwal = $order->jadwal_pengiriman
                ? Carbon::parse($order->jadwal_pengiriman)->timezone('Asia/Jakarta')->translatedFormat('d M, H:i') . ' WIB'
                : ($order->tgl_mulai ? Carbon::parse($order->tgl_mulai)->timezone('Asia/Jakarta')->translatedFormat('d M Y') : '-');

            return [
                'id_pesanan'        => $order->id_pesanan,
                'status_pesanan'    => strtolower((string) $order->status_pesanan),
                'nama_pelanggan'    => $order->user->nama_lengkap ?? 'Pelanggan',
                'lokasi'            => $order->metode_pengiriman ?? '-',
                'jadwal'            => $jadwal,
                'metode_pembayaran' => strtoupper((string) ($order->metode_pembayaran ?? '-')),
                'total_pembayaran'  => (float) ($order->total_pembayaran ?? 0),
                'catatan'           => $order->getDisplayNote(),
                'preferensi'        => $order->user?->profilKesehatan?->getPreferenceBadges() ?? [],
                'is_pending_cancel' => $order->isPendingCancellation(),
                'alasan_pembatalan' => $order->getEffectiveCancellationReason(),
                'items'             => $order->detailPesanan->map(fn ($detail): array => [
                    'kuantitas' => $detail->kuantitas,
                    'nama'      => $detail->menu->nama_makanan ?? 'Menu Katering',
                    'waktu'     => $detail->waktu ? substr((string) $detail->waktu, 0, 5) : null,
                ])->values()->all(),
            ];
        });

        $cancellationRequests = $activeOrders
            ->filter(fn (Pesanan $order): bool => $order->isPendingCancellation())
            ->map(function (Pesanan $order): array {
                $firstDetail = $order->detailPesanan->first();
                $menuName = $firstDetail?->menu?->nama_makanan ?? 'Menu Katering';
                $extraCount = max(0, $order->detailPesanan->count() - 1);
                if ($extraCount > 0) {
                    $menuName .= " (+{$extraCount} menu lainnya)";
                }

                return [
                    'id_pesanan'        => $order->id_pesanan,
                    'nama_pelanggan'    => $order->user->nama_lengkap ?? 'Pelanggan',
                    'menu_summary'      => $menuName,
                    'total_pembayaran'  => (float) ($order->total_pembayaran ?? 0),
                    'alasan_pembatalan' => $order->getEffectiveCancellationReason() ?: 'Dibatalkan oleh pelanggan',
                    'tgl_mulai'         => $order->tgl_mulai
                        ? Carbon::parse($order->tgl_mulai)->locale('id')->translatedFormat('d M Y')
                        : '-',
                ];
            })
            ->values();

        $historyQuery = Pesanan::with(['user', 'detailPesanan.menu', 'ulasan'])
            ->whereIn('status_pesanan', ['selesai', 'dibatalkan'])
            ->orderBy('id_pesanan', 'desc');

        if ($umkm) {
            $historyQuery->where('id_umkm', $umkm->id_umkm);
        }

        $riwayatPesanan = $historyQuery->get()->map(function (Pesanan $order): array {
            $firstDetail = $order->detailPesanan->first();
            $menuSummary = $firstDetail?->menu?->nama_makanan ?? 'Menu Katering';
            $extraCount = max(0, $order->detailPesanan->count() - 1);
            if ($extraCount > 0) {
                $menuSummary .= " (+{$extraCount} menu lainnya)";
            }

            $jadwal = $order->jadwal_pengiriman
                ? Carbon::parse($order->jadwal_pengiriman)->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB'
                : ($order->tgl_mulai ? Carbon::parse($order->tgl_mulai)->locale('id')->translatedFormat('d M Y') : '-');

            $tanggal = $order->waktu_pembayaran
                ? Carbon::parse($order->waktu_pembayaran)->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y')
                : ($order->tgl_mulai ? Carbon::parse($order->tgl_mulai)->locale('id')->translatedFormat('d M Y') : '-');

            $ulasan = $order->ulasan;

            return [
                'id_pesanan'        => $order->id_pesanan,
                'menu_summary'      => $menuSummary,
                'nama_pelanggan'    => $order->user->nama_lengkap ?? 'Pelanggan',
                'email_pelanggan'   => $order->user->email ?? '-',
                'tanggal'           => $tanggal,
                'jadwal'            => $jadwal,
                'total_pembayaran'  => (float) ($order->total_pembayaran ?? 0),
                'status_pesanan'    => strtolower((string) $order->status_pesanan),
                'metode_pengiriman' => $order->metode_pengiriman ?? '-',
                'metode_pembayaran' => strtoupper((string) ($order->metode_pembayaran ?? '-')),
                'catatan'           => $order->getDisplayNote(),
                'alasan_pembatalan' => $order->getEffectiveCancellationReason(),
                'rating'            => $ulasan?->rating ? (int) $ulasan->rating : null,
                'ulasan'            => $ulasan?->ulasan,
                'foto_ulasan'       => $ulasan?->foto_ulasan
                    ? MediaStorageService::resolveUrl($ulasan->foto_ulasan)
                    : null,
                'items'             => $order->detailPesanan->map(fn ($detail): array => [
                    'kuantitas' => (int) $detail->kuantitas,
                    'nama'      => $detail->menu->nama_makanan ?? 'Menu Katering',
                    'waktu'     => $detail->waktu ? substr((string) $detail->waktu, 0, 5) : null,
                ])->values()->all(),
            ];
        })->values();

        return view('umkm.manajemen_pesanan', compact('pesanan', 'cancellationRequests', 'riwayatPesanan'));
    }

    /**
     * Menampilkan detail pesanan masuk milik UMKM.
     */
    public function detailPesananMasuk(int|string $id_pesanan): JsonResponse|View
    {
        $idUser = Auth::id();
        $umkm = $idUser ? Umkm::where('id_user', $idUser)->first() : null;

        $query = Pesanan::with(['user', 'umkm', 'detailPesanan.menu', 'detailPesanan.flashSale'])
            ->where('id_pesanan', $id_pesanan);

        if ($umkm) {
            $query->where('id_umkm', $umkm->id_umkm);
        }

        $pesanan = $query->firstOrFail();

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'data' => $pesanan,
            ]);
        }

        return view('pelanggan.detail_pesanan', compact('pesanan'));
    }

    /**
     * Memperbarui status pesanan UMKM (persiapan -> masak -> siap diambil -> selesai).
     */
    public function updateStatus(Request $request, int|string $id_pesanan): JsonResponse|RedirectResponse
    {
        $request->validate([
            'status_pesanan' => 'required|string',
        ]);

        $rawStatus = strtolower(trim((string) $request->input('status_pesanan')));
        if ($rawStatus === 'diambil') {
            $rawStatus = 'siap diambil';
        }

        $allowedStatuses = ['persiapan', 'masak', 'siap diambil', 'dibatalkan'];
        if ($rawStatus === 'selesai') {
            $msg = 'Konfirmasi pesanan selesai dilakukan oleh pelanggan setelah pesanan diterima.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                ], 422);
            }

            return back()->with('error', $msg);
        }

        if (! in_array($rawStatus, $allowedStatuses, true)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Status pesanan tidak valid.',
                ], 422);
            }

            return back()->with('error', 'Status pesanan tidak valid.');
        }

        $idUser = Auth::id();
        $umkm = $idUser ? Umkm::where('id_user', $idUser)->first() : null;

        $query = Pesanan::where('id_pesanan', $id_pesanan);
        if ($umkm) {
            $query->where('id_umkm', $umkm->id_umkm);
        }

        $pesanan = $query->firstOrFail();

        if ($pesanan->isPendingCancellation() && $rawStatus !== 'dibatalkan') {
            $msg = 'Pesanan ini sedang diajukan pembatalan oleh pelanggan. Harap konfirmasi pembatalan terlebih dahulu.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                ], 422);
            }

            return back()->with('error', $msg);
        }

        $pesanan->update([
            'status_pesanan' => $rawStatus,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Status pesanan #{$pesanan->id_pesanan} diubah menjadi {$rawStatus}.",
                'status_pesanan' => $pesanan->status_pesanan,
            ]);
        }

        return redirect()
            ->route('umkm.pesanan')
            ->with('success', "Status pesanan #{$pesanan->id_pesanan} diubah menjadi {$rawStatus}.");
    }

    /**
     * Pelanggan mengonfirmasi bahwa pesanan berstatus 'siap diambil' sudah diterima dan selesai.
     */
    public function konfirmasiSelesai(int|string $id_pesanan): RedirectResponse
    {
        $userId = Auth::id();
        if (! $userId) {
            return redirect()->route('login_page');
        }

        $pesanan = Pesanan::where('id_user', $userId)
            ->where('id_pesanan', $id_pesanan)
            ->firstOrFail();

        if ($pesanan->isPendingCancellation()) {
            return back()->with('error', 'Pesanan ini sedang menunggu konfirmasi pembatalan dari UMKM.');
        }

        if (strtolower((string) $pesanan->status_pesanan) !== 'siap diambil') {
            return back()->with('error', 'Pesanan hanya dapat dikonfirmasi selesai setelah berstatus Siap Diambil.');
        }

        $pesanan->update([
            'status_pesanan' => 'selesai',
        ]);

        return redirect()
            ->back()
            ->with('success', "Pesanan #P2E-{$pesanan->id_pesanan} telah dikonfirmasi selesai dan masuk ke Riwayat Pesanan.");
    }

    /**
     * Halaman Langganan Pelanggan:
     * - Status pesanan aktif/hari ini/dibatalkan beserta aturan pembatalan
     * - Kalender rentang 7 hari (Senin - Minggu) beserta menu/meal plan per tanggal
     * - Riwayat pesanan pelanggan beserta status badge dan fitur "Pesan lagi"
     */
    public function langganan(): View
    {
        $userId = Auth::id();
        $nowWib = now('Asia/Jakarta');
        $today = $nowWib->copy()->startOfDay();
        $todayStr = $today->toDateString();
        $startOfWeek = $today->copy()->startOfWeek(Carbon::MONDAY);
        $endOfWeek = $startOfWeek->copy()->addDays(6); // Minggu
        $startRangeStr = $startOfWeek->toDateString();
        $endRangeStr = $endOfWeek->toDateString();

        $allOrders = Pesanan::with(['umkm', 'detailPesanan.menu', 'detailPesanan.flashSale'])
            ->where('id_user', $userId)
            ->orderBy('id_pesanan', 'desc')
            ->get();

        // Cari pesanan aktif hari ini atau yang terjadwal ke depan (tidak termasuk pesanan selesai atau dibatalkan)
        $upcomingOrTodayOrders = $allOrders->filter(function (Pesanan $order) use ($todayStr): bool {
            $statusLower = strtolower((string) $order->status_pesanan);
            if (in_array($statusLower, ['selesai', 'dibatalkan'], true)) {
                return false;
            }
            $mulai = $order->tgl_mulai ? Carbon::parse($order->tgl_mulai)->toDateString() : null;
            $selesai = $order->tgl_selesai ? Carbon::parse($order->tgl_selesai)->toDateString() : $mulai;

            return $selesai !== null && $selesai >= $todayStr;
        });

        $todayOrder = $upcomingOrTodayOrders->first(function (Pesanan $o) use ($todayStr): bool {
            $mulai = $o->tgl_mulai ? Carbon::parse($o->tgl_mulai)->toDateString() : null;

            return $mulai !== null && $mulai <= $todayStr;
        })
            ?? $upcomingOrTodayOrders->first();

        $umkmCancelledNotices = app(OrderService::class)->getUmkmCancelledNoticesForUser($userId);

        $subscriptionStatus = 'empty';
        $activeOrder = null;
        $cancelledOrder = null;

        if ($todayOrder) {
            $isMitraTutup = $todayOrder->umkm
                && ! $todayOrder->umkm->isBukaDanAktif();

            if ($isMitraTutup) {
                $subscriptionStatus = 'holiday';
            } else {
                $subscriptionStatus = 'active';
                $activeOrder = $this->buildCustomerOrderCardData($todayOrder, $nowWib, $todayStr);
            }
        } else {
            // Tampilkan card pembatalan jika baru dibatalkan via session ATAU dibatalkan langsung oleh UMKM
            $refundSession = session('refund_dialog');
            $recentCancelled = ! empty($refundSession['id_pesanan'])
                ? $allOrders->firstWhere('id_pesanan', $refundSession['id_pesanan'])
                : null;

            if ($recentCancelled) {
                $subscriptionStatus = 'cancelled';
                $firstDetail = $recentCancelled->detailPesanan->first();
                $firstMenu = $firstDetail?->menu;
                $extraCount = max(0, $recentCancelled->detailPesanan->count() - 1);
                $portionDetail = ($firstDetail?->kuantitas ?? 1) . 'x Porsi';
                if ($extraCount > 0) {
                    $portionDetail .= " (+{$extraCount} menu lainnya)";
                }

                $fotoUrl = Menu::resolveFotoUrl(
                    $firstMenu?->foto_menu,
                    'https://images.unsplash.com/photo-1512058564366-18510be2db19?auto=format&fit=crop&w=400&q=80'
                );

                $cancelledOrder = [
                    'id_pesanan'     => $recentCancelled->id_pesanan,
                    'mitra_name'     => $recentCancelled->umkm->nama_vendor ?? 'Mitra Plan2Eat',
                    'menu_name'      => $firstMenu?->nama_makanan ?? 'Menu Katering',
                    'portion_detail' => $portionDetail,
                    'image'          => $fotoUrl,
                    'total'          => (float) $recentCancelled->total_pembayaran,
                    'catatan'        => $recentCancelled->getEffectiveCancellationReason() ?: ($recentCancelled->catatan ?: 'Dibatalkan oleh pelanggan'),
                    'tgl_mulai'      => $recentCancelled->tgl_mulai
                        ? Carbon::parse($recentCancelled->tgl_mulai)->locale('id')->translatedFormat('d M Y')
                        : '-',
                    'detail_url'     => route('pelanggan.pesanan-detail', $recentCancelled->id_pesanan),
                ];
            } elseif (! empty($umkmCancelledNotices)) {
                $subscriptionStatus = 'cancelled';
                $cancelledOrder = $umkmCancelledNotices[0];
            }
        }

        // Ambil jadwal Meal Plan user dalam rentang Senin - Minggu
        $detailMealPlans = DetailMealPlan::with(['menu.umkm', 'mealPlan'])
            ->whereHas('mealPlan', function ($q) use ($userId): void {
                $q->where('id_user', $userId);
            })
            ->whereBetween('jadwal_makan', [$startRangeStr, $endRangeStr])
            ->get();

        // Susun data kalender 7 hari (Senin s/d Minggu pada minggu ini)
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $d = $startOfWeek->copy()->addDays($i);
            $dStr = $d->toDateString();
            $dayItems = [];
            $dayHasClosedMitra = false;

            // 1. Item dari Pesanan pada tanggal ini
            foreach ($allOrders as $ord) {
                if (strtolower((string) $ord->status_pesanan) === 'dibatalkan') {
                    continue;
                }
                $mulai = $ord->tgl_mulai ? Carbon::parse($ord->tgl_mulai)->toDateString() : null;
                $selesai = $ord->tgl_selesai ? Carbon::parse($ord->tgl_selesai)->toDateString() : $mulai;

                if ($mulai !== null && $mulai <= $dStr && $selesai >= $dStr) {
                    if ($ord->umkm && ! $ord->umkm->isBukaDanAktif()) {
                        $dayHasClosedMitra = true;
                    }
                    foreach ($ord->detailPesanan as $det) {
                        $jam = $det->waktu
                            ? substr((string) $det->waktu, 0, 5) . ' WIB'
                            : ($ord->jadwal_pengiriman ? Carbon::parse($ord->jadwal_pengiriman)->format('H:i') . ' WIB' : '-');

                        $dayItems[] = [
                            'source'    => 'Pesanan',
                            'menu_nama' => $det->menu->nama_makanan ?? 'Menu Katering',
                            'waktu'     => $jam,
                            'mitra'     => $ord->umkm->nama_vendor ?? 'Mitra Plan2Eat',
                            'kuantitas' => $det->kuantitas,
                        ];
                    }
                }
            }

            // 2. Item dari Meal Plan pada tanggal ini
            foreach ($detailMealPlans as $dmp) {
                if (Carbon::parse($dmp->jadwal_makan)->toDateString() === $dStr) {
                    $dayItems[] = [
                        'source'    => 'Meal Plan',
                        'menu_nama' => $dmp->menu->nama_makanan ?? 'Menu Meal Plan',
                        'waktu'     => $dmp->waktu_makan ?? '-',
                        'mitra'     => $dmp->menu?->umkm?->nama_vendor ?? ($dmp->mealPlan->judul_plan ?? 'Meal Plan'),
                        'kuantitas' => 1,
                    ];
                }
            }

            // Warna status kalender:
            // Hari sebelumnya: hijau jika ada jadwal, merah muda jika kosong; Hari ini: hijau/holiday; Hari berikutnya (besok+): abu-abu
            if ($d->lt($today)) {
                $state = ! empty($dayItems) ? 'completed' : 'missed';
            } elseif ($d->eq($today)) {
                $state = $dayHasClosedMitra ? 'holiday' : 'completed';
            } else {
                $state = 'upcoming';
            }

            $days[] = [
                'date'       => $d->format('j'),
                'full_date'  => $dStr,
                'label_date' => $d->translatedFormat('d M Y'),
                'day'        => $d->format('D'),
                'state'      => $state,
                'selected'   => $d->eq($today),
                'is_today'   => $d->eq($today),
                'is_holiday' => $dayHasClosedMitra,
                'items'      => $dayItems,
            ];
        }

        $riwayatPesanan = $allOrders;
        $riwayatCards = $allOrders->mapWithKeys(fn (Pesanan $ord): array => [
            $ord->id_pesanan => $this->buildCustomerOrderCardData($ord, $nowWib, $todayStr),
        ])->all();
        $userSaldo = (float) (Auth::user()?->saldo ?? 0);

        return view('pelanggan.langganan', compact(
            'subscriptionStatus',
            'activeOrder',
            'cancelledOrder',
            'umkmCancelledNotices',
            'days',
            'riwayatPesanan',
            'riwayatCards',
            'userSaldo'
        ));
    }

    /**
     * Menyusun struktur data kartu pesanan pelanggan untuk status aktif maupun modal Tinjau riwayat.
     *
     * @return array{
     *   id_pesanan: int|string,
     *   schedule_label: string,
     *   mitra_name: string,
     *   menu_name: string,
     *   portion_detail: string,
     *   badge_text: string,
     *   image: string,
     *   progress_step: int,
     *   progress_label: string,
     *   status_lower: string,
     *   is_pending_cancel: bool,
     *   cancel_reason: ?string,
     *   total_pembayaran: float,
     *   metode_pengiriman: string,
     *   detail_url: string,
     *   cancel_url: string,
     *   can_cancel: bool,
     *   cancel_disabled_reason: ?string,
     *   cancel_deadline_text: ?string
     * }
     */
    private function buildCustomerOrderCardData(Pesanan $order, Carbon $nowWib, string $todayStr): array
    {
        $firstDetail = $order->detailPesanan->first();
        $firstMenu = $firstDetail?->menu;

        $jamTiba = $firstDetail?->waktu
            ? substr((string) $firstDetail->waktu, 0, 5)
            : ($order->jadwal_pengiriman ? Carbon::parse($order->jadwal_pengiriman)->timezone('Asia/Jakarta')->format('H:i') : '12:00');

        $statusLower = strtolower((string) $order->status_pesanan);
        $isPendingCancel = $order->isPendingCancellation();

        $progressStep = match ($statusLower) {
            'masak' => 2,
            'siap diambil', 'selesai' => 3,
            'dibatalkan' => 0,
            default => 1,
        };
        $progressLabel = match (true) {
            $isPendingCancel => 'Menunggu Konfirmasi Pembatalan',
            $statusLower === 'menunggu pembayaran' => 'Menunggu Pembayaran',
            $statusLower === 'persiapan' => 'Sedang Disiapkan',
            $statusLower === 'masak' => 'Sedang Dimasak',
            $statusLower === 'siap diambil' => 'Siap Diambil',
            $statusLower === 'selesai' => 'Pesanan Selesai',
            $statusLower === 'dibatalkan' => 'Pesanan Dibatalkan',
            default => ucfirst($statusLower),
        };

        $fotoUrl = Menu::resolveFotoUrl(
            $firstMenu?->foto_menu,
            'https://images.unsplash.com/photo-1512058564366-18510be2db19?auto=format&fit=crop&w=400&q=80'
        );

        $extraCount = max(0, $order->detailPesanan->count() - 1);
        $portionDetail = ($firstDetail?->kuantitas ?? 1) . 'x Porsi';
        if ($extraCount > 0) {
            $portionDetail .= " (+{$extraCount} menu lainnya)";
        }

        $isMealPlanOrder = ! is_null($order->id_plan);
        $isFlashSaleOrder = $order->detailPesanan->contains(function ($detail): bool {
            return ! is_null($detail->id_flash_sale);
        });
        $paidAt = $order->waktu_pembayaran ?? $order->tgl_mulai;
        $cancelDeadline = $paidAt
            ? Carbon::parse($paidAt)->timezone('Asia/Jakarta')->addHours(6)
            : null;
        $within6Hours = $cancelDeadline ? $nowWib->lte($cancelDeadline) : false;
        $isFinalStatus = in_array($statusLower, ['selesai', 'dibatalkan'], true);

        $canCancel = $isMealPlanOrder && ! $isFlashSaleOrder && ! $isFinalStatus && ! $isPendingCancel && $within6Hours;
        $cancelDisabledReason = null;
        if ($isPendingCancel) {
            $cancelDisabledReason = 'Pengajuan pembatalan sedang menunggu konfirmasi UMKM.';
        } elseif (! $isMealPlanOrder || $isFlashSaleOrder) {
            $cancelDisabledReason = 'Pesanan dadakan (Flash Sale / pemesanan biasa) tidak dapat dibatalkan.';
        } elseif ($statusLower === 'dibatalkan') {
            $cancelDisabledReason = 'Pesanan ini sudah dibatalkan.';
        } elseif ($isFinalStatus) {
            $cancelDisabledReason = 'Pesanan yang sudah selesai tidak dapat dibatalkan.';
        } elseif (! $within6Hours) {
            $cancelDisabledReason = 'Batas waktu pembatalan (6 jam setelah pembayaran) telah berakhir.';
        }

        $mulaiDate = $order->tgl_mulai ? Carbon::parse($order->tgl_mulai)->toDateString() : $todayStr;
        $scheduleDatePrefix = $mulaiDate === $todayStr
            ? 'Hari Ini'
            : Carbon::parse($mulaiDate)->locale('id')->translatedFormat('d M Y');

        return [
            'id_pesanan'             => $order->id_pesanan,
            'schedule_label'         => "{$scheduleDatePrefix} • Tiba {$jamTiba} WIB",
            'mitra_name'             => $order->umkm->nama_vendor ?? 'Mitra Plan2Eat',
            'menu_name'              => $firstMenu?->nama_makanan ?? 'Menu Katering',
            'portion_detail'         => $portionDetail,
            'badge_text'             => $isMealPlanOrder ? 'Pesanan Meal Plan' : ($isFlashSaleOrder ? 'Flash Sale' : 'Pesanan Hari Ini'),
            'image'                  => $fotoUrl,
            'progress_step'          => $progressStep,
            'progress_label'         => $progressLabel,
            'status_lower'           => $statusLower,
            'is_pending_cancel'      => $isPendingCancel,
            'cancel_reason'          => $order->getEffectiveCancellationReason(),
            'total_pembayaran'       => (float) $order->total_pembayaran,
            'metode_pengiriman'      => (string) ($order->metode_pengiriman ?? 'Diambil'),
            'detail_url'             => route('pelanggan.pesanan-detail', $order->id_pesanan),
            'cancel_url'             => route('pelanggan.pesanan-batal', $order->id_pesanan),
            'complete_url'           => route('pelanggan.pesanan-selesai', $order->id_pesanan),
            'can_confirm_complete'   => ($statusLower === 'siap diambil' && ! $isPendingCancel),
            'can_cancel'             => $canCancel,
            'cancel_disabled_reason' => $cancelDisabledReason,
            'cancel_deadline_text'   => $canCancel && $cancelDeadline
                ? 'Dapat dibatalkan s/d ' . $cancelDeadline->format('d M Y, H:i') . ' WIB'
                : null,
        ];
    }

    /**
     * Memasukkan menu dari Meal Plan ke keranjang dengan aturan jadwal minimal esok hari (H+1).
     */
    public function checkoutMealPlan(int|string $id_plan): RedirectResponse
    {
        $mealPlan = MealPlan::with(['detailMealPlan.menu.umkm', 'detailMealPlan.menu.jenisMenu'])
            ->where('id_user', Auth::id())
            ->where('id_plan', $id_plan)
            ->firstOrFail();

        if ($mealPlan->detailMealPlan->isEmpty()) {
            return redirect()
                ->route('pelanggan.meal_plan')
                ->with('error', 'Meal Plan ini belum memiliki jadwal menu makanan.');
        }

        $tomorrow = now('Asia/Jakarta')->addDay()->toDateString();

        $validDetails = $mealPlan->detailMealPlan->filter(function ($detail) use ($tomorrow): bool {
            $jadwal = $detail->jadwal_makan ? Carbon::parse($detail->jadwal_makan)->toDateString() : null;

            return $detail->menu && $detail->menu->stok_harian > 0 && $jadwal !== null && $jadwal >= $tomorrow;
        });

        if ($validDetails->isEmpty()) {
            return redirect()
                ->route('pelanggan.meal_plan')
                ->with('error', 'Pemesanan Meal Plan hanya dapat diproses untuk jadwal minimal esok hari (H+1) dengan stok tersedia.');
        }

        $umkmIds = $validDetails->map(fn ($d) => $d->menu->id_umkm)->unique()->values();
        if ($umkmIds->count() > 1) {
            return redirect()
                ->route('pelanggan.meal_plan')
                ->with('error', 'Saat ini 1 pemesanan hanya mendukung menu dari 1 Mitra UMKM yang sama.');
        }

        $mitraPlan = Umkm::with('user')->find($umkmIds->first());
        if (! $mitraPlan || ! $mitraPlan->isBukaDanAktif()) {
            $namaToko = $mitraPlan?->nama_vendor ?? 'Mitra';

            return redirect()
                ->route('pelanggan.meal_plan')
                ->with('error', "Maaf, toko {$namaToko} sedang tutup sehingga menu belum dapat dipesan saat ini.");
        }

        $earliestDate = $validDetails
            ->map(fn ($d) => Carbon::parse($d->jadwal_makan)->toDateString())
            ->min();
        $latestDate = $validDetails
            ->map(fn ($d) => Carbon::parse($d->jadwal_makan)->toDateString())
            ->max();

        $items = [];
        foreach ($validDetails as $detail) {
            $menu = $detail->menu;
            $waktuLabel = strtolower((string) $detail->waktu_makan);
            $jam = match (true) {
                str_contains($waktuLabel, 'sarapan') => '08:00',
                str_contains($waktuLabel, 'siang') => '12:00',
                str_contains($waktuLabel, 'malam') => '18:00',
                str_contains($waktuLabel, 'cemilan') => '15:00',
                default => '12:00',
            };

            $items[] = [
                'id_menu'       => $menu->id_menu,
                'id_flash_sale' => null,
                'nama_makanan'  => $menu->nama_makanan,
                'jenis_nama'    => $menu->jenisMenu?->nama ?? 'Menu Meal Plan',
                'is_paket'      => false,
                'harga_satuan'  => (float) $menu->harga_normal,
                'stok_maks'     => (int) $menu->stok_harian,
                'kuantitas'     => 1,
                'waktu'         => $jam,
            ];
        }

        session([
            'cart' => [
                'id_umkm'     => $umkmIds->first(),
                'id_plan'     => $mealPlan->id_plan,
                'tgl_mulai'   => $earliestDate,
                'tgl_selesai' => $latestDate,
                'items'       => $items,
            ],
        ]);

        return redirect()
            ->route('pelanggan.keranjang')
            ->with('success', 'Menu dari Meal Plan berhasil disiapkan! Jadwal pengiriman minimal besok (H+1).');
    }

    /**
     * Memasukkan ulang item dari riwayat pesanan ke keranjang untuk dipesan lagi.
     */
    public function pesanLagi(int|string $id_pesanan): RedirectResponse
    {
        $pesanan = Pesanan::with(['umkm.user', 'detailPesanan.menu.jenisMenu'])
            ->where('id_user', Auth::id())
            ->where('id_pesanan', $id_pesanan)
            ->firstOrFail();

        if (! $pesanan->umkm || ! $pesanan->umkm->isBukaDanAktif()) {
            $namaToko = $pesanan->umkm?->nama_vendor ?? 'Mitra';

            return redirect()
                ->route('pelanggan.langganan')
                ->with('error', "Maaf, toko {$namaToko} sedang tutup sehingga menu belum dapat dipesan ulang saat ini.");
        }

        $cart = [
            'id_umkm' => $pesanan->id_umkm,
            'items'   => [],
        ];

        foreach ($pesanan->detailPesanan as $detail) {
            $menu = $detail->menu;
            if (! $menu || $menu->stok_harian <= 0) {
                continue;
            }

            $isPaket = ! is_null($menu->jenis_menu)
                || str_contains(strtolower($menu->nama_makanan), 'paket')
                || str_contains(strtolower($menu->nama_makanan), 'box')
                || str_contains(strtolower($menu->nama_makanan), 'plan');

            $cart['items'][] = [
                'id_menu'       => $menu->id_menu,
                'id_flash_sale' => null,
                'nama_makanan'  => $menu->nama_makanan,
                'jenis_nama'    => $menu->jenisMenu?->nama ?? ($isPaket ? 'Menu Paketan' : 'Menu Satuan'),
                'is_paket'      => $isPaket,
                'harga_satuan'  => (float) $menu->harga_normal,
                'stok_maks'     => $menu->stok_harian,
                'kuantitas'     => $isPaket ? 1 : max(1, min((int) $menu->stok_harian, (int) $detail->kuantitas)),
                'waktu'         => $detail->waktu ? substr((string) $detail->waktu, 0, 5) : '12:00',
            ];
        }

        if (empty($cart['items'])) {
            return redirect()
                ->route('pelanggan.langganan')
                ->with('error', 'Maaf, stok menu pada pesanan tersebut saat ini sedang kosong.');
        }

        session(['cart' => $cart]);

        return redirect()
            ->route('pelanggan.keranjang')
            ->with('success', 'Menu dari pesanan sebelumnya telah ditambahkan ke keranjang!');
    }
}
