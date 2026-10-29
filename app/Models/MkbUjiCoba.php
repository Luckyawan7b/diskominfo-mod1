<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MkbUjiCoba extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'mkb_uji_coba';

    protected $fillable = [
        'mkb_konteks_id',
        'mkb_strategi_pemulihan_id',
        'kode_referensi',
        'judul_skenario',
        'daftar_insiden',
        'jenis_kejadian',
        'tujuan_uji',
        'jenis_uji',
        'tanggal_uji',
        'target_rto',
        'kriteria_keberhasilan',
        'deleted_by',
    ];

    protected $casts = [
        'tanggal_uji' => 'date',
    ];

    public function konteks(): BelongsTo
    {
        return $this->belongsTo(MkbKonteks::class, 'mkb_konteks_id');
    }

    public function strategiPemulihan(): BelongsTo
    {
        return $this->belongsTo(MkbStrategiPemulihan::class, 'mkb_strategi_pemulihan_id');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function langkah(): HasMany
    {
        return $this->hasMany(MkbUjiCobaLangkah::class, 'mkb_uji_coba_id')->orderBy('urutan');
    }

    public function evaluasi(): HasMany
    {
        return $this->hasMany(MkbEvaluasi::class, 'mkb_uji_coba_id')->orderBy('urutan');
    }

    protected static function booted(): void
    {
        static::deleting(function (self $model) {
            if ($model->isForceDeleting()) {
                return;
            }

            if (auth()->check()) {
                $model->deleted_by = auth()->id();
                $model->saveQuietly();
            }
        });
    }
}
