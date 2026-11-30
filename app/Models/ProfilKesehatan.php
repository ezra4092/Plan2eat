<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProfilKesehatan extends Model
{
    use HasFactory;

    // Wajib ditambahkan agar Laravel tidak mencari kolom created_at & updated_at
    public $timestamps = false;

    protected $table = 'profil_kesehatan';
    protected $primaryKey = 'id_profil';

    // Pastikan semua kolom sesuai ERD terdaftar di sini
    protected $fillable = [
        'id_user',
        'riwayat_alergi',
        'jenis_diet',
        'catatan_khusus',
        'batas_budget',
    ];

    protected function casts(): array
    {
        return [
            'riwayat_alergi' => 'array',
            'batas_budget' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    /**
     * Mengubah data alergi dan jenis diet pelanggan menjadi daftar label badge ringkas.
     *
     * @return list<string>
     */
    public function getPreferenceBadges(): array
    {
        $badges = [];

        $alergiList = is_array($this->riwayat_alergi)
            ? $this->riwayat_alergi
            : (json_decode((string) $this->riwayat_alergi, true) ?: []);

        foreach ($alergiList as $rawAlergi) {
            $val = trim((string) $rawAlergi);
            if ($val === '') {
                continue;
            }

            $lower = strtolower($val);
            $label = match (true) {
                in_array($lower, ['kacang-kacangan', 'kacang', 'nut_free', 'nut free'], true) => 'Nut Free',
                in_array($lower, ['seafood', 'no_seafood', 'no seafood'], true) => 'No Seafood',
                in_array($lower, ['gluten', 'gluten_free', 'gluten free'], true) => 'Gluten Free',
                str_starts_with($lower, 'no ') || str_starts_with($lower, 'bebas ') || str_ends_with($lower, ' free') => ucwords($val),
                default => 'Bebas ' . $val,
            };

            $badges[] = $label;
        }

        $dietParts = array_filter(array_map('trim', explode(',', (string) ($this->jenis_diet ?? ''))));
        foreach ($dietParts as $part) {
            $lower = strtolower($part);
            $label = match (true) {
                in_array($lower, ['halal', 'halal_only', 'halal only'], true) => 'Halal Only',
                in_array($lower, ['low calorie', 'low_calorie'], true) => 'Low Calorie',
                $lower === 'vegetarian' => 'Vegetarian',
                default => ucwords($part),
            };

            $badges[] = $label;
        }

        return array_values(array_unique($badges));
    }
}