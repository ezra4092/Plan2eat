<?php

namespace App\Http\Controllers;

use App\Models\Flashsale;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Umkm;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PembatalanController extends Controller
{
    /**
     * Tahap 1: Pelanggan mengajukan pembatalan pesanan Meal Plan (maks. 6 jam pasca pembayaran).
     * Data pengajuan disimpan agar dikonfirmasi oleh UMKM terlebih dahulu.
     */
    public function batal(Request $request, int|string $id_pesanan): RedirectResponse
    {
        $validated = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ], [
            'catatan.required' => 'Alasan pembatalan wajib diisi.',
        ]);

        $userId = Auth::id();
        if (! $userId) {
            return redirect()->route('login_page');
        }

        $pesanan = Pesanan::with(['detailPesanan.menu', 'detailPesanan.flashSale', 'umkm'])
            ->where('id_user', $userId)
            ->where('id_pesanan', $id_pesanan)
            ->firstOrFail();

        $statusLower = strtolower((string) $pesanan->status_pesanan);

        if (in_array($statusLower, ['selesai', 'dibatalkan'], true)) {
            return redirect()
                ->route('pelanggan.langganan')
                ->with('error', 'Pesanan ini sudah selesai atau sebelumnya sudah dibatalkan.');
        }

        if ($pesanan->isPendingCancellation()) {
            return redirect()
                ->route('pelanggan.langganan')
                ->with('error', 'Pengajuan pembatalan untuk pesanan ini sudah dikirim dan sedang menunggu konfirmasi UMKM.');
        }

        // 1. Tolak pembatalan jika pesanan merupakan checkout dadakan (Flash Sale atau tanpa Meal Plan)
        $isFlashSaleOrder = $pesanan->detailPesanan->contains(function ($detail): bool {
            return ! is_null($detail->id_flash_sale);
        });

        if (is_null($pesanan->id_plan) || $isFlashSaleOrder) {
            return redirect()
                ->route('pelanggan.langganan')
                ->with('error', 'Pesanan dadakan (Flash Sale atau pemesanan langsung) tidak dapat dibatalkan.');
        }

        // 2. Tolak pembatalan jika sudah melewati batas 6 jam setelah pembayaran berhasil
        $paidAt = $pesanan->waktu_pembayaran ?? $pesanan->tgl_mulai;
        if (! $paidAt) {
            return redirect()
                ->route('pelanggan.langganan')
                ->with('error', 'Waktu pembayaran pesanan tidak ditemukan sehingga tidak dapat dibatalkan.');
        }

        $deadline = Carbon::parse($paidAt)->timezone('Asia/Jakarta')->addHours(6);
        if (now('Asia/Jakarta')->gt($deadline)) {
            return redirect()
                ->route('pelanggan.langganan')
                ->with('error', 'Batas waktu pembatalan (maksimal 6 jam setelah pembayaran berhasil) telah berakhir.');
        }

        $pesanan->markCancellationRequested($validated['catatan']);

        return redirect()
            ->route('pelanggan.langganan')
            ->with('success', "Pengajuan pembatalan pesanan #P2E-{$pesanan->id_pesanan} telah dikirim ke mitra UMKM. Dana akan otomatis direfund ke saldo Anda setelah dikonfirmasi UMKM.");
    }

    /**
     * Tahap 2: UMKM mengonfirmasi pengajuan pembatalan pelanggan.
     * Pesanan resmi dibatalkan, stok dikembalikan, dan dana otomatis direfund ke saldo pelanggan.
     */
    public function konfirmasiUmkm(int|string $id_pesanan): RedirectResponse
    {
        return $this->processUmkmCancellation(
            $id_pesanan,
            true,
            fn (Pesanan $pesanan) => $pesanan->approveCancellation(),
            'Pembatalan pesanan #P2E-'
        );
    }

    /**
     * UMKM membatalkan pesanan masuk secara langsung tanpa menunggu konfirmasi pelanggan.
     * Pesanan resmi dibatalkan, stok dikembalikan, dana direfund ke saldo pelanggan,
     * dan informasi pembatalan langsung muncul di halaman Pelanggan (Beranda & Langganan).
     */
    public function batalDariUmkm(Request $request, int|string $id_pesanan): RedirectResponse
    {
        $validated = $request->validate([
            'catatan' => ['required', 'string', 'max:1000'],
        ], [
            'catatan.required' => 'Alasan pembatalan wajib diisi.',
        ]);

        return $this->processUmkmCancellation(
            $id_pesanan,
            false,
            fn (Pesanan $pesanan) => $pesanan->cancelByUmkm($validated['catatan']),
            'Pesanan #P2E-'
        );
    }

    /**
     * Menjalankan transaksi pembatalan oleh UMKM, pengembalian stok, dan refund otomatis ke saldo pelanggan.
     */
    private function processUmkmCancellation(
        int|string $id_pesanan,
        bool $requirePendingCustomerRequest,
        callable $applyCancellation,
        string $messagePrefix
    ): RedirectResponse {
        $idUser = Auth::id();
        $umkm = $idUser ? Umkm::where('id_user', $idUser)->first() : null;

        if (! $umkm) {
            return redirect()
                ->route('umkm.pesanan')
                ->with('error', 'Profil UMKM Anda tidak ditemukan.');
        }

        $refundAmount = 0.0;

        try {
            DB::transaction(function () use ($id_pesanan, $umkm, $requirePendingCustomerRequest, $applyCancellation, &$refundAmount): void {
                $pesanan = Pesanan::with(['detailPesanan'])
                    ->where('id_umkm', $umkm->id_umkm)
                    ->where('id_pesanan', $id_pesanan)
                    ->lockForUpdate()
                    ->firstOrFail();

                $statusLower = strtolower((string) $pesanan->status_pesanan);
                if (in_array($statusLower, ['selesai', 'dibatalkan'], true)) {
                    throw new \RuntimeException('Pesanan ini sudah selesai atau sebelumnya sudah dibatalkan.');
                }

                if ($requirePendingCustomerRequest && ! $pesanan->isPendingCancellation()) {
                    throw new \RuntimeException('Pesanan ini belum memiliki pengajuan pembatalan dari pelanggan.');
                }

                $refundAmount = (float) $pesanan->total_pembayaran;

                $applyCancellation($pesanan);

                foreach ($pesanan->detailPesanan as $detail) {
                    $qty = max(1, (int) $detail->kuantitas);

                    if ($detail->id_flash_sale) {
                        Flashsale::where('id_flash_sale', $detail->id_flash_sale)
                            ->increment('stok_sisa', $qty);
                    } else {
                        Menu::where('id_menu', $detail->id_menu)
                            ->increment('stok_harian', $qty);
                    }
                }

                $pelanggan = User::lockForUpdate()->findOrFail($pesanan->id_user);
                $pelanggan->increment('saldo', $refundAmount);
            });
        } catch (\RuntimeException $e) {
            return redirect()
                ->route('umkm.pesanan')
                ->with('error', $e->getMessage());
        }

        $nominalFormatted = number_format($refundAmount, 0, ',', '.');
        $successMsg = $requirePendingCustomerRequest
            ? "{$messagePrefix}{$id_pesanan} berhasil dikonfirmasi batal. Dana Rp {$nominalFormatted} telah otomatis direfund ke saldo pelanggan."
            : "{$messagePrefix}{$id_pesanan} berhasil dibatalkan oleh UMKM. Stok kembali & dana Rp {$nominalFormatted} telah direfund ke saldo pelanggan.";

        return redirect()
            ->route('umkm.pesanan')
            ->with('success', $successMsg);
    }
}
