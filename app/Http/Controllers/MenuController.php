<?php

namespace App\Http\Controllers;

use App\Models\JenisMenu;
use App\Models\Menu;
use App\Models\Umkm;
use App\Models\ProfilKesehatan;
use App\Models\Flashsale;
use App\Services\MediaStorageService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MenuController extends Controller
{
    /**
     * Menampilkan daftar menu milik UMKM dengan opsi filter jenis_menu dan pencarian.
     */
    public function index(Request $request): View
    {
        // 1. Identifikasi UMKM yang sedang login (fallback ke UMKM pertama jika belum login/dev mode)
        $idUser = Auth::id();
        $umkm = $idUser ? Umkm::where('id_user', $idUser)->first() : null;

        if (! $umkm) {
            $umkm = Umkm::first();
        }

        // 2. Query menu sesuai UMKM
        $query = Menu::with('jenisMenu');

        if ($umkm) {
            $query->where('id_umkm', $umkm->id_umkm);
        }

        // 3. Filter berdasarkan jenis_menu (ID atau nama)
        if ($request->filled('jenis_menu') && $request->query('jenis_menu') !== 'all') {
            $filter = $request->query('jenis_menu');
            if (is_numeric($filter)) {
                $query->where('jenis_menu', (int) $filter);
            } else {
                $query->whereHas('jenisMenu', function ($q) use ($filter): void {
                    $q->where('nama', $filter);
                });
            }
        }

        // 4. Filter pencarian nama / deskripsi makanan
        if ($request->filled('search')) {
            $search = trim($request->query('search'));
            $query->where(function ($q) use ($search): void {
                $q->where('nama_makanan', 'like', "%{$search}%")
                    ->orWhere('deskripsi_makanan', 'like', "%{$search}%");
            });
        }

        $menus = $query->orderBy('id_menu', 'desc')->get();

        // 5. Statistik ringkasan
        $total = $menus->count();
        $tersedia = $menus->filter(fn ($m): bool => (bool) ($m->status ?? true) && ($m->stok_harian ?? 0) > 0)->count();
        $habis = $total - $tersedia;

        // 6. Data Jenis Menu untuk opsi filter dan dropdown modal
        $jenisMenuList = JenisMenu::all();
        $kategoriList = $jenisMenuList->pluck('nama')->values();

        $kategoriCount = [];
        foreach ($jenisMenuList as $jm) {
            $kategoriCount[$jm->nama] = $menus->where('jenis_menu', $jm->id)->count();
        }

        // 7. URL Aksi untuk frontend
        $urlBeranda = Route::has('umkm.dashboard') ? route('umkm.dashboard') : url('/umkm/dashboard');
        $urlCreate = route('umkm.menu-create');
        $urlUpdate = route('umkm.menu-update', '__ID__');
        $urlDelete = route('umkm.menu-delete', '__ID__');
        $urlStok = route('umkm.menu-stok', '__ID__');
        $urlFlash = Route::has('umkm.flashsale-create') ? route('umkm.flashsale-create') : '#';

        $isUmkmSuspended = $umkm ? $umkm->isDitangguhkan() : false;
        $suspendedUntilText = $isUmkmSuspended
            ? $umkm->user?->getSuspendedUntilAt()?->locale('id')->translatedFormat('d M Y, H:i') . ' WIB'
            : null;
        $suspendReason = $umkm?->catatan;

        return view('umkm.manajemen_menu', compact(
            'umkm',
            'isUmkmSuspended',
            'suspendedUntilText',
            'suspendReason',
            'menus',
            'total',
            'tersedia',
            'habis',
            'jenisMenuList',
            'kategoriList',
            'kategoriCount',
            'urlBeranda',
            'urlCreate',
            'urlUpdate',
            'urlDelete',
            'urlStok',
            'urlFlash'
        ));
    }

    /**
     * Menyimpan menu baru ke dalam database.
     */
    public function store(Request $request): RedirectResponse
    {
        $idUser = Auth::id();
        $umkm = $idUser ? Umkm::where('id_user', $idUser)->first() : null;

        if (! $umkm) {
            $umkm = Umkm::first();
        }

        if (! $umkm) {
            return back()->with('error', 'Profil UMKM tidak ditemukan. Silakan lengkapi profil UMKM terlebih dahulu.');
        }

        if ($umkm->isDitangguhkan()) {
            $untilLabel = $umkm->user?->getSuspendedUntilAt()?->locale('id')->translatedFormat('d M Y, H:i') . ' WIB';

            return back()->with('error', "Akun UMKM Anda sedang ditangguhkan hingga {$untilLabel} sehingga tidak dapat menambah menu atau berjualan.");
        }

        $validated = $request->validate([
            'nama_makanan' => 'required|string|max:255',
            'deskripsi_makanan' => 'nullable|string',
            'harga_normal' => 'required|numeric|min:0',
            'stok_harian' => 'required|integer|min:0',
            'kandungan_kalori' => 'nullable|integer|min:0',
            'jenis_menu' => 'nullable|exists:jenis_menu,id',
            'status' => 'nullable|boolean',
            'foto_menu' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
        ]);

        if ($request->hasFile('foto_menu')) {
            $validated['foto_menu'] = $this->saveMenuPhoto($request->file('foto_menu'));
        }

        $validated['id_umkm'] = $umkm->id_umkm;
        $validated['status'] = $request->has('status') ? $request->boolean('status') : true;

        Menu::create($validated);

        return redirect()->route('umkm.menu')->with('success', 'Menu berhasil ditambahkan!');
    }

    /**
     * Memperbarui informasi data menu.
     */
    public function update(Request $request, int|string $id_menu): RedirectResponse
    {
        $idUser = Auth::id();
        $umkm = $idUser ? Umkm::where('id_user', $idUser)->first() : null;

        $query = Menu::where('id_menu', $id_menu);
        if ($umkm) {
            $query->where('id_umkm', $umkm->id_umkm);
        }

        $menu = $query->firstOrFail();

        $ownerUmkm = $umkm ?: $menu->umkm;
        if ($ownerUmkm && $ownerUmkm->isDitangguhkan()) {
            $untilLabel = $ownerUmkm->user?->getSuspendedUntilAt()?->locale('id')->translatedFormat('d M Y, H:i') . ' WIB';

            return back()->with('error', "Akun UMKM Anda sedang ditangguhkan hingga {$untilLabel} sehingga tidak dapat mengubah menu.");
        }

        $validated = $request->validate([
            'nama_makanan' => 'required|string|max:255',
            'deskripsi_makanan' => 'nullable|string',
            'harga_normal' => 'required|numeric|min:0',
            'stok_harian' => 'required|integer|min:0',
            'kandungan_kalori' => 'nullable|integer|min:0',
            'jenis_menu' => 'nullable|exists:jenis_menu,id',
            'status' => 'nullable|boolean',
            'foto_menu' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
        ]);

        if ($request->hasFile('foto_menu')) {
            $this->deleteMenuPhoto($menu->foto_menu);
            $validated['foto_menu'] = $this->saveMenuPhoto($request->file('foto_menu'));
        } else {
            unset($validated['foto_menu']);
        }

        if ($request->has('status')) {
            $validated['status'] = $request->boolean('status');
        }

        $menu->update($validated);

        return redirect()->route('umkm.menu')->with('success', 'Menu berhasil diperbarui!');
    }

    /**
     * Menghapus menu dari database beserta file fotonya jika ada.
     */
    public function destroy(int|string $id_menu): RedirectResponse
    {
        $idUser = Auth::id();
        $umkm = $idUser ? Umkm::where('id_user', $idUser)->first() : null;

        $query = Menu::where('id_menu', $id_menu);
        if ($umkm) {
            $query->where('id_umkm', $umkm->id_umkm);
        }

        $menu = $query->firstOrFail();

        $ownerUmkm = $umkm ?: $menu->umkm;
        if ($ownerUmkm && $ownerUmkm->isDitangguhkan()) {
            $untilLabel = $ownerUmkm->user?->getSuspendedUntilAt()?->locale('id')->translatedFormat('d M Y, H:i') . ' WIB';

            return back()->with('error', "Akun UMKM Anda sedang ditangguhkan hingga {$untilLabel} sehingga tidak dapat mengubah menu.");
        }

        $this->deleteMenuPhoto($menu->foto_menu);

        $menu->delete();

        return redirect()->route('umkm.menu')->with('deleted', 'Menu berhasil dihapus!');
    }

    /**
     * Menyimpan file foto menu ke Supabase Storage (jika terkonfigurasi) atau folder public/menu.
     */
    private function saveMenuPhoto(UploadedFile $file): string
    {
        return app(MediaStorageService::class)->upload($file, 'menu_images', 'menu');
    }

    /**
     * Menghapus file foto menu lama dari Supabase Storage, public/menu, atau storage publik.
     */
    private function deleteMenuPhoto(?string $path): void
    {
        app(MediaStorageService::class)->delete($path);
    }

    /**
     * Memperbarui stok makanan saja (mendukung toggle ketersediaan atau input angka stok).
     */
    public function updateStok(Request $request, int|string $id_menu): JsonResponse|RedirectResponse
    {
        $idUser = Auth::id();
        $umkm = $idUser ? Umkm::where('id_user', $idUser)->first() : null;

        $query = Menu::where('id_menu', $id_menu);
        if ($umkm) {
            $query->where('id_umkm', $umkm->id_umkm);
        }

        $menu = $query->firstOrFail();

        $ownerUmkm = $umkm ?: $menu->umkm;
        if ($ownerUmkm && $ownerUmkm->isDitangguhkan()) {
            $untilLabel = $ownerUmkm->user?->getSuspendedUntilAt()?->locale('id')->translatedFormat('d M Y, H:i') . ' WIB';
            $msg = "Akun UMKM Anda sedang ditangguhkan hingga {$untilLabel} sehingga menu tidak dapat diaktifkan atau diubah stoknya.";

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                ], 403);
            }

            return back()->with('error', $msg);
        }

        // 1. Dukungan toggle aktif/nonaktif status menu (status = 1/0)
        if ($request->has('status')) {
            $newStatus = filter_var($request->input('status'), FILTER_VALIDATE_BOOLEAN);
            $menu->update(['status' => $newStatus]);
        }
        // 2. Dukungan toggle ketersediaan switch (tersedia = 1/0)
        elseif ($request->has('tersedia')) {
            $tersedia = filter_var($request->input('tersedia'), FILTER_VALIDATE_BOOLEAN);
            $newStok = $tersedia ? ($menu->stok_harian > 0 ? $menu->stok_harian : 10) : 0;
            $menu->update([
                'stok_harian' => $newStok,
                'status' => $tersedia,
            ]);
        }
        // 3. Dukungan input angka stok langsung
        elseif ($request->has('stok_harian')) {
            $request->validate([
                'stok_harian' => 'required|integer|min:0',
            ]);
            $menu->update(['stok_harian' => (int) $request->input('stok_harian')]);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Status & stok menu berhasil diperbarui!',
                'status' => (bool) $menu->status,
                'stok_harian' => $menu->stok_harian,
            ]);
        }

        return redirect()->route('umkm.menu')->with('success', 'Status menu berhasil diperbarui!');
    }

    public function berandaPelanggan(Request $request): View
    {
        $idUser = Auth::id();

        // 1. Ambil profil kesehatan pelanggan yang sedang login (jika ada)
        $profilKesehatan = $idUser
            ? ProfilKesehatan::where('id_user', $idUser)->first()
            : null;

        $profilBudget = (int) ($profilKesehatan?->batas_budget ?? 0);

        // 2. Baca parameter filter kalori & budget dari query string
        $kaloriMode = (string) $request->query('kalori', 'all');
        $allowedKaloriModes = ['all', 'low', 'medium', 'high', 'custom'];
        if (! in_array($kaloriMode, $allowedKaloriModes, true)) {
            $kaloriMode = 'all';
        }
        $maxKaloriInput = $request->filled('max_kalori') ? max(0, (int) $request->query('max_kalori')) : null;
        if ($maxKaloriInput !== null && $maxKaloriInput > 0 && ! $request->filled('kalori')) {
            $kaloriMode = 'custom';
        }

        $defaultBudgetMode = $profilBudget > 0 ? 'profil' : 'all';
        $budgetMode = (string) $request->query('budget', $defaultBudgetMode);
        $allowedBudgetModes = ['profil', 'all', '20000', '35000', '50000', 'custom'];
        if (! in_array($budgetMode, $allowedBudgetModes, true)) {
            $budgetMode = $defaultBudgetMode;
        }
        $maxBudgetInput = $request->filled('max_budget') ? max(0, (int) $request->query('max_budget')) : null;
        if ($maxBudgetInput !== null && $maxBudgetInput > 0 && ! $request->filled('budget')) {
            $budgetMode = 'custom';
        }

        $effectiveMaxKalori = match ($kaloriMode) {
            'low' => 400,
            'medium' => 650,
            'custom' => $maxKaloriInput,
            default => null,
        };
        $effectiveMinKalori = match ($kaloriMode) {
            'medium' => 401,
            'high' => 651,
            default => null,
        };

        $effectiveMaxBudget = match ($budgetMode) {
            'profil' => $profilBudget > 0 ? $profilBudget : null,
            '20000' => 20000,
            '35000' => 35000,
            '50000' => 50000,
            'custom' => $maxBudgetInput,
            default => null,
        };

        $hasExplicitFilter = ($kaloriMode !== 'all')
            || ($budgetMode !== $defaultBudgetMode)
            || ($maxKaloriInput !== null && $maxKaloriInput > 0)
            || ($maxBudgetInput !== null && $maxBudgetInput > 0);

        // 3. Query seluruh menu aktif dengan stok tersedia dari UMKM terverifikasi yang sedang buka
        $baseQuery = Menu::with(['umkm', 'jenisMenu'])
            ->where('status', true)
            ->where('stok_harian', '>', 0)
            ->whereHas('umkm', function ($q): void {
                $q->terverifikasi()->buka();
            });

        $query = clone $baseQuery;

        // 4. Terapkan filter Kalori & Budget
        if ($effectiveMinKalori !== null) {
            $query->whereNotNull('kandungan_kalori')
                ->where('kandungan_kalori', '>=', $effectiveMinKalori);
        }

        if ($effectiveMaxKalori !== null && $effectiveMaxKalori > 0) {
            $query->whereNotNull('kandungan_kalori')
                ->where('kandungan_kalori', '<=', $effectiveMaxKalori);
        }

        if ($effectiveMaxBudget !== null && $effectiveMaxBudget > 0) {
            $query->where('harga_normal', '<=', $effectiveMaxBudget);
        }

        $nowWib = now('Asia/Jakarta');
        $todayStr = $nowWib->toDateString();

        // 5. Filter pantangan/alergi & beri peringkat berdasarkan preferensi makanan pelanggan
        $candidateMenus = $query->get();
        $rekomendasiMenu = $this->rankMenusByPreferences(
            $candidateMenus,
            $profilKesehatan,
            $idUser,
            $todayStr,
            $hasExplicitFilter
        );

        // Jika filter budget bawaan profil membuat hasil kosong dan user tidak memfilter manual,
        // fallback ke seluruh menu aman yang sesuai preferensi makanan tanpa melanggar alergi.
        if (! $hasExplicitFilter && $rekomendasiMenu->isEmpty() && $effectiveMaxBudget !== null) {
            $rekomendasiMenu = $this->rankMenusByPreferences(
                $baseQuery->get(),
                $profilKesehatan,
                $idUser,
                $todayStr,
                false
            );
        }

        $rekomendasiMenu = $rekomendasiMenu
            ->take($hasExplicitFilter ? 12 : 6)
            ->values();

        // 7. Data flash sale hanya tampil saat jam promo (20:00 - 22:00 WIB)
        //    Memilih maksimal 5 menu non-paketan dengan diskon 20% - 30%
        $currentTime = $nowWib->format('H:i:s');
        $isPromoActive = ($currentTime >= '20:00:00' && $currentTime <= '22:00:00');

        if ($isPromoActive) {
            Flashsale::ensureDailyFlashSales($todayStr);

            $flashSales = Flashsale::with(['menu.umkm', 'menu.jenisMenu'])
                ->whereDate('tgl_flash_sale', $todayStr)
                ->where('stok_sisa', '>', 0)
                ->whereHas('menu', function ($q): void {
                    $q->whereNull('jenis_menu')
                        ->where('status', true)
                        ->whereHas('umkm', function ($u): void {
                            $u->terverifikasi()->buka();
                        });
                })
                ->get()
                ->sortBy(fn (Flashsale $fs): int => crc32($todayStr . '-fs-' . $fs->id_flash_sale))
                ->values()
                ->take(5);

            $mitraList = $flashSales->map(function ($item) {
                return $item->menu?->umkm;
            })->filter()->unique('id_umkm')->values();
        } else {
            $flashSales = collect();
            $mitraList = collect();
        }

        $orderService = app(OrderService::class);
        $activeOrder = $orderService->getActiveOrderCardForUser($idUser);
        $umkmCancelledNotices = $orderService->getUmkmCancelledNoticesForUser($idUser);
        $userSaldo = (float) (Auth::user()?->saldo ?? 0);

        $activePreferenceLabels = $profilKesehatan ? $profilKesehatan->getPreferenceBadges() : [];
        if ($profilKesehatan && ! empty($profilKesehatan->catatan_khusus)) {
            $activePreferenceLabels[] = trim((string) $profilKesehatan->catatan_khusus);
        }
        $activePreferenceLabels = array_values(array_unique(array_filter($activePreferenceLabels)));

        $filters = [
            'kalori' => $kaloriMode,
            'max_kalori' => $maxKaloriInput,
            'budget' => $budgetMode,
            'max_budget' => $maxBudgetInput,
            'profil_budget' => $profilBudget,
            'has_explicit' => $hasExplicitFilter,
        ];

        return view('pelanggan.beranda', compact(
            'rekomendasiMenu',
            'profilKesehatan',
            'activePreferenceLabels',
            'flashSales',
            'mitraList',
            'isPromoActive',
            'activeOrder',
            'umkmCancelledNotices',
            'userSaldo',
            'filters'
        ));
    }

    /**
     * Menyaring menu yang aman dari alergi/pantangan serta mengurutkan berdasarkan preferensi makanan pelanggan.
     *
     * @param Collection<int, Menu> $menus
     * @return Collection<int, Menu>
     */
    private function rankMenusByPreferences(
        Collection $menus,
        ?ProfilKesehatan $profil,
        int|string|null $userId,
        string $todayStr,
        bool $hasExplicitFilter
    ): Collection {
        if ($menus->isEmpty()) {
            return $menus;
        }

        $excludedKeywords = [];
        $positiveRules = [];
        $profilBudget = (int) ($profil?->batas_budget ?? 0);

        if ($profil) {
            $alergiMap = [
                'seafood' => ['seafood', 'udang', 'cumi', 'kepiting', 'kerang', 'ikan', 'dori', 'salmon', 'tuna', 'tongkol', 'lele', 'nila', 'bandeng', 'terasi', 'ebi'],
                'no_seafood' => ['seafood', 'udang', 'cumi', 'kepiting', 'kerang', 'ikan', 'dori', 'salmon', 'tuna', 'tongkol', 'lele', 'nila', 'bandeng', 'terasi', 'ebi'],
                'kacang-kacangan' => ['kacang', 'almond', 'mete', 'kenari', 'peanut', 'pecel', 'gado'],
                'kacang' => ['kacang', 'almond', 'mete', 'kenari', 'peanut', 'pecel', 'gado'],
                'nut_free' => ['kacang', 'almond', 'mete', 'kenari', 'peanut', 'pecel', 'gado'],
                'gluten' => ['terigu', 'roti', 'pasta', 'mie', 'crouton', 'pastry', 'gandum'],
                'gluten_free' => ['terigu', 'roti', 'pasta', 'mie', 'crouton', 'pastry', 'gandum'],
                'telur' => ['telur', 'omelet', 'dadar', 'ceplok'],
                'susu' => ['susu', 'keju', 'mozarella', 'yogurt', 'cream', 'butter', 'mentega'],
                'dairy' => ['susu', 'keju', 'mozarella', 'yogurt', 'cream', 'butter', 'mentega'],
            ];

            $alergiList = is_array($profil->riwayat_alergi)
                ? $profil->riwayat_alergi
                : (json_decode((string) $profil->riwayat_alergi, true) ?: []);

            foreach ($alergiList as $rawAlergi) {
                $alergi = mb_strtolower(trim((string) $rawAlergi));
                if ($alergi === '' || $alergi === 'tidak ada') {
                    continue;
                }

                if (isset($alergiMap[$alergi])) {
                    array_push($excludedKeywords, ...$alergiMap[$alergi]);
                } else {
                    $excludedKeywords[] = $alergi;
                }
            }

            $dietRaw = mb_strtolower(trim((string) ($profil->jenis_diet ?? '')));
            if ($dietRaw !== '') {
                if (str_contains($dietRaw, 'halal')) {
                    array_push($excludedKeywords, 'babi', 'pork', 'lard', 'bacon', 'ham', 'alkohol', 'mirin', 'sake', 'arak', 'wine', 'angciu');
                    $positiveRules[] = [
                        'label' => 'Halal',
                        'weight' => 10,
                        'type' => 'always',
                    ];
                }

                if (str_contains($dietRaw, 'vegetarian') || str_contains($dietRaw, 'vegan')) {
                    array_push($excludedKeywords, 'ayam', 'daging', 'sapi', 'bebek', 'kambing', 'ikan', 'dori', 'udang', 'seafood', 'bakso', 'sosis', 'babi');
                    $positiveRules[] = [
                        'label' => 'Vegetarian',
                        'weight' => 35,
                        'keywords' => ['salad', 'sayur', 'tahu', 'tempe', 'jamur', 'buah', 'juice', 'jus', 'detox'],
                    ];
                }

                if (str_contains($dietRaw, 'protein')) {
                    $positiveRules[] = [
                        'label' => 'Tinggi Protein',
                        'weight' => 35,
                        'keywords' => ['protein', 'dada ayam', 'ayam', 'daging', 'sapi', 'telur', 'tahu', 'tempe', 'bebek', 'ikan', 'dori'],
                    ];
                }

                if (str_contains($dietRaw, 'low calorie') || str_contains($dietRaw, 'low_calorie') || str_contains($dietRaw, 'defisit') || str_contains($dietRaw, 'rendah kalori')) {
                    $positiveRules[] = [
                        'label' => 'Rendah Kalori',
                        'weight' => 35,
                        'max_kalori' => 450,
                        'keywords' => ['low calorie', 'defisit kalori', 'salad', 'detox', 'rebus', 'kukus', 'panggang', 'bakar', 'minim minyak', 'sayur'],
                    ];
                }

                if (str_contains($dietRaw, 'low carb') || str_contains($dietRaw, 'keto')) {
                    $positiveRules[] = [
                        'label' => 'Low Carb',
                        'weight' => 30,
                        'keywords' => ['tanpa nasi', 'salad', 'detox', 'dada ayam', 'daging', 'telur', 'sayur'],
                    ];
                }

                foreach (preg_split('/[\s,]+/', $dietRaw) ?: [] as $word) {
                    $w = trim($word);
                    if (mb_strlen($w) < 3 || in_array($w, ['diet', 'only', 'halal', 'high', 'protein', 'low', 'calorie', 'vegetarian', 'vegan', 'menu', 'makan', 'sehat', 'yang', 'dan'], true)) {
                        continue;
                    }
                    $positiveRules[] = [
                        'label' => ucfirst($w),
                        'weight' => 20,
                        'keywords' => [$w],
                    ];
                }
            }

            $catatanRaw = mb_strtolower(trim((string) ($profil->catatan_khusus ?? '')));
            if ($catatanRaw !== '') {
                $negativeSpice = str_contains($catatanRaw, 'tidak pedas')
                    || str_contains($catatanRaw, 'no pedas')
                    || str_contains($catatanRaw, 'jangan pedas')
                    || str_contains($catatanRaw, 'tanpa pedas');

                if ($negativeSpice) {
                    array_push($excludedKeywords, 'pedas', 'sambal', 'sambel', 'korek', 'geprek', 'cabai', 'cabe');
                } elseif (preg_match('/pedas|sambal|sambel|cabai|cabe/', $catatanRaw)) {
                    $positiveRules[] = [
                        'label' => 'Pedas & Sambal',
                        'weight' => 30,
                        'keywords' => ['pedas', 'sambal', 'sambel', 'korek', 'geprek', 'cabai', 'cabe', 'balado', 'rica'],
                    ];
                }

                if (preg_match('/manis|madu/', $catatanRaw)) {
                    $positiveRules[] = [
                        'label' => 'Cita Rasa Manis',
                        'weight' => 20,
                        'keywords' => ['manis', 'madu', 'kecap', 'teriyaki'],
                    ];
                }

                if (preg_match('/kuah|hangat|sop|sup|soto/', $catatanRaw)) {
                    $positiveRules[] = [
                        'label' => 'Berkuah',
                        'weight' => 25,
                        'keywords' => ['kuah', 'soto', 'sop', 'sup', 'kaldu'],
                    ];
                }

                if (preg_match('/sayur|serat|salad|segar|buah/', $catatanRaw)) {
                    $positiveRules[] = [
                        'label' => 'Kaya Serat',
                        'weight' => 25,
                        'keywords' => ['sayur', 'serat', 'salad', 'juice', 'jus', 'segar', 'buah'],
                    ];
                }
            }
        }

        $excludedKeywords = array_values(array_unique(array_filter($excludedKeywords)));

        $safeMenus = $menus->filter(function (Menu $menu) use ($excludedKeywords): bool {
            if (empty($excludedKeywords)) {
                return true;
            }

            $haystack = mb_strtolower(trim(
                ($menu->nama_makanan ?? '') . ' ' .
                ($menu->deskripsi_makanan ?? '') . ' ' .
                ($menu->jenisMenu?->nama ?? '')
            ));

            foreach ($excludedKeywords as $kw) {
                if (str_contains($haystack, $kw)) {
                    return false;
                }
            }

            return true;
        });

        $scored = $safeMenus->map(function (Menu $menu) use ($positiveRules, $profilBudget): Menu {
            $haystack = mb_strtolower(trim(
                ($menu->nama_makanan ?? '') . ' ' .
                ($menu->deskripsi_makanan ?? '') . ' ' .
                ($menu->jenisMenu?->nama ?? '')
            ));

            $score = ! is_null($menu->jenis_menu) ? 5 : 0;
            if ($profilBudget > 0 && (float) $menu->harga_normal <= $profilBudget) {
                $score += 10;
            }

            $matched = [];

            foreach ($positiveRules as $rule) {
                $hit = false;

                if (($rule['type'] ?? '') === 'always') {
                    $hit = true;
                } else {
                    if (isset($rule['max_kalori']) && ! is_null($menu->kandungan_kalori) && (int) $menu->kandungan_kalori > 0 && (int) $menu->kandungan_kalori <= $rule['max_kalori']) {
                        $hit = true;
                    }
                    foreach ((array) ($rule['keywords'] ?? []) as $kw) {
                        if (str_contains($haystack, $kw)) {
                            $hit = true;
                            break;
                        }
                    }
                }

                if ($hit) {
                    $score += (int) ($rule['weight'] ?? 10);
                    $matched[] = $rule['label'];
                }
            }

            $menu->preference_score = $score;
            $menu->matched_preferences = array_values(array_slice(array_unique($matched), 0, 2));

            return $menu;
        });

        $seedPrefix = $todayStr . '-pref-' . ($userId ?? 'guest') . '-';

        return $scored
            ->sort(function (Menu $a, Menu $b) use ($hasExplicitFilter, $seedPrefix): int {
                $scoreCmp = ($b->preference_score ?? 0) <=> ($a->preference_score ?? 0);
                if ($scoreCmp !== 0) {
                    return $scoreCmp;
                }

                if ($hasExplicitFilter) {
                    return ((float) $a->harga_normal) <=> ((float) $b->harga_normal);
                }

                return crc32($seedPrefix . $a->id_menu) <=> crc32($seedPrefix . $b->id_menu);
            })
            ->values();
    }

    /**
     * Menampilkan daftar menu milik UMKM yang dipilih oleh pelanggan.
     */
    public function pelangganMenu(Request $request): View|RedirectResponse
    {
        $idUmkm = $request->query('id_umkm') ?? session('selected_umkm');

        if ($idUmkm) {
            $mitra = Umkm::with('user')
                ->where('id_umkm', $idUmkm)
                ->terverifikasi()
                ->first();
        } else {
            $mitra = null;
        }

        if (! $mitra) {
            return redirect()
                ->route('pelanggan.mitra')
                ->with('error', 'Silakan pilih mitra catering terlebih dahulu.');
        }

        session(['selected_umkm' => $mitra->id_umkm]);

        $isDitangguhkan = $mitra->isDitangguhkan();
        $isMitraTutup = ! $mitra->isBukaDanAktif();
        $tutupAlasan = $isDitangguhkan
            ? 'Toko ini sedang ditangguhkan sementara dan tidak menerima pesanan untuk saat ini.'
            : 'Toko sedang tutup sementara dan belum menerima pesanan saat ini.';

        $cart = session('cart', []);

        if ($isMitraTutup) {
            $menus = collect();
            if ((int) ($cart['id_umkm'] ?? 0) === (int) $mitra->id_umkm) {
                session()->forget('cart');
                $cart = [];
            }
        } else {
            $menus = Menu::with('jenisMenu')
                ->where('id_umkm', $mitra->id_umkm)
                ->where('status', true)
                ->where('stok_harian', '>', 0)
                ->orderBy('id_menu', 'desc')
                ->get();
        }
        $cartQuantities = [];
        $totalPorsi = 0;
        $subtotal = 0;

        if (! empty($cart['items']) && (int) ($cart['id_umkm'] ?? 0) === (int) $mitra->id_umkm) {
            foreach ($cart['items'] as $cartItem) {
                $menuId = (int) ($cartItem['id_menu'] ?? 0);
                $qty = (int) ($cartItem['kuantitas'] ?? 0);
                $harga = (float) ($cartItem['harga_satuan'] ?? 0);

                if ($menuId > 0 && $qty > 0) {
                    $cartQuantities[$menuId] = ($cartQuantities[$menuId] ?? 0) + $qty;
                    $totalPorsi += $qty;
                    $subtotal += $qty * $harga;
                }
            }
        }

        $cartSummary = (object) [
            'total_porsi' => $totalPorsi,
            'subtotal' => (int) $subtotal,
        ];

        return view('pelanggan.menu', compact('mitra', 'menus', 'cartQuantities', 'cartSummary', 'isMitraTutup', 'tutupAlasan'));
    }

    public function show(int|string $id_menu): View|RedirectResponse
    {
        // 1. Ambil detail menu beserta relasi UMKM dan jenisMenu
        $menu = Menu::with(['umkm.user', 'jenisMenu'])
            ->where('id_menu', $id_menu)
            ->firstOrFail();

        if (! $menu->status || ! $menu->umkm || ! $menu->umkm->isBukaDanAktif()) {
            $namaToko = $menu->umkm?->nama_vendor ?? 'Mitra';

            return redirect()
                ->route('pelanggan.mitra')
                ->with('error', "Maaf, toko {$namaToko} sedang tutup sehingga menu tidak dapat dipesan saat ini.");
        }

        // 2. Cek apakah menu ini sedang memiliki promo Flash Sale aktif hari ini
        $flashSaleAktif = Flashsale::where('id_menu', $menu->id_menu)
            ->whereDate('tgl_flash_sale', now()->toDateString())
            ->where('stok_sisa', '>', 0)
            ->first();

        // 3. Tentukan harga aktif (harga diskon jika sedang flash sale, atau harga normal)
        $hargaAktif = $flashSaleAktif ? $flashSaleAktif->harga_diskon : $menu->harga_normal;

        // 4. Ambil menu lain dari UMKM yang sama (untuk section "Menu Lainnya dari Warung Ini")
        $menuLainnya = Menu::with('jenisMenu')
            ->where('id_umkm', $menu->id_umkm)
            ->where('id_menu', '!=', $menu->id_menu)
            ->where('stok_harian', '>', 0)
            ->take(4)
            ->get();

        // 5. Ambil daftar Meal Plan milik pelanggan (jika pelanggan ingin menambahkan menu ini ke Meal Plan)
        $mealPlans = Auth::check()
            ? \App\Models\MealPlan::where('id_user', Auth::id())->orderBy('id_plan', 'desc')->get()
            : collect();

        return view('pelanggan.detail_menu', compact(
            'menu',
            'flashSaleAktif',
            'hargaAktif',
            'menuLainnya',
            'mealPlans'
        ));
    }

}
