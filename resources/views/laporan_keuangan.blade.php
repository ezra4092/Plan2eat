<!-- Tombol di Dashboard UMKM -->
<button onclick="bukaModalLaporan()" class="btn-laporan">
    📊 Laporan Keuangan
</button>

<!-- Modal/Dialog Background Blur (Awalnya Disembunyikan) -->
<div id="modalLaporan" class="modal-overlay">
    <div class="modal-content">
        <h3 style="margin-top: 0;">Unduh Laporan Keuangan</h3>
        <p style="color: #666; font-size: 14px; margin-bottom: 20px;">
            Pilih rentang waktu dan status pesanan yang ingin direkap.
        </p>
        
        <!-- Form mengirim GET request ke LaporanKeuanganController -->
        <form action="{{ route('umkm.laporan_keuangan') }}" method="GET">
            
            <div class="form-group">
                <label>Mulai Tanggal:</label>
                <input type="date" name="tanggal_awal" required>
            </div>
            
            <div class="form-group">
                <label>Sampai Tanggal:</label>
                <input type="date" name="tanggal_akhir" required>
            </div>
            
            <div class="form-group">
                <label>Status Pesanan:</label>
                <select name="status" required>
                    <option value="semua">Semua Status</option>
                    <option value="selesai">Selesai Saja</option>
                    <option value="berlangsung">Sedang Berlangsung (Persiapan/Masak/Diambil)</option>
                </select>
            </div>
            
            <div class="modal-actions">
                <button type="button" class="btn-batal" onclick="tutupModalLaporan()">Batal</button>
                <!-- Tombol type="submit" akan memicu form action dan langsung mengunduh file -->
                <button type="submit" class="btn-pilih" onclick="tutupModalLaporan()">Pilih & Unduh</button>
            </div>
        </form>
    </div>
</div>

<!-- Gaya CSS untuk tampilan Modal Blur -->
<!-- Script Javascript untuk buka/tutup modal -->
<script>
    function bukaModalLaporan() {
        document.getElementById('modalLaporan').style.display = 'flex';
    }
    function tutupModalLaporan() {
        document.getElementById('modalLaporan').style.display = 'none';
    }
</script>