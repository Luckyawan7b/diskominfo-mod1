<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MkbTim extends Model
{
    use HasFactory;

    public const JENIS_TIM_MKB = 'tim_mkb';
    public const JENIS_TANGGAP_INSIDEN = 'tanggap_insiden';
    public const JENIS_PEMULIHAN_LAYANAN = 'pemulihan_layanan';
    public const JENIS_OPERASIONAL = 'operasional';

    public const JENIS_TIM_LABELS = [
        self::JENIS_TIM_MKB => 'Formulir 2. Struktur Wewenang dan Tanggung Jawab Tim MKB',
        self::JENIS_TANGGAP_INSIDEN => 'Formulir 3. Pelaksana Tanggap Insiden',
        self::JENIS_PEMULIHAN_LAYANAN => 'Formulir 4. Pelaksana Pemulihan Layanan Digital',
        self::JENIS_OPERASIONAL => 'Formulir 5. Pelaksana Operasional',
    ];

    public const WEWENANG_TIM_MKB_OPTIONS = [
        'Sekretaris Daerah',
        'Fungsi Perencanaan',
        'Fungsi Organisasi dan Tata Laksana',
        'Fungsi SDM',
        'Fungsi Teknologi, Informasi dan Komunikasi',
        'Fungsi Pengelola Layanan Digital',
        'Fungsi Pemilik Layanan',
        'Fungsi Pengawasan Internal',
    ];

    protected $table = 'mkb_tim';

    protected $fillable = [
        'mkb_konteks_id',
        'jenis_tim',
        'urutan',
        'nama',
        'jabatan_tanggung_jawab',
        'wewenang',
        'uraian_tugas',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function konteks(): BelongsTo
    {
        return $this->belongsTo(MkbKonteks::class, 'mkb_konteks_id');
    }
}
