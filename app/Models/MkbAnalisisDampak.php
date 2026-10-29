<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class MkbAnalisisDampak extends Model
{
    use HasFactory, SoftDeletes;

    public const KATEGORI_DAMPAK_OPTIONS = [
        'Sangat Tinggi',
        'Tinggi',
        'Menengah',
        'Rendah',
    ];

    public const KATEGORI_KEBERLANGSUNGAN_OPTIONS = [
        'BCP',
        'DRP',
        'Hybrid',
    ];

    protected $table = 'mkb_analisis_dampak';

    protected $fillable = [
        'mkb_konteks_id',
        'urutan',
        'potensi_insiden',
        'modul_terkait',
        'mtpd',
        'rto',
        'rpo',
        'mbco',
        'kategori_dampak',
        'prioritas_pemulihan',
        'dep_manusia',
        'dep_informasi_data',
        'dep_bangunan_lingkungan',
        'dep_fasilitas_peralatan',
        'dep_sistem_tik',
        'dep_transportasi',
        'dep_pembiayaan_anggaran',
        'dep_mitra_pemasok',
        'kategori_keberlangsungan',
        'skenario_1',
        'skenario_2',
        'skenario_3',
        'deleted_by',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'prioritas_pemulihan' => 'integer',
    ];

    public function konteks(): BelongsTo
    {
        return $this->belongsTo(MkbKonteks::class, 'mkb_konteks_id');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function strategiPemulihan(): HasOne
    {
        return $this->hasOne(MkbStrategiPemulihan::class, 'mkb_analisis_dampak_id');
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
