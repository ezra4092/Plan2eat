<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pesanan extends Model
{
    use HasFactory;

    public const PENGAJUAN_BATAL_PREFIX = '[PENGAJUAN_BATAL] ';
    public const CANCELLED_BY_UMKM_PREFIX = 'Dibatalkan oleh UMKM: ';
    private const ORIGINAL_NOTE_MARKER = "\n[Catatan Awal]: ";

    protected $table = 'pesanan';
    protected $primaryKey = 'id_pesanan';
    public $timestamps = false;

    protected $fillable = [
        'id_user',
        'id_umkm',
        'id_plan',
        'status_pesanan',
        'total_pembayaran',
        'biaya_admin',
        'dana_dicairkan',
        'tgl_mulai',
        'tgl_selesai',
        'metode_pembayaran',
        'metode_pengiriman',
        'jadwal_pengiriman',
        'waktu_pembayaran',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tgl_mulai' => 'datetime',
            'tgl_selesai' => 'datetime',
            'jadwal_pengiriman' => 'datetime',
            'waktu_pembayaran' => 'datetime',
            'total_pembayaran' => 'decimal:2',
            'biaya_admin' => 'decimal:2',
            'dana_dicairkan' => 'boolean',
        ];
    }

    /**
     * Mengecek apakah pesanan sedang menunggu konfirmasi pembatalan oleh UMKM
     * menggunakan atribut catatan bawaan ERD tanpa menambah kolom baru.
     */
    public function isPendingCancellation(): bool
    {
        $statusLower = strtolower((string) $this->status_pesanan);
        if (in_array($statusLower, ['selesai', 'dibatalkan'], true)) {
            return false;
        }

        return str_starts_with((string) ($this->catatan ?? ''), self::PENGAJUAN_BATAL_PREFIX);
    }

    /**
     * Mengambil alasan pembatalan bersih dari atribut catatan.
     */
    public function getEffectiveCancellationReason(): ?string
    {
        $catatan = (string) ($this->catatan ?? '');
        if (str_starts_with($catatan, self::PENGAJUAN_BATAL_PREFIX)) {
            $body = substr($catatan, strlen(self::PENGAJUAN_BATAL_PREFIX));
            $parts = explode(self::ORIGINAL_NOTE_MARKER, $body, 2);

            return trim($parts[0]) !== '' ? trim($parts[0]) : null;
        }

        if (strtolower((string) $this->status_pesanan) === 'dibatalkan' && trim($catatan) !== '') {
            return trim($catatan);
        }

        return null;
    }

    /**
     * Mengambil catatan dapur pesanan yang aman ditampilkan tanpa prefix pengajuan batal.
     */
    public function getDisplayNote(): string
    {
        $catatan = trim((string) ($this->catatan ?? ''));
        if (! str_starts_with($catatan, self::PENGAJUAN_BATAL_PREFIX)) {
            return $catatan;
        }

        $body = substr($catatan, strlen(self::PENGAJUAN_BATAL_PREFIX));
        $parts = explode(self::ORIGINAL_NOTE_MARKER, $body, 2);

        return isset($parts[1]) ? trim($parts[1]) : '';
    }

    /**
     * Mencatat pengajuan pembatalan pelanggan agar menunggu konfirmasi UMKM.
     */
    public function markCancellationRequested(string $reason): void
    {
        $cleanReason = trim($reason);
        $existingNote = $this->getDisplayNote();

        $encoded = self::PENGAJUAN_BATAL_PREFIX . $cleanReason;
        if ($existingNote !== '') {
            $encoded .= self::ORIGINAL_NOTE_MARKER . $existingNote;
        }

        $this->update([
            'catatan' => $encoded,
        ]);
    }

    /**
     * Menandai pengajuan pembatalan disetujui UMKM dan pesanan resmi dibatalkan.
     */
    public function approveCancellation(): void
    {
        $reason = $this->getEffectiveCancellationReason() ?? 'Dibatalkan oleh pelanggan';

        $this->update([
            'status_pesanan' => 'dibatalkan',
            'catatan' => $reason,
        ]);
    }

    /**
     * Mengecek apakah pesanan dibatalkan langsung oleh UMKM.
     */
    public function isCancelledByUmkm(): bool
    {
        return strtolower((string) $this->status_pesanan) === 'dibatalkan'
            && str_starts_with((string) ($this->catatan ?? ''), self::CANCELLED_BY_UMKM_PREFIX);
    }

    /**
     * Membatalkan pesanan secara langsung oleh UMKM menggunakan atribut ERD yang sudah ada.
     */
    public function cancelByUmkm(string $reason): void
    {
        $cleanReason = trim($reason);

        $this->update([
            'status_pesanan' => 'dibatalkan',
            'catatan' => self::CANCELLED_BY_UMKM_PREFIX . $cleanReason,
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function umkm(): BelongsTo
    {
        return $this->belongsTo(Umkm::class, 'id_umkm', 'id_umkm');
    }

    public function mealPlan(): BelongsTo
    {
        return $this->belongsTo(MealPlan::class, 'id_plan', 'id_plan');
    }

    public function detailPesanan(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function ulasan(): HasOne
    {
        return $this->hasOne(Ulasan::class, 'id_pesanan', 'id_pesanan');
    }
}
