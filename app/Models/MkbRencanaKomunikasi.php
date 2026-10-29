<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MkbRencanaKomunikasi extends Model
{
    use HasFactory;

    protected $table = 'mkb_rencana_komunikasi';

    protected $fillable = [
        'mkb_konteks_id',
        'urutan',
        'informasi_disampaikan',
        'kategori_komunikasi',
        'pengirim',
        'penerima',
        'media_komunikasi',
        'waktu_frekuensi',
        'aktivitas',
        'tujuan',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function konteks(): BelongsTo
    {
        return $this->belongsTo(MkbKonteks::class, 'mkb_konteks_id');
    }
}
