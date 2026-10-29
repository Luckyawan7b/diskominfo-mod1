<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MkbUjiCobaLangkah extends Model
{
    use HasFactory;

    protected $table = 'mkb_uji_coba_langkah';

    protected $fillable = [
        'mkb_uji_coba_id',
        'urutan',
        'tujuan_langkah',
        'waktu_target',
        'aktivitas',
        'aksi_detail',
        'pic',
        'output_diharapkan',
        'waktu_aktual',
        'kondisi_aktual',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function ujiCoba(): BelongsTo
    {
        return $this->belongsTo(MkbUjiCoba::class, 'mkb_uji_coba_id');
    }
}
