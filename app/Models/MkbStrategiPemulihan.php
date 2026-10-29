<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MkbStrategiPemulihan extends Model
{
    use HasFactory;

    public const KATEGORI_PEMULIHAN_OPTIONS = [
        'BCP',
        'DRP',
        'Hybrid',
    ];

    protected $table = 'mkb_strategi_pemulihan';

    protected $fillable = [
        'mkb_analisis_dampak_id',
        'urutan',
        'jenis_kejadian',
        'kategori_pemulihan',
        'metode_pemulihan',
        'langkah_pemulihan',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function analisisDampak(): BelongsTo
    {
        return $this->belongsTo(MkbAnalisisDampak::class, 'mkb_analisis_dampak_id');
    }

    public function ujiCoba(): HasMany
    {
        return $this->hasMany(MkbUjiCoba::class, 'mkb_strategi_pemulihan_id');
    }

    protected static function booted(): void
    {
        static::saving(function (self $model) {
            if (empty($model->kategori_pemulihan) && $model->mkb_analisis_dampak_id) {
                $dampak = $model->relationLoaded('analisisDampak')
                    ? $model->analisisDampak
                    : MkbAnalisisDampak::find($model->mkb_analisis_dampak_id);

                if ($dampak && ! empty($dampak->kategori_keberlangsungan)) {
                    $model->kategori_pemulihan = $dampak->kategori_keberlangsungan;
                }
            }
        });
    }
}
