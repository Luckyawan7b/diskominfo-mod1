<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MkbEvaluasi extends Model
{
    use HasFactory;

    public const STATUS_OPTIONS = [
        'Direncanakan',
        'Dalam Proses',
        'Selesai',
        'Open',
        'Monitoring',
        'On Progress',
        'Closed',
    ];

    protected $table = 'mkb_evaluasi';

    protected $fillable = [
        'mkb_uji_coba_id',
        'urutan',
        'kode_referensi_uji',
        'hasil_uji_ringkasan',
        'pembelajaran',
        'kendala_hambatan',
        'rekomendasi_perbaikan',
        'jenis_perbaikan',
        'penanggung_jawab',
        'target_waktu',
        'status_tindak_lanjut',
        'catatan',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function ujiCoba(): BelongsTo
    {
        return $this->belongsTo(MkbUjiCoba::class, 'mkb_uji_coba_id');
    }
}
