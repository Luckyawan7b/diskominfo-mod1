<?php

namespace App\Models;

use App\Contracts\HasLayananContext;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class MkbKonteks extends Model implements HasLayananContext
{
    use HasFactory, SoftDeletes;

    public const JENIS_LAYANAN_OPTIONS = [
        'Publik',
        'Administrasi Pemerintahan',
        'Pendukung',
    ];

    public const KATEGORI_LAYANAN_OPTIONS = [
        'Sangat Kritis',
        'Kritis',
        'Menengah',
        'Rendah',
        'Tidak Kritis',
    ];

    public const PENGGUNA_UTAMA_OPTIONS = [
        'Masyarakat Umum',
        'Internal Pemda / OPD Lain',
        'Internal OPD',
        'Eksternal / KLDI Lain',
    ];

    protected $table = 'mkb_konteks';

    protected $fillable = [
        'layanan_id',
        'mr_layanan_digital_id',
        'tahun_penilaian',
        'nama_instansi',
        'id_layanan_prioritas',
        'nama_layanan_prioritas',
        'deskripsi_layanan',
        'ruang_lingkup_layanan',
        'jenis_layanan',
        'kategori_layanan',
        'pengguna_utama',
        'jumlah_pengguna',
        'target_ola',
        'keterkaitan_ekosistem_pemdi',
        'ekosistem_pemdi',
        'deskripsi_ekosistem_pemdi',
        'created_by',
        'deleted_by',
    ];

    protected $casts = [
        'tahun_penilaian' => 'integer',
    ];

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'layanan_id');
    }

    public function mrLayananDigital(): BelongsTo
    {
        return $this->belongsTo(MrLayananDigital::class, 'mr_layanan_digital_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    // ─── Tahap 1: Penetapan Konteks (Formulir 2 s/d 8.5) ────────────────────

    public function tim(): HasMany
    {
        return $this->hasMany(MkbTim::class, 'mkb_konteks_id')->orderBy('urutan');
    }

    public function timMkb(): HasMany
    {
        return $this->hasMany(MkbTim::class, 'mkb_konteks_id')
            ->where('jenis_tim', MkbTim::JENIS_TIM_MKB)
            ->orderBy('urutan');
    }

    public function timTanggapInsiden(): HasMany
    {
        return $this->hasMany(MkbTim::class, 'mkb_konteks_id')
            ->where('jenis_tim', MkbTim::JENIS_TANGGAP_INSIDEN)
            ->orderBy('urutan');
    }

    public function timPemulihanLayanan(): HasMany
    {
        return $this->hasMany(MkbTim::class, 'mkb_konteks_id')
            ->where('jenis_tim', MkbTim::JENIS_PEMULIHAN_LAYANAN)
            ->orderBy('urutan');
    }

    public function timOperasional(): HasMany
    {
        return $this->hasMany(MkbTim::class, 'mkb_konteks_id')
            ->where('jenis_tim', MkbTim::JENIS_OPERASIONAL)
            ->orderBy('urutan');
    }

    public function rencanaKomunikasi(): HasMany
    {
        return $this->hasMany(MkbRencanaKomunikasi::class, 'mkb_konteks_id')->orderBy('urutan');
    }

    public function kontak(): HasMany
    {
        return $this->hasMany(MkbKontak::class, 'mkb_konteks_id')->orderBy('urutan');
    }

    public function sumberDaya(): HasMany
    {
        return $this->hasMany(MkbSumberDaya::class, 'mkb_konteks_id')->orderBy('urutan');
    }

    public function sumberDayaSdm(): HasMany
    {
        return $this->hasMany(MkbSumberDaya::class, 'mkb_konteks_id')
            ->where('kategori', MkbSumberDaya::KATEGORI_SDM)
            ->orderBy('urutan');
    }

    public function sumberDayaFasilitas(): HasMany
    {
        return $this->hasMany(MkbSumberDaya::class, 'mkb_konteks_id')
            ->where('kategori', MkbSumberDaya::KATEGORI_FASILITAS_OPERASIONAL)
            ->orderBy('urutan');
    }

    public function sumberDayaTik(): HasMany
    {
        return $this->hasMany(MkbSumberDaya::class, 'mkb_konteks_id')
            ->where('kategori', MkbSumberDaya::KATEGORI_TIK)
            ->orderBy('urutan');
    }

    public function sumberDayaEksternalTi(): HasMany
    {
        return $this->hasMany(MkbSumberDaya::class, 'mkb_konteks_id')
            ->where('kategori', MkbSumberDaya::KATEGORI_EKSTERNAL_TI)
            ->orderBy('urutan');
    }

    public function aksesTik(): HasMany
    {
        return $this->hasMany(MkbAksesTik::class, 'mkb_konteks_id')->orderBy('urutan');
    }

    // ─── Tahap 2, 3, 4: BIA, Strategi, Uji Coba & Evaluasi (Formulir 9 s/d 13) ─

    public function kritikalitas(): HasOne
    {
        return $this->hasOne(MkbKritikalitas::class, 'mkb_konteks_id');
    }

    public function analisisDampak(): HasMany
    {
        return $this->hasMany(MkbAnalisisDampak::class, 'mkb_konteks_id')->orderBy('urutan');
    }

    public function strategiPemulihan(): HasManyThrough
    {
        return $this->hasManyThrough(
            MkbStrategiPemulihan::class,
            MkbAnalisisDampak::class,
            'mkb_konteks_id',
            'mkb_analisis_dampak_id',
            'id',
            'id'
        )->orderBy('mkb_strategi_pemulihan.urutan');
    }

    public function ujiCoba(): HasMany
    {
        return $this->hasMany(MkbUjiCoba::class, 'mkb_konteks_id');
    }

    public function evaluasi(): HasManyThrough
    {
        return $this->hasManyThrough(
            MkbEvaluasi::class,
            MkbUjiCoba::class,
            'mkb_konteks_id',
            'mkb_uji_coba_id',
            'id',
            'id'
        )->orderBy('mkb_evaluasi.urutan');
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

    public function isEditableByOperator(): bool
    {
        return true;
    }
}
