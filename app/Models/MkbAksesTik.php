<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MkbAksesTik extends Model
{
    use HasFactory;

    protected $table = 'mkb_akses_tik';

    protected $fillable = [
        'mkb_konteks_id',
        'urutan',
        'sistem_tik',
        'tipe_akses',
        'komentar',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function konteks(): BelongsTo
    {
        return $this->belongsTo(MkbKonteks::class, 'mkb_konteks_id');
    }
}
