<?php

namespace Tests\Feature;

use App\Models\DetailMealPlan;
use App\Models\JenisMenu;
use App\Models\MealPlan;
use App\Models\Menu;
use App\Models\Umkm;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartAndOrderFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Membuat data fixture pelanggan, UMKM buka & terverifikasi, dan menu aktif.
     *
     * @return array{pelanggan: User, umkm: Umkm, menu: Menu}
     */
    private function seedOrderFixture(): array
    {
        $pelanggan = User::create([
            'nama_lengkap' => 'Pelanggan Uji',
            'email' => 'pelanggan-cart@test.local',
            'password' => bcrypt('password'),
            'role' => 'pelanggan',
        ]);

        $owner = User::create([
            'nama_lengkap' => 'Pemilik Mitra',
            'email' => 'umkm-cart@test.local',
            'password' => bcrypt('password'),
            'role' => 'umkm',
        ]);

        $umkm = Umkm::create([
            'id_user' => $owner->id_user,
            'nama_vendor' => 'Dapur Sehat Uji',
            'deskripsi_toko' => 'Menu sehat harian',
            'alamat_lengkap' => 'Jl. Malabar No. 10',
            'jam_buka' => '07:00',
            'jam_tutup' => '21:00',
            'status_operasional' => 'Buka',
            'status_verifikasi' => 'disetujui',
        ]);

        $jenis = JenisMenu::create([
            'nama' => 'Menu Sehat',
        ]);

        $menu = Menu::create([
            'id_umkm' => $umkm->id_umkm,
            'jenis_menu' => $jenis->id,
            'nama_makanan' => 'Nasi Ayam Bakar Madu',
            'deskripsi_makanan' => 'Ayam bakar sehat tinggi protein',
            'kandungan_kalori' => 450,
            'stok_harian' => 20,
            'harga_normal' => 24000,
            'status' => true,
        ]);

        return compact('pelanggan', 'umkm', 'menu');
    }

    public function test_menu_sync_and_manual_cart_hide_date_range_and_save_delivery_option(): void
    {
        $now = Carbon::create(2026, 11, 30, 10, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($now);

        $fixture = $this->seedOrderFixture();
        $pelanggan = $fixture['pelanggan'];
        $umkm = $fixture['umkm'];
        $menu = $fixture['menu'];

        // 1. Jika 0 menu dipilih saat klik Pesan Katering, kembali ke halaman menu mitra dengan pesan jelas
        $this->actingAs($pelanggan)
            ->post(route('pelanggan.keranjang-update'), [
                'sync_from_menu' => 1,
                'id_umkm' => $umkm->id_umkm,
                'menu_quantities' => [],
            ])
            ->assertRedirect(route('pelanggan.menu', ['id_umkm' => $umkm->id_umkm]))
            ->assertSessionHas('error');

        // 2. Pilih menu lalu klik Pesan Katering -> masuk keranjang dengan item tersimpan
        $this->actingAs($pelanggan)
            ->post(route('pelanggan.keranjang-update'), [
                'sync_from_menu' => 1,
                'id_umkm' => $umkm->id_umkm,
                'menu_quantities' => [
                    $menu->id_menu => 2,
                ],
            ])
            ->assertRedirect(route('pelanggan.keranjang'));

        // 3. Halaman keranjang pesanan dadakan menampilkan opsi pengiriman + jam sekarang/+2/+3 jam, TANPA tgl_mulai/tgl_selesai
        $this->actingAs($pelanggan)
            ->get(route('pelanggan.keranjang'))
            ->assertOk()
            ->assertSee('name="metode_pengiriman"', false)
            ->assertSee('value="Diantar"', false)
            ->assertSee('value="Ambil Sendiri"', false)
            ->assertSee('Pesan Sekarang')
            ->assertSee('+2 Jam Lagi')
            ->assertSee('+3 Jam Lagi')
            ->assertDontSee('name="tgl_mulai"', false)
            ->assertDontSee('name="tgl_selesai"', false);

        // 4. Submit keranjang manual dengan Ambil Sendiri dan +2 Jam
        $this->actingAs($pelanggan)
            ->post(route('pelanggan.keranjang-update'), [
                'metode_pengiriman' => 'Ambil Sendiri',
                'opsi_waktu_dadakan' => '2_jam',
                'jam_dadakan' => '12:00',
                'items' => [
                    0 => ['kuantitas' => 1, 'waktu' => '12:00'],
                ],
            ])
            ->assertRedirect(route('pelanggan.checkout'));

        // 5. Halaman checkout berhasil dibuka & pre-select Ambil Sendiri
        $this->actingAs($pelanggan)
            ->get(route('pelanggan.checkout'))
            ->assertOk()
            ->assertSee('option value="Ambil Sendiri" selected', false);

        // 6. Simpan pesanan manual -> tgl_mulai = hari ini, tgl_selesai = null
        $this->actingAs($pelanggan)
            ->post(route('pelanggan.pesanan-create'), [
                'id_umkm' => $umkm->id_umkm,
                'metode_pembayaran' => 'QRIS',
                'metode_pengiriman' => 'Ambil Sendiri',
                'jadwal_pengiriman' => $now->copy()->addHours(2)->format('Y-m-d\TH:i'),
                'items' => [
                    ['id_menu' => $menu->id_menu, 'kuantitas' => 1, 'waktu' => '12:00'],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pesanan', [
            'id_user' => $pelanggan->id_user,
            'id_umkm' => $umkm->id_umkm,
            'metode_pengiriman' => 'Ambil Sendiri',
            'tgl_selesai' => null,
        ]);
    }

    public function test_ajax_cart_sync_from_menu_populates_session_for_checkout(): void
    {
        $now = Carbon::create(2026, 11, 30, 10, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($now);

        $fixture = $this->seedOrderFixture();
        $pelanggan = $fixture['pelanggan'];
        $menu = $fixture['menu'];

        $this->actingAs($pelanggan)
            ->postJson(route('pelanggan.keranjang-update', [], false), [
                'id_menu' => $menu->id_menu,
                'qty' => 2,
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'total_porsi' => 2,
            ]);

        $this->actingAs($pelanggan)
            ->get(route('pelanggan.checkout'))
            ->assertOk()
            ->assertSee('Nasi Ayam Bakar Madu');
    }

    public function test_meal_plan_cart_shows_h_plus_1_date_inputs_and_enforces_minimum_tomorrow(): void
    {
        $now = Carbon::create(2026, 11, 30, 10, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($now);

        $fixture = $this->seedOrderFixture();
        $pelanggan = $fixture['pelanggan'];
        $menu = $fixture['menu'];

        $tomorrow = $now->copy()->addDay()->toDateString();
        $endDate = $now->copy()->addDays(3)->toDateString();

        $mealPlan = MealPlan::create([
            'id_user' => $pelanggan->id_user,
            'judul_plan' => 'Plan Sehat Mingguan',
            'tanggal_mulai' => $tomorrow,
            'tanggal_selesai' => $endDate,
        ]);

        DetailMealPlan::create([
            'id_plan' => $mealPlan->id_plan,
            'id_menu' => $menu->id_menu,
            'jadwal_makan' => $tomorrow,
            'waktu_makan' => 'Makan Siang',
        ]);

        // 1. Checkout Meal Plan mengisi keranjang dengan id_plan & mengarahkan ke halaman keranjang
        $this->actingAs($pelanggan)
            ->post(route('pelanggan.meal_plan-checkout', $mealPlan->id_plan))
            ->assertRedirect(route('pelanggan.keranjang'));

        // 2. Halaman keranjang Meal Plan menampilkan kolom tgl_mulai & tgl_selesai serta dropdown metode_pengiriman
        $this->actingAs($pelanggan)
            ->get(route('pelanggan.keranjang'))
            ->assertOk()
            ->assertSee('name="tgl_mulai"', false)
            ->assertSee('name="tgl_selesai"', false)
            ->assertSee('name="metode_pengiriman"', false)
            ->assertDontSee('Pesan Sekarang');

        // 3. Mencoba mengirim tanggal mulai hari ini untuk Meal Plan harus ditolak (wajib min H+1)
        $this->actingAs($pelanggan)
            ->post(route('pelanggan.keranjang-update'), [
                'metode_pengiriman' => 'Diantar',
                'tgl_mulai' => $now->toDateString(),
                'tgl_selesai' => $endDate,
                'items' => [
                    0 => ['kuantitas' => 1, 'waktu' => '12:00'],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        // 4. Mengirim tanggal mulai besok (H+1) berhasil menuju checkout
        $this->actingAs($pelanggan)
            ->post(route('pelanggan.keranjang-update'), [
                'metode_pengiriman' => 'Diantar',
                'tgl_mulai' => $tomorrow,
                'tgl_selesai' => $endDate,
                'items' => [
                    0 => ['kuantitas' => 1, 'waktu' => '12:00'],
                ],
            ])
            ->assertRedirect(route('pelanggan.checkout'));
    }
}
