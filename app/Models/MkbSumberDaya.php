<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MkbSumberDaya extends Model
{
    use HasFactory;

    public const KATEGORI_SDM = 'sdm';
    public const KATEGORI_FASILITAS_OPERASIONAL = 'fasilitas_operasional';
    public const KATEGORI_TIK = 'tik';
    public const KATEGORI_EKSTERNAL_TI = 'eksternal_ti';

    public const KATEGORI_LABELS = [
        self::KATEGORI_SDM => 'Formulir 8.1. Rencana Persyaratan Sumber Daya Manusia',
        self::KATEGORI_FASILITAS_OPERASIONAL => 'Formulir 8.2. Rencana Persyaratan Sumber Daya Fasilitas dan Pendukung - Operasional',
        self::KATEGORI_TIK => 'Formulir 8.3. Rencana Persyaratan Sumber Daya TIK',
        self::KATEGORI_EKSTERNAL_TI => 'Formulir 8.5. Rencana Kebutuhan Sumber Daya - Eksternal - TI',
    ];

    protected $table = 'mkb_sumber_daya';

    protected $fillable = [
        'mkb_konteks_id',
        'kategori',
        'urutan',
        'nama_sumber_daya',
        'kuantitas',
        'sumber_penyedia',
        'strategi_mitigasi',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function konteks(): BelongsTo
    {
        return $this->belongsTo(MkbKonteks::class, 'mkb_konteks_id');
    }
}
