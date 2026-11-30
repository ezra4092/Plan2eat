<?php

namespace Tests\Feature;

use App\Models\DetailPesanan;
use App\Models\JenisMenu;
use App\Models\MealPlan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\ProfilKesehatan;
use App\Models\Ulasan;
use App\Models\Umkm;
use App\Models\User;
use App\Services\OrderService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CancellationAndHistoryFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Membuat fixture pelanggan, pemilik UMKM, toko, menu, dan meal plan.
     *
     * @return array{pelanggan: User, owner: User, umkm: Umkm, menu: Menu, mealPlan: MealPlan}
     */
    private function seedFixture(): array
    {
        $pelanggan = User::create([
            'nama_lengkap' => 'Siti Pelanggan',
            'email' => 'siti-cancel@test.local',
            'password' => bcrypt('password'),
            'role' => 'pelanggan',
            'saldo' => 0,
        ]);

        $owner = User::create([
            'nama_lengkap' => 'Budi Mitra',
            'email' => 'budi-umkm@test.local',
            'password' => bcrypt('password'),
            'role' => 'umkm',
            'saldo' => 0,
        ]);

        $umkm = Umkm::create([
            'id_user' => $owner->id_user,
            'nama_vendor' => 'Warteg Bahari Test',
            'deskripsi_toko' => 'Katering harian bergizi',
            'alamat_lengkap' => 'Jl. Kesehatan No. 5',
            'jam_buka' => '07:00',
            'jam_tutup' => '21:00',
            'status_operasional' => 'Buka',
            'status_verifikasi' => 'disetujui',
        ]);

        $jenis = JenisMenu::create([
            'nama' => 'Paket Harian',
        ]);

        $menu = Menu::create([
            'id_umkm' => $umkm->id_umkm,
            'jenis_menu' => $jenis->id,
            'nama_makanan' => 'Paket Hemat Anak Kos 3 Hari',
            'deskripsi_makanan' => 'Paket lengkap bergizi',
            'kandungan_kalori' => 520,
            'stok_harian' => 18,
            'harga_normal' => 45000,
            'status' => true,
        ]);

        $mealPlan = MealPlan::create([
            'id_user' => $pelanggan->id_user,
            'judul_plan' => 'Plan Sehat Mingguan',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-03',
        ]);

        ProfilKesehatan::create([
            'id_user' => $pelanggan->id_user,
            'riwayat_alergi' => ['Kacang-kacangan', 'Seafood'],
            'jenis_diet' => 'Halal, Low Calorie',
            'catatan_khusus' => 'Tidak pedas',
            'batas_budget' => 60000,
        ]);

        return compact('pelanggan', 'owner', 'umkm', 'menu', 'mealPlan');
    }

    public function test_customer_meal_plan_cancellation_requires_umkm_confirmation_before_refund(): void
    {
        $now = Carbon::create(2026, 11, 30, 10, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($now);

        $fixture = $this->seedFixture();
        $pelanggan = $fixture['pelanggan'];
        $owner = $fixture['owner'];
        $umkm = $fixture['umkm'];
        $menu = $fixture['menu'];
        $mealPlan = $fixture['mealPlan'];

        $order = Pesanan::create([
            'id_user' => $pelanggan->id_user,
            'id_umkm' => $umkm->id_umkm,
            'id_plan' => $mealPlan->id_plan,
            'tgl_mulai' => $now->copy()->addDay()->toDateString(),
            'tgl_selesai' => $now->copy()->addDays(2)->toDateString(),
            'status_pesanan' => 'persiapan',
            'metode_pengiriman' => 'Diantar',
            'jadwal_pengiriman' => $now->copy()->addDay()->setTime(8, 0),
            'total_pembayaran' => 90000,
            'metode_pembayaran' => 'QRIS',
            'waktu_pembayaran' => $now->copy()->subHour(),
            'status_pembayaran' => 'sudah dibayar',
        ]);

        DetailPesanan::create([
            'id_pesanan' => $order->id_pesanan,
            'id_menu' => $menu->id_menu,
            'id_flash_sale' => null,
            'kuantitas' => 2,
            'subtotal' => 90000,
            'waktu' => '08:00:00',
        ]);

        // 1. Pelanggan mengajukan pembatalan -> masuk sebagai pengajuan menunggu konfirmasi UMKM (belum refund)
        $this->actingAs($pelanggan)
            ->post(route('pelanggan.pesanan-batal', $order->id_pesanan), [
                'catatan' => 'Mendadak ada perjalanan luar kota',
            ])
            ->assertRedirect(route('pelanggan.langganan'))
            ->assertSessionHas('success')
            ->assertSessionMissing('refund_dialog');

        $order->refresh();
        $pelanggan->refresh();
        $menu->refresh();

        $this->assertFalse(Schema::hasColumn('pesanan', 'status_pembatalan'));
        $this->assertFalse(Schema::hasColumn('pesanan', 'alasan_pembatalan'));
        $this->assertSame('persiapan', $order->status_pesanan);
        $this->assertTrue($order->isPendingCancellation());
        $this->assertSame('Mendadak ada perjalanan luar kota', $order->getEffectiveCancellationReason());
        $this->assertSame(0.0, (float) $pelanggan->saldo);
        $this->assertSame(18, (int) $menu->stok_harian);

        // 2. Halaman langganan pelanggan menampilkan modal Tinjau putih tanpa badge pembatalan ekstra
        $this->actingAs($pelanggan)
            ->get(route('pelanggan.langganan'))
            ->assertOk()
            ->assertSee('lgn-review-card')
            ->assertDontSee('Menunggu Konfirmasi Pembatalan UMKM')
            ->assertSee('Tinjau');

        // 3. UMKM melihat pengajuan pembatalan lewat modal konfirmasi (tanpa browser window.confirm) & badge preferensi
        $this->actingAs($owner)
            ->get(route('umkm.pesanan'))
            ->assertOk()
            ->assertSee('Permintaan Pembatalan Pelanggan')
            ->assertSee('Mendadak ada perjalanan luar kota')
            ->assertSee('poCancelConfirmModal')
            ->assertSee('data-open-cancel-confirm')
            ->assertDontSee('onsubmit="return confirm')
            ->assertSee('Nut Free')
            ->assertSee('No Seafood')
            ->assertSee('Halal Only')
            ->assertSee('Low Calorie')
            ->assertSee('poCancelConfirmModal')
            ->assertSee('data-open-cancel-confirm')
            ->assertDontSee('return confirm(')
            ->assertDontSee('[PENGAJUAN_BATAL]');

        $this->actingAs($owner)
            ->putJson(route('umkm.pesanan-status', $order->id_pesanan), [
                'status_pesanan' => 'masak',
            ])
            ->assertStatus(422);

        // 4. Dana belum dapat dicairkan UMKM selama masih ada pengajuan pembatalan
        $this->actingAs($owner)
            ->post(route('umkm.laporan_keuangan-cairkan'))
            ->assertRedirect(route('umkm.laporan_keuangan'))
            ->assertSessionHas('error');

        // 5. UMKM mengonfirmasi pembatalan -> status dibatalkan, catatan bersih, stok kembali, saldo pelanggan direfund otomatis
        $this->actingAs($owner)
            ->post(route('umkm.pesanan-batal-konfirmasi', $order->id_pesanan))
            ->assertRedirect(route('umkm.pesanan'))
            ->assertSessionHas('success');

        $order->refresh();
        $pelanggan->refresh();
        $menu->refresh();

        $this->assertSame('dibatalkan', $order->status_pesanan);
        $this->assertSame('Mendadak ada perjalanan luar kota', $order->catatan);
        $this->assertFalse($order->isPendingCancellation());
        $this->assertSame(90000.0, (float) $pelanggan->saldo);
        $this->assertSame(20, (int) $menu->stok_harian);

        // 6. Di UMKM manajemen pesanan masuk ke tabel Histori Pesanan; di pelanggan card aktif hilang
        $this->actingAs($owner)
            ->get(route('umkm.pesanan'))
            ->assertOk()
            ->assertSee('Histori Pesanan')
            ->assertSee('Dibatalkan');

        $this->assertNull(app(OrderService::class)->getActiveOrderCardForUser($pelanggan->id_user));
    }

    public function test_confirmed_selesai_order_hides_customer_active_card_and_shows_in_umkm_history_with_review(): void
    {
        $now = Carbon::create(2026, 11, 30, 10, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($now);

        $fixture = $this->seedFixture();
        $pelanggan = $fixture['pelanggan'];
        $owner = $fixture['owner'];
        $umkm = $fixture['umkm'];
        $menu = $fixture['menu'];

        $order = Pesanan::create([
            'id_user' => $pelanggan->id_user,
            'id_umkm' => $umkm->id_umkm,
            'id_plan' => null,
            'tgl_mulai' => $now->toDateString(),
            'tgl_selesai' => $now->toDateString(),
            'status_pesanan' => 'siap diambil',
            'metode_pengiriman' => 'Diambil',
            'jadwal_pengiriman' => $now->copy()->setTime(12, 0),
            'total_pembayaran' => 45000,
            'metode_pembayaran' => 'QRIS',
            'waktu_pembayaran' => $now->copy()->subHour(),
            'status_pembayaran' => 'sudah dibayar',
        ]);

        DetailPesanan::create([
            'id_pesanan' => $order->id_pesanan,
            'id_menu' => $menu->id_menu,
            'id_flash_sale' => null,
            'kuantitas' => 1,
            'subtotal' => 45000,
            'waktu' => '12:00:00',
        ]);

        // Sebelum dikonfirmasi selesai oleh pelanggan: card aktif tampil di pelanggan dengan tombol Konfirmasi Pesanan Selesai
        $this->assertNotNull(app(OrderService::class)->getActiveOrderCardForUser($pelanggan->id_user));

        $this->actingAs($pelanggan)
            ->get(route('pelanggan.langganan'))
            ->assertOk()
            ->assertViewHas('subscriptionStatus', 'active')
            ->assertSee('Konfirmasi Pesanan Selesai')
            ->assertSee(route('pelanggan.pesanan-selesai', $order->id_pesanan));

        $this->actingAs($pelanggan)
            ->get(route('pelanggan.beranda'))
            ->assertOk()
            ->assertSee('Konfirmasi Pesanan Selesai');

        // UMKM tidak bisa memindahkan status langsung ke selesai; harus pelanggan yang konfirmasi selesai
        $this->actingAs($owner)
            ->putJson(route('umkm.pesanan-status', $order->id_pesanan), [
                'status_pesanan' => 'selesai',
            ])
            ->assertStatus(422);

        $this->actingAs($owner)
            ->get(route('umkm.pesanan'))
            ->assertOk()
            ->assertSee('Menunggu Pelanggan')
            ->assertDontSee('Konfirmasi Selesai Semua');

        // Pelanggan mengonfirmasi pesanan selesai
        $this->actingAs($pelanggan)
            ->from(route('pelanggan.langganan'))
            ->post(route('pelanggan.pesanan-selesai', $order->id_pesanan))
            ->assertRedirect(route('pelanggan.langganan'))
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('selesai', $order->status_pesanan);

        Ulasan::create([
            'id_pesanan' => $order->id_pesanan,
            'id_user' => $pelanggan->id_user,
            'rating' => 5,
            'ulasan' => 'Makanan enak dan porsi pas!',
            'foto_ulasan' => null,
            'timestamp' => $now,
        ]);

        // Setelah selesai: card status aktif hilang di Beranda dan Langganan pelanggan, tetap ada Tinjau di Riwayat
        $this->assertNull(app(OrderService::class)->getActiveOrderCardForUser($pelanggan->id_user));

        $this->actingAs($pelanggan)
            ->get(route('pelanggan.beranda'))
            ->assertOk()
            ->assertViewHas('activeOrder', null);

        $this->actingAs($pelanggan)
            ->get(route('pelanggan.langganan'))
            ->assertOk()
            ->assertViewHas('subscriptionStatus', 'empty')
            ->assertViewHas('activeOrder', null)
            ->assertSee('Paket Hemat Anak Kos 3 Hari')
            ->assertSee('Tinjau');

        // Di UMKM manajemen pesanan: masuk tabel Histori Pesanan dengan rating & ulasan
        $this->actingAs($owner)
            ->get(route('umkm.pesanan'))
            ->assertOk()
            ->assertSee('Histori Pesanan')
            ->assertSee('Paket Hemat Anak Kos 3 Hari')
            ->assertSee('Siti Pelanggan')
            ->assertSee('5/5')
            ->assertSee('Makanan enak dan porsi pas!')
            ->assertSee('Tinjau');

        // Di Admin Data Master: klik Rating Usaha bisa melihat seluruh rating & ulasan pelanggan (read-only)
        $admin = User::create([
            'nama_lengkap' => 'Admin Plan2Eat',
            'email' => 'admin-dm@test.local',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.data_master'))
            ->assertOk()
            ->assertSee('dmRatingCardTrigger')
            ->assertSee('dmTinjauUlasanPane')
            ->assertDontSee('id="dmUlasanModal"')
            ->assertSee('Makanan enak dan porsi pas!')
            ->assertSee('Siti Pelanggan');
    }

    public function test_beranda_recommends_menus_based_on_customer_food_preferences(): void
    {
        $now = Carbon::create(2026, 11, 30, 12, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($now);

        $pelanggan = User::create([
            'nama_lengkap' => 'Ezra Test',
            'email' => 'ezra-pref@test.local',
            'password' => bcrypt('password'),
            'role' => 'pelanggan',
        ]);

        ProfilKesehatan::create([
            'id_user' => $pelanggan->id_user,
            'riwayat_alergi' => ['Seafood', 'Kacang-kacangan'],
            'jenis_diet' => 'Halal, High protein diet',
            'catatan_khusus' => 'Suka pedas, Suka sambel',
            'batas_budget' => 35000,
        ]);

        $owner = User::create([
            'nama_lengkap' => 'Mitra Test',
            'email' => 'mitra-pref@test.local',
            'password' => bcrypt('password'),
            'role' => 'umkm',
        ]);

        $umkm = Umkm::create([
            'id_user' => $owner->id_user,
            'nama_vendor' => 'Dapur Sehat Preferensi',
            'deskripsi_toko' => 'Menu sehat dan bergizi',
            'alamat_lengkap' => 'Jl. Dramaga No. 1',
            'jam_buka' => '07:00',
            'jam_tutup' => '21:00',
            'status_operasional' => 'Buka',
            'status_verifikasi' => 'disetujui',
        ]);

        // Semua menu memiliki jenis_menu = null seperti kondisi DB nyata
        Menu::create([
            'id_umkm' => $umkm->id_umkm,
            'jenis_menu' => null,
            'nama_makanan' => 'Ikan Dori Asam Manis',
            'deskripsi_makanan' => 'Potongan ikan dori segar untuk makan siang',
            'kandungan_kalori' => 510,
            'stok_harian' => 15,
            'harga_normal' => 20000,
            'status' => true,
        ]);

        Menu::create([
            'id_umkm' => $umkm->id_umkm,
            'jenis_menu' => null,
            'nama_makanan' => 'Tahu Tempe Saus Kacang',
            'deskripsi_makanan' => 'Disajikan dengan bumbu kacang gurih',
            'kandungan_kalori' => 420,
            'stok_harian' => 15,
            'harga_normal' => 15000,
            'status' => true,
        ]);

        Menu::create([
            'id_umkm' => $umkm->id_umkm,
            'jenis_menu' => null,
            'nama_makanan' => 'Salad Buah Segar Yogurt',
            'deskripsi_makanan' => 'Buah segar dengan yogurt alami rendah lemak',
            'kandungan_kalori' => 270,
            'stok_harian' => 20,
            'harga_normal' => 18000,
            'status' => true,
        ]);

        $topMatch = Menu::create([
            'id_umkm' => $umkm->id_umkm,
            'jenis_menu' => null,
            'nama_makanan' => 'Nasi Ayam Geprek Sambal Korek',
            'deskripsi_makanan' => 'Ayam renyah tinggi protein dengan sambal pedas nikmat',
            'kandungan_kalori' => 620,
            'stok_harian' => 25,
            'harga_normal' => 16000,
            'status' => true,
        ]);

        $response = $this->actingAs($pelanggan)
            ->get(route('pelanggan.beranda'))
            ->assertOk()
            ->assertSee('Nasi Ayam Geprek Sambal Korek')
            ->assertSee('Salad Buah Segar Yogurt')
            ->assertDontSee('Ikan Dori Asam Manis')
            ->assertDontSee('Tahu Tempe Saus Kacang')
            ->assertSee('Nut Free')
            ->assertSee('No Seafood');

        $rekomendasi = $response->viewData('rekomendasiMenu');
        $this->assertNotNull($rekomendasi);
        $this->assertSame($topMatch->id_menu, $rekomendasi->first()?->id_menu);
    }

    public function test_umkm_direct_order_cancellation_refunds_customer_and_shows_notice_on_beranda_and_langganan(): void
    {
        $now = Carbon::create(2026, 11, 30, 12, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($now);

        $fixture = $this->seedFixture();
        $pelanggan = $fixture['pelanggan'];
        $owner = $fixture['owner'];
        $umkm = $fixture['umkm'];
        $menu = $fixture['menu'];

        $order = Pesanan::create([
            'id_user' => $pelanggan->id_user,
            'id_umkm' => $umkm->id_umkm,
            'id_plan' => null,
            'tgl_mulai' => $now->toDateString(),
            'tgl_selesai' => $now->toDateString(),
            'status_pesanan' => 'persiapan',
            'metode_pengiriman' => 'Diantar',
            'jadwal_pengiriman' => $now->copy()->setTime(14, 0),
            'total_pembayaran' => 45000,
            'metode_pembayaran' => 'QRIS',
            'waktu_pembayaran' => $now->copy()->subMinutes(15),
            'status_pembayaran' => 'sudah dibayar',
        ]);

        DetailPesanan::create([
            'id_pesanan' => $order->id_pesanan,
            'id_menu' => $menu->id_menu,
            'id_flash_sale' => null,
            'kuantitas' => 1,
            'subtotal' => 45000,
            'waktu' => '14:00:00',
        ]);

        // 1. UMKM melihat tombol Batalkan & modal pembatalan pada pesanan masuk
        $this->actingAs($owner)
            ->get(route('umkm.pesanan'))
            ->assertOk()
            ->assertSee('data-open-umkm-cancel')
            ->assertSee('poUmkmCancelModal');

        // 2. UMKM membatalkan pesanan langsung -> tidak perlu konfirmasi pelanggan, stok kembali, saldo pelanggan direfund
        $this->actingAs($owner)
            ->post(route('umkm.pesanan-batal', $order->id_pesanan), [
                'catatan' => 'Bahan baku segar sedang habis',
            ])
            ->assertRedirect(route('umkm.pesanan'))
            ->assertSessionHas('success');

        $order->refresh();
        $menu->refresh();
        $pelanggan->refresh();

        $this->assertSame('dibatalkan', $order->status_pesanan);
        $this->assertTrue($order->isCancelledByUmkm());
        $this->assertSame(19, (int) $menu->stok_harian);
        $this->assertSame(45000.0, (float) $pelanggan->saldo);

        // 3. Pelanggan melihat informasi pembatalan UMKM & refund saldo di Beranda dan Langganan
        $this->actingAs($pelanggan)
            ->get(route('pelanggan.langganan'))
            ->assertOk()
            ->assertSee('Pesanan Dibatalkan oleh UMKM')
            ->assertSee('Bahan baku segar sedang habis')
            ->assertSee('45.000');

        $this->actingAs($pelanggan)
            ->get(route('pelanggan.beranda'))
            ->assertOk()
            ->assertSee('Pesanan Dibatalkan oleh UMKM')
            ->assertSee('Bahan baku segar sedang habis')
            ->assertSee('45.000');

        // 4. Meskipun ada pesanan aktif lain, informasi pembatalan UMKM tetap muncul sebagai banner di Beranda & Langganan
        $otherOrder = Pesanan::create([
            'id_user' => $pelanggan->id_user,
            'id_umkm' => $umkm->id_umkm,
            'id_plan' => null,
            'tgl_mulai' => $now->toDateString(),
            'tgl_selesai' => $now->toDateString(),
            'status_pesanan' => 'masak',
            'metode_pengiriman' => 'Diambil',
            'jadwal_pengiriman' => $now->copy()->setTime(17, 0),
            'total_pembayaran' => 45000,
            'metode_pembayaran' => 'QRIS',
            'waktu_pembayaran' => $now,
            'status_pembayaran' => 'sudah dibayar',
        ]);

        DetailPesanan::create([
            'id_pesanan' => $otherOrder->id_pesanan,
            'id_menu' => $menu->id_menu,
            'id_flash_sale' => null,
            'kuantitas' => 1,
            'subtotal' => 45000,
            'waktu' => '17:00:00',
        ]);

        $this->actingAs($pelanggan)
            ->get(route('pelanggan.beranda'))
            ->assertOk()
            ->assertSee('lgn-umkm-cancel-notice')
            ->assertSee('Bahan baku segar sedang habis');

        $this->actingAs($pelanggan)
            ->get(route('pelanggan.langganan'))
            ->assertOk()
            ->assertSee('lgn-umkm-cancel-notice')
            ->assertSee('Bahan baku segar sedang habis');
    }
}
