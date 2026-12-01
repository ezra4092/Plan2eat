-- =============================================================================
-- QUERY INSERT SELURUH DATA PLAN2EAT (POSTGRESQL / SUPABASE / PGADMIN)
-- Urutan INSERT disusun sesuai ketergantungan Foreign Key (Parent -> Child)
-- =============================================================================

BEGIN;

-- (OPSIONAL) Jika ingin mengosongkan tabel terlebih dahulu sebelum insert ulang:
-- TRUNCATE TABLE
--     public.ulasan,
--     public.detail_pesanan,
--     public.pesanan,
--     public.detail_meal_plan,
--     public.meal_plan,
--     public.flash_sale,
--     public.menu,
--     public.jenis_menu,
--     public.profil_kesehatan,
--     public.umkm,
--     public.users
-- RESTART IDENTITY CASCADE;

-- -----------------------------------------------------------------------------
-- 1. TABEL users (Password semua akun contoh: password123)
-- -----------------------------------------------------------------------------
INSERT INTO public.users (id_user, nama_lengkap, email, password, role, no_hp, foto, is_suspended, suspended_until, saldo, created_at, updated_at) VALUES
(1, 'Admin Plan2Eat', 'admin@plan2eat.test', '$2y$12$ta8fXIpw3MgA1mBSPpsAb.WY/SzvgOzFEcmb4zT4qPee7I3La3X76', 'admin', '081100000001', NULL, FALSE, NULL, 0.00, NOW(), NOW()),
(2, 'Ezra Faira', 'pelanggan@plan2eat.test', '$2y$12$ta8fXIpw3MgA1mBSPpsAb.WY/SzvgOzFEcmb4zT4qPee7I3La3X76', 'pelanggan', '081200000002', NULL, FALSE, NULL, 100000.00, NOW(), NOW()),
(3, 'Ibu Sifren', 'umkm@plan2eat.test', '$2y$12$ta8fXIpw3MgA1mBSPpsAb.WY/SzvgOzFEcmb4zT4qPee7I3La3X76', 'umkm', '081300000003', NULL, FALSE, NULL, 0.00, NOW(), NOW()),
(4, 'Pak Budi', 'budi@plan2eat.test', '$2y$12$ta8fXIpw3MgA1mBSPpsAb.WY/SzvgOzFEcmb4zT4qPee7I3La3X76', 'umkm', '081300000004', NULL, FALSE, NULL, 0.00, NOW(), NOW()),
(5, 'Bu Siti', 'siti@plan2eat.test', '$2y$12$ta8fXIpw3MgA1mBSPpsAb.WY/SzvgOzFEcmb4zT4qPee7I3La3X76', 'umkm', '081300000005', NULL, FALSE, NULL, 0.00, NOW(), NOW()),
(6, 'Mas Dimas', 'dimas@plan2eat.test', '$2y$12$ta8fXIpw3MgA1mBSPpsAb.WY/SzvgOzFEcmb4zT4qPee7I3La3X76', 'umkm', '081300000006', NULL, FALSE, NULL, 0.00, NOW(), NOW()),
(7, 'Budi Santoso', 'budi.s@plan2eat.test', '$2y$12$ta8fXIpw3MgA1mBSPpsAb.WY/SzvgOzFEcmb4zT4qPee7I3La3X76', 'pelanggan', '081311112222', NULL, FALSE, NULL, 50000.00, NOW(), NOW()),
(8, 'Siti Aminah', 'siti.a@plan2eat.test', '$2y$12$ta8fXIpw3MgA1mBSPpsAb.WY/SzvgOzFEcmb4zT4qPee7I3La3X76', 'pelanggan', '081355556666', NULL, FALSE, NULL, 75000.00, NOW(), NOW());

-- -----------------------------------------------------------------------------
-- 2. TABEL jenis_menu
-- -----------------------------------------------------------------------------
INSERT INTO public.jenis_menu (id, nama) VALUES
(1, 'Paket Makan 3 Hari'),
(2, 'Paket Makan Ayam Praktis'),
(3, 'Paket Diet Sehat Mingguan');

-- -----------------------------------------------------------------------------
-- 3. TABEL umkm (FK: id_user -> users.id_user)
-- -----------------------------------------------------------------------------
INSERT INTO public.umkm (id_umkm, id_user, nama_vendor, deskripsi_toko, alamat_lengkap, foto_toko, jam_buka, jam_tutup, status_verifikasi, catatan, status_operasional, rating, saldo, created_at, updated_at) VALUES
(1, 3, 'Warteg Bahari Sifren', 'Menyediakan aneka masakan rumahan lezat, higienis, dan ramah di kantong mahasiswa.', 'Jl. Babakan Raya No. 12, Dramaga, Bogor', NULL, '07:00:00', '21:00:00', 'disetujui', NULL, 'Buka', 4.50, 500000.00, NOW(), NOW()),
(2, 4, 'Dapur Sehat Pak Budi', 'Katering harian dengan menu rendah kalori, tinggi protein, cocok untuk diet dan pola hidup sehat.', 'Jl. Bara 6 No. 45, Dramaga, Bogor', NULL, '08:00:00', '19:00:00', 'disetujui', NULL, 'Buka', 4.00, 750000.00, NOW(), NOW()),
(3, 5, 'Ayam Geprek & Penyet Bu Siti', 'Spesialis ayam geprek sambal korek dan ayam penyet lalapan komplit dengan pilihan level pedas.', 'Jl. Babakan Tengah No. 88, Dramaga, Bogor', NULL, '10:00:00', '22:00:00', 'disetujui', NULL, 'Buka', 4.70, 300000.00, NOW(), NOW()),
(4, 6, 'Salad & Juice Corner Mas Dimas', 'Aneka salad buah, salad sayur segar, dan cold-pressed juice tanpa gula tambahan.', 'Ruko Permata Dramaga Blok B3, Bogor', NULL, '09:00:00', '20:00:00', 'disetujui', NULL, 'Buka', 4.80, 450000.00, NOW(), NOW());

-- -----------------------------------------------------------------------------
-- 4. TABEL profil_kesehatan (FK: id_user -> users.id_user)
-- -----------------------------------------------------------------------------
INSERT INTO public.profil_kesehatan (id_profil, id_user, riwayat_alergi, jenis_diet, catatan_khusus, batas_budget) VALUES
(1, 2, '["Seafood", "Gluten"]'::json, 'Halal, Low Calorie', 'Tidak terlalu pedas', 35000),
(2, 7, NULL, 'Vegetarian', 'Perbanyak sayur hijau', 25000),
(3, 8, '["Kacang-kacangan"]'::json, 'Halal', 'Tanpa MSG', 50000);

-- -----------------------------------------------------------------------------
-- 5. TABEL menu (FK: id_umkm -> umkm.id_umkm, jenis_menu -> jenis_menu.id)
-- -----------------------------------------------------------------------------
INSERT INTO public.menu (id_menu, id_umkm, jenis_menu, nama_makanan, deskripsi_makanan, kandungan_kalori, stok_harian, harga_normal, foto_menu, status) VALUES
-- UMKM 1: Warteg Bahari Sifren
(1, 1, NULL, 'Nasi Ayam Penyet Sambal Bawang', 'Nasi hangat dengan ayam penyet garing, lalapan timun kemangi, dan sambal bawang pedas nikmat.', 620, 45, 17000.00, 'menu/nasi-ayam-penyet.jpg', TRUE),
(2, 1, NULL, 'Omelet Sayur Telur Spesial', 'Telur dadar tebal bertabur wortel, daun bawang, dan bumbu rempah gurih khas rumahan.', 310, 35, 10000.00, 'menu/omelet-sayur.jpg', TRUE),
(3, 1, NULL, 'Nasi Orek Tempe & Tumis Buncis', 'Menu hemat nasi pulen disajikan dengan orek tempe manis gurih dan tumis buncis jagung manis.', 480, 50, 12000.00, 'menu/nasi-orek-tempe.jpg', TRUE),
(4, 1, NULL, 'Soto Ayam Kuah Bening', 'Soto ayam suwir kuah kaldu segar dengan soun, tauge, kol, dan taburan seledri bawang goreng.', 380, 30, 15000.00, 'menu/soto-ayam.jpg', TRUE),
(5, 1, 1, 'Paket Hemat Anak Kos 3 Hari (6x Makan)', 'Paket katering rumahan untuk makan siang dan malam selama 3 hari berturut-turut dengan variasi lauk harian.', 3100, 15, 75000.00, 'menu/paket-kos-3-hari.jpg', TRUE),
(6, 1, 2, 'Paket Komplit Ayam Penyet + Es Teh + Tahu Tempe', 'Paket praktis nasi ayam penyet sambal bawang lengkap dengan tahu tempe goreng dan es teh manis.', 790, 30, 22000.00, 'menu/paket-ayam-praktis-warteg.jpg', TRUE),

-- UMKM 2: Dapur Sehat Pak Budi
(7, 2, NULL, 'Nasi Merah Dada Ayam Panggang Rosemary', 'Dada ayam tanpa kulit dipanggang dengan rempah rosemary, disajikan dengan nasi merah dan brokoli rebus.', 420, 25, 28000.00, 'menu/dada-ayam-rosemary.jpg', TRUE),
(8, 2, NULL, 'Salmon Teriyaki Bowl Quinoa', 'Potongan salmon segar saus teriyaki rendah sodium di atas quinoa organik dan edamame rebus.', 510, 20, 42000.00, 'menu/salmon-teriyaki-bowl.jpg', TRUE),
(9, 2, NULL, 'Tumis Tahu Jamur Tiram Saus Tiram Diet', 'Tahu organik dan jamur tiram ditumis minim minyak dengan saus tiram rendah garam.', 230, 30, 16000.00, 'menu/tumis-tahu-jamur.jpg', TRUE),
(10, 2, NULL, 'Sup Kacang Merah Daging Sapi Lembut', 'Sup kacang merah bergizi tinggi dipadu potongan daging sapi empuk rendah lemak.', 390, 25, 25000.00, 'menu/sup-kacang-merah.jpg', TRUE),
(11, 2, 1, 'Paket Katering Sehat 3 Hari Low Calorie', 'Program makan sehat 3 hari (makan siang & malam) terukur kalori dengan bahan segar tanpa MSG.', 2550, 15, 150000.00, 'menu/paket-diet-3-hari.jpg', TRUE),
(12, 2, 3, 'Paket Diet Defisit Kalori 5 Hari Kerja', 'Katering diet sehat Senin-Jumat tinggi protein dan serat untuk membantu program penurunan berat badan.', 4200, 10, 240000.00, 'menu/paket-diet-mingguan.jpg', TRUE),

-- UMKM 3: Ayam Geprek & Penyet Bu Siti
(13, 3, NULL, 'Nasi Ayam Geprek Sambal Korek Level 3', 'Ayam goreng tepung renyah digeprek dengan cabai rawit pedas mantap plus nasi putih hangat.', 690, 60, 16000.00, 'menu/ayam-geprek-korek.jpg', TRUE),
(14, 3, NULL, 'Ayam Geprek Keju Mozarella', 'Ayam krispi gurih dengan lelehan keju mozzarella dan sambal bakar pedas gurih.', 780, 40, 22000.00, 'menu/ayam-geprek-mozarella.jpg', TRUE),
(15, 3, NULL, 'Bebek Goreng Sambal Ijo Gurih', 'Potongan bebek ungkep empuk berbumbu gurih digoreng garing dengan taburan sambal ijo khas Padang.', 740, 25, 27000.00, 'menu/bebek-goreng-ijo.jpg', TRUE),
(16, 3, NULL, 'Tahu Tempe Goreng Krispi & Sambal Terasi', 'Camilan pendamping tahu dan tempe goreng renyah dilengkapi cocolan sambal terasi teruji.', 260, 50, 8000.00, 'menu/tahu-tempe-krispi.jpg', TRUE),
(17, 3, 2, 'Paket Geprek Kenyang Praktis (Ayam + Nasi + Kol Goreng + Es Jeruk)', 'Paket makan praktis ayam geprek sambal korek lengkap dengan nasi pulen, kol goreng, dan es jeruk segar.', 860, 35, 23000.00, 'menu/paket-geprek-praktis.jpg', TRUE),

-- UMKM 4: Salad & Juice Corner Mas Dimas
(18, 4, NULL, 'Caesar Salad Ayam Panggang', 'Daun selada romaine segar, irisan dada ayam panggang, crouton renyah, dan saus caesar creamy.', 350, 30, 24000.00, 'menu/caesar-salad.jpg', TRUE),
(19, 4, NULL, 'Salad Buah Segar Dressing Yogurt Madu', 'Kombinasi potongan apel, melon, anggur, dan nata de coco berbalut yogurt plain dan madu alami.', 270, 35, 18000.00, 'menu/salad-buah-yogurt.jpg', TRUE),
(20, 4, NULL, 'Cold Pressed Juice Green Detox Booster', 'Jus murni perasan bayam jepang, apel hijau, nanas madu, dan lemon tanpa tambahan air atau gula.', 140, 40, 20000.00, 'menu/green-detox-juice.jpg', TRUE),
(21, 4, 3, 'Paket Detox Salad & Cold Pressed Juice 5 Hari', 'Paket langganan 5 hari berisi 1 box salad segar dan 1 botol cold-pressed juice setiap harinya.', 2350, 12, 195000.00, 'menu/paket-salad-juice-mingguan.jpg', TRUE);

-- -----------------------------------------------------------------------------
-- 6. TABEL flash_sale (FK: id_menu -> menu.id_menu)
-- -----------------------------------------------------------------------------
INSERT INTO public.flash_sale (id_flash_sale, id_menu, stok_sisa, kuantitas, tgl_flash_sale, waktu_mulai, waktu_selesai, harga_diskon) VALUES
(1, 19, 8, 15, CURRENT_DATE, '20:00:00', '22:00:00', 13500.00),
(2, 18, 5, 12, CURRENT_DATE, '20:00:00', '22:00:00', 18000.00),
(3, 20, 10, 15, CURRENT_DATE, '20:00:00', '22:00:00', 15000.00),
(4, 8, 4, 10, CURRENT_DATE, '20:00:00', '22:00:00', 31000.00),
(5, 7, 6, 12, CURRENT_DATE, '20:00:00', '22:00:00', 21000.00);

-- -----------------------------------------------------------------------------
-- 7. TABEL meal_plan (FK: id_user -> users.id_user)
-- -----------------------------------------------------------------------------
INSERT INTO public.meal_plan (id_plan, id_user, judul_plan, tanggal_mulai, tanggal_selesai) VALUES
(1, 2, 'Diet Sehat Minggu Ini', CURRENT_DATE + INTERVAL '1 day', CURRENT_DATE + INTERVAL '5 days'),
(2, 7, 'Paket Hemat Anak Kos', CURRENT_DATE + INTERVAL '1 day', CURRENT_DATE + INTERVAL '3 days'),
(3, 8, 'Menu Tanpa Kacang', CURRENT_DATE + INTERVAL '2 days', CURRENT_DATE + INTERVAL '6 days');

-- -----------------------------------------------------------------------------
-- 8. TABEL detail_meal_plan (FK: id_plan -> meal_plan, id_menu -> menu)
-- -----------------------------------------------------------------------------
INSERT INTO public.detail_meal_plan (id_detail_plan, id_plan, id_menu, jadwal_makan, waktu_makan) VALUES
(1, 1, 7, CURRENT_DATE + INTERVAL '1 day', 'Makan Siang'),
(2, 1, 9, CURRENT_DATE + INTERVAL '1 day', 'Makan Malam'),
(3, 1, 18, CURRENT_DATE + INTERVAL '2 days', 'Makan Siang'),
(4, 2, 1, CURRENT_DATE + INTERVAL '1 day', 'Makan Siang'),
(5, 2, 3, CURRENT_DATE + INTERVAL '2 days', 'Makan Malam'),
(6, 3, 10, CURRENT_DATE + INTERVAL '2 days', 'Makan Siang');

-- -----------------------------------------------------------------------------
-- 9. TABEL pesanan (FK: id_user -> users, id_umkm -> umkm, id_plan -> meal_plan)
-- -----------------------------------------------------------------------------
INSERT INTO public.pesanan (id_pesanan, id_user, id_umkm, id_plan, status_pesanan, total_pembayaran, biaya_admin, dana_dicairkan, tgl_mulai, tgl_selesai, metode_pembayaran, metode_pengiriman, jadwal_pengiriman, catatan, waktu_pembayaran) VALUES
(1, 2, 1, NULL, 'selesai', 35700.00, 1700.00, TRUE, NOW() - INTERVAL '5 days', NOW() - INTERVAL '5 days', 'QRIS', 'Ambil di Tempat', NOW() - INTERVAL '5 days', 'Sambal dipisah', NOW() - INTERVAL '5 days'),
(2, 7, 1, NULL, 'selesai', 23100.00, 1100.00, TRUE, NOW() - INTERVAL '4 days', NOW() - INTERVAL '4 days', 'Transfer Bank', 'Ambil di Tempat', NOW() - INTERVAL '4 days', NULL, NOW() - INTERVAL '4 days'),
(3, 2, 2, 1, 'selesai', 157500.00, 7500.00, FALSE, NOW() - INTERVAL '3 days', NOW() - INTERVAL '1 day', 'QRIS', 'Kurir Instan', NOW() - INTERVAL '3 days', 'Antar ke gerbang kost', NOW() - INTERVAL '3 days'),
(4, 8, 3, NULL, 'masak', 25200.00, 1200.00, FALSE, NOW(), NULL, 'QRIS', 'Ambil di Tempat', NOW() + INTERVAL '2 hours', 'Pedas sedang', NOW()),
(5, 7, 4, NULL, 'dibatalkan', 14175.00, 675.00, FALSE, NOW() - INTERVAL '2 days', NULL, 'Tunai', 'Ambil di Tempat', NOW() - INTERVAL '2 days', 'Dibatalkan oleh UMKM: stok buah habis', NOW() - INTERVAL '2 days'),
(6, 8, 2, 3, 'persiapan', 46200.00, 2200.00, FALSE, NOW() + INTERVAL '1 day', NOW() + INTERVAL '2 days', 'QRIS', 'Kurir Instan', NOW() + INTERVAL '1 day', '[PENGAJUAN_BATAL] Salah pilih jadwal pengiriman', NOW()),
(7, 2, 4, NULL, 'siap diambil', 18900.00, 900.00, FALSE, NOW(), NULL, 'QRIS', 'Ambil di Tempat', NOW() + INTERVAL '1 hour', NULL, NOW());

-- -----------------------------------------------------------------------------
-- 10. TABEL detail_pesanan (FK: id_pesanan -> pesanan, id_menu -> menu, id_flash_sale -> flash_sale)
-- -----------------------------------------------------------------------------
INSERT INTO public.detail_pesanan (id_detail, id_pesanan, id_menu, id_flash_sale, kuantitas, waktu, subtotal) VALUES
(1, 1, 1, NULL, 2, '12:00:00', 34000.00),
(2, 2, 2, NULL, 1, '08:00:00', 10000.00),
(3, 2, 3, NULL, 1, '12:00:00', 12000.00),
(4, 3, 11, NULL, 1, '12:00:00', 150000.00),
(5, 4, 13, NULL, 1, '12:00:00', 16000.00),
(6, 4, 16, NULL, 1, '12:00:00', 8000.00),
(7, 5, 19, 1, 1, '20:30:00', 13500.00),
(8, 6, 7, NULL, 1, '12:00:00', 28000.00),
(9, 6, 9, NULL, 1, '18:00:00', 16000.00),
(10, 7, 18, 2, 1, '20:15:00', 18000.00);

-- -----------------------------------------------------------------------------
-- 11. TABEL ulasan (FK: id_pesanan -> pesanan, id_user -> users)
-- -----------------------------------------------------------------------------
INSERT INTO public.ulasan (id_ulasan, id_pesanan, id_user, rating, ulasan, foto_ulasan, "timestamp") VALUES
(1, 1, 2, 5, 'Enak dan porsi pas banget buat anak kos!', NULL, NOW() - INTERVAL '4 days'),
(2, 2, 7, 4, 'Masakan rumahan enak, cuma nunggu agak lama.', NULL, NOW() - INTERVAL '3 days'),
(3, 3, 2, 2, 'Pengiriman terlambat dan makanan sudah dingin.', NULL, NOW() - INTERVAL '1 day');

-- -----------------------------------------------------------------------------
-- SINKRONISASI SEQUENCE AUTO-INCREMENT POSTGRESQL
-- (Penting agar INSERT berikutnya tanpa ID tidak bentrok primary key)
-- -----------------------------------------------------------------------------
SELECT setval(pg_get_serial_sequence('public.users', 'id_user'), COALESCE((SELECT MAX(id_user) FROM public.users), 1));
SELECT setval(pg_get_serial_sequence('public.jenis_menu', 'id'), COALESCE((SELECT MAX(id) FROM public.jenis_menu), 1));
SELECT setval(pg_get_serial_sequence('public.umkm', 'id_umkm'), COALESCE((SELECT MAX(id_umkm) FROM public.umkm), 1));
SELECT setval(pg_get_serial_sequence('public.profil_kesehatan', 'id_profil'), COALESCE((SELECT MAX(id_profil) FROM public.profil_kesehatan), 1));
SELECT setval(pg_get_serial_sequence('public.menu', 'id_menu'), COALESCE((SELECT MAX(id_menu) FROM public.menu), 1));
SELECT setval(pg_get_serial_sequence('public.flash_sale', 'id_flash_sale'), COALESCE((SELECT MAX(id_flash_sale) FROM public.flash_sale), 1));
SELECT setval(pg_get_serial_sequence('public.meal_plan', 'id_plan'), COALESCE((SELECT MAX(id_plan) FROM public.meal_plan), 1));
SELECT setval(pg_get_serial_sequence('public.detail_meal_plan', 'id_detail_plan'), COALESCE((SELECT MAX(id_detail_plan) FROM public.detail_meal_plan), 1));
SELECT setval(pg_get_serial_sequence('public.pesanan', 'id_pesanan'), COALESCE((SELECT MAX(id_pesanan) FROM public.pesanan), 1));
SELECT setval(pg_get_serial_sequence('public.detail_pesanan', 'id_detail'), COALESCE((SELECT MAX(id_detail) FROM public.detail_pesanan), 1));
SELECT setval(pg_get_serial_sequence('public.ulasan', 'id_ulasan'), COALESCE((SELECT MAX(id_ulasan) FROM public.ulasan), 1));

COMMIT;
