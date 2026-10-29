<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MkbKontak extends Model
{
    use HasFactory;

    public const JENIS_INTERNAL = 'internal';
    public const JENIS_EKSTERNAL = 'eksternal';

    protected $table = 'mkb_kontak';

    protected $fillable = [
        'mkb_konteks_id',
        'jenis_kontak',
        'urutan',
        'nama',
        'jabatan',
        'organisasi',
        'alamat',
        'telepon',
        'email',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function konteks(): BelongsTo
    {
        return $this->belongsTo(MkbKonteks::class, 'mkb_konteks_id');
    }
}
