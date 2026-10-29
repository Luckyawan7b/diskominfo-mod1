<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RefKriteriaBia extends Model
{
    public const KATEGORI_DAMPAK_OPERASIONAL = 'dampak_operasional';
    public const KATEGORI_KETERGANTUNGAN_PENGGUNA = 'ketergantungan_pengguna';
    public const KATEGORI_SOLUSI_ALTERNATIF = 'solusi_alternatif';
    public const KATEGORI_KETERGANTUNGAN_SISTEM = 'ketergantungan_sistem';

    public const KATEGORI_LABELS = [
        self::KATEGORI_DAMPAK_OPERASIONAL => 'Dampak Operasional (Berdasarkan Waktu Gangguan)',
        self::KATEGORI_KETERGANTUNGAN_PENGGUNA => 'Ketergantungan Pengguna',
        self::KATEGORI_SOLUSI_ALTERNATIF => 'Ketersediaan Solusi Alternatif (Workaround)',
        self::KATEGORI_KETERGANTUNGAN_SISTEM => 'Ketergantungan Sistem dan Data',
    ];

    protected $table = 'ref_kriteria_bia';

    protected $fillable = [
        'kategori',
        'no_urut',
        'urutan_global',
        'kriteria',
        'bobot',
        'opsi_pilihan',
    ];

    protected $casts = [
        'no_urut' => 'integer',
        'urutan_global' => 'integer',
        'bobot' => 'integer',
        'opsi_pilihan' => 'array',
    ];

    public function kritikalitasDetails(): HasMany
    {
        return $this->hasMany(MkbKritikalitasDetail::class, 'ref_kriteria_bia_id');
    }
}
