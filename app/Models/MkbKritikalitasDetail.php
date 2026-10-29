<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MkbKritikalitasDetail extends Model
{
    use HasFactory;

    protected $table = 'mkb_kritikalitas_detail';

    protected $fillable = [
        'mkb_kritikalitas_id',
        'ref_kriteria_bia_id',
        'pilihan',
        'skor_pilihan',
        'bobot',
        'nilai_tertimbang',
        'keterangan',
    ];

    protected $casts = [
        'skor_pilihan' => 'integer',
        'bobot' => 'integer',
        'nilai_tertimbang' => 'decimal:2',
    ];

    public function kritikalitas(): BelongsTo
    {
        return $this->belongsTo(MkbKritikalitas::class, 'mkb_kritikalitas_id');
    }

    public function kriteriaBia(): BelongsTo
    {
        return $this->belongsTo(RefKriteriaBia::class, 'ref_kriteria_bia_id');
    }
}
