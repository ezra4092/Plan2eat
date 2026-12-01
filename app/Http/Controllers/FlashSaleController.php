<?php

namespace App\Http\Controllers;

use App\Models\Flashsale;
use App\Models\Menu;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FlashSaleController extends Controller
{
    /**
     * Menyimpan data flash sale baru dari UMKM.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_menu' => 'required|exists:menu,id_menu',
            'harga_diskon' => 'required|numeric|min:0',
            'kuantitas' => 'required|integer|min:1',
            'stok_sisa' => 'nullable|integer|min:0',
            'tgl_flash_sale' => 'nullable|date',
            'waktu_mulai' => 'nullable|string',
            'waktu_selesai' => 'nullable|string',
        ]);

        $menu = Menu::with('umkm.user')->findOrFail($validated['id_menu']);
        if ($menu->umkm && $menu->umkm->isDitangguhkan()) {
            $untilLabel = $menu->umkm->user?->getSuspendedUntilAt()?->locale('id')->translatedFormat('d M Y, H:i') . ' WIB';

            return back()->with('error', "Akun UMKM Anda sedang ditangguhkan hingga {$untilLabel} sehingga tidak dapat membuat promo Flash Sale.");
        }

        // Default: mulai jam 20:00 dan selesai jam 22:00
        $validated['waktu_mulai'] = $request->filled('waktu_mulai') ? $request->input('waktu_mulai') : '20:00:00';
        $validated['waktu_selesai'] = $request->filled('waktu_selesai') ? $request->input('waktu_selesai') : '22:00:00';
        $validated['tgl_flash_sale'] = $request->filled('tgl_flash_sale') ? $request->input('tgl_flash_sale') : Carbon::today()->toDateString();
        $validated['stok_sisa'] = $request->filled('stok_sisa') ? (int) $request->input('stok_sisa') : (int) $validated['kuantitas'];

        Flashsale::create($validated);

        return back()->with('success', 'Promo Flash Sale berhasil diaktifkan!');
    }
}
