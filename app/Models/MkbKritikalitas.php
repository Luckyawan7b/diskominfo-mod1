<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MkbKritikalitas extends Model
{
    use HasFactory;

    public const KESIMPULAN_DRP = 'DRP';
    public const KESIMPULAN_BCP = 'BCP';
    public const KESIMPULAN_NON_BCP_DRP = 'NON BCP/DRP';

    public const TOTAL_BOBOT_MAKSIMAL = 144;

    protected $table = 'mkb_kritikalitas';

    protected $fillable = [
        'mkb_konteks_id',
        'nama_layanan_tik',
        'instansi',
        'layanan_pendukung',
        'skor_dampak_operasional',
        'skor_ketergantungan_pengguna',
        'skor_solusi_alternatif',
        'skor_ketergantungan_sistem',
        'total_nilai',
        'persentase_nilai',
        'kesimpulan',
    ];

    protected $casts = [
        'skor_dampak_operasional' => 'decimal:2',
        'skor_ketergantungan_pengguna' => 'decimal:2',
        'skor_solusi_alternatif' => 'decimal:2',
        'skor_ketergantungan_sistem' => 'decimal:2',
        'total_nilai' => 'decimal:2',
        'persentase_nilai' => 'decimal:2',
    ];

    public function konteks(): BelongsTo
    {
        return $this->belongsTo(MkbKonteks::class, 'mkb_konteks_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(MkbKritikalitasDetail::class, 'mkb_kritikalitas_id');
    }
}
