<?php

namespace App\Models;

use App\Services\MrpIdGenerator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MrpMasalah extends Model
{
    use HasFactory, SoftDeletes;

    public const PRIORITAS_RENDAH = 'Rendah';
    public const PRIORITAS_SEDANG = 'Sedang';
    public const PRIORITAS_TINGGI = 'Tinggi';

    public const PRIORITAS_OPTIONS = [
        self::PRIORITAS_RENDAH,
        self::PRIORITAS_SEDANG,
        self::PRIORITAS_TINGGI,
    ];

    public const STATUS_TERIDENTIFIKASI = 'Teridentifikasi';
    public const STATUS_DALAM_ANALISIS  = 'Dalam Analisis / Solusi Sementara';
    public const STATUS_SELESAI_DITUTUP = 'Selesai/Ditutup';

    public const STATUS_OPTIONS = [
        self::STATUS_TERIDENTIFIKASI,
        self::STATUS_DALAM_ANALISIS,
        self::STATUS_SELESAI_DITUTUP,
    ];

    /** Keterangan Prioritas Masalah (Form 3c) */
    public const PRIORITAS_KETERANGAN = [
        self::PRIORITAS_RENDAH => 'Masalah memiliki dampak terbatas dan tidak mengganggu layanan utama secara signifikan. Dari sisi pengelola layanan, masalah ini tetap perlu dicatat dan dianalisis, tetapi penanganannya dapat dilakukan sesuai antrean normal atau menjadi bagian dari perbaikan berkala.',
        self::PRIORITAS_SEDANG => 'Masalah berdampak pada kelancaran layanan atau berpotensi menyebabkan insiden berulang jika tidak ditangani. Pengelola layanan perlu melakukan analisis akar penyebab dan menyusun rencana perbaikan dalam waktu yang wajar agar masalah tidak berkembang menjadi gangguan yang lebih besar.',
        self::PRIORITAS_TINGGI => 'Masalah memiliki dampak besar terhadap layanan utama, banyak pengguna, keamanan, kepatuhan, atau keberlangsungan operasional. Masalah ini perlu diprioritaskan karena dapat memicu insiden besar, gangguan berulang, atau risiko signifikan bagi pengguna dan instansi.',
    ];

    /** Keterangan Status Masalah (Form 3c) */
    public const STATUS_KETERANGAN = [
        self::STATUS_TERIDENTIFIKASI => 'Masalah telah dikenali berdasarkan insiden berulang, laporan pengguna, hasil pemantauan, atau evaluasi layanan. Pada tahap ini, pengelola layanan mencatat masalah, mengumpulkan informasi awal, serta memahami pola, dampak, dan kemungkinan penyebabnya.',
        self::STATUS_DALAM_ANALISIS  => 'Masalah sedang dianalisis untuk menemukan akar penyebabnya. Apabila akar masalah belum dapat diselesaikan secara permanen, pengelola layanan dapat menerapkan solusi sementara agar layanan tetap dapat berjalan, dampak terhadap pengguna berkurang, dan insiden tidak semakin meluas.',
        self::STATUS_SELESAI_DITUTUP => 'Akar masalah telah ditemukan dan tindakan perbaikan permanen telah dilakukan, atau masalah telah memiliki solusi yang dapat diterima. Status ini menunjukkan bahwa masalah tidak lagi memerlukan penanganan aktif, tetapi tetap dicatat sebagai bahan evaluasi dan pencegahan masalah serupa di masa depan.',
    ];

    protected $table = 'mrp_masalah';

    protected $fillable = [
        'mrp_konteks_id',
        'id_masalah',
        'diagnosa_akar_masalah',
        'deskripsi_akar_masalah',
        'prioritas',
        'solusi_sementara',
        'solusi_permanen',
        'target_waktu_selesai',
        'status',
        'apakah_memerlukan_perubahan',
        'deskripsi_perubahan',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'target_waktu_selesai'        => 'date',
        'apakah_memerlukan_perubahan' => 'boolean',
    ];

    // ─── Relations ───────────────────────────────────────────────────────────

    public function konteks(): BelongsTo
    {
        return $this->belongsTo(MrpKonteks::class, 'mrp_konteks_id');
    }

    public function insiden(): HasMany
    {
        return $this->hasMany(MrpInsiden::class, 'mrp_masalah_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    // ─── Lifecycle Hooks ──────────────────────────────────────────────────────

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->id_masalah)) {
                $tahun = (int) ($model->konteks?->tahun_penilaian ?: date('Y'));
                $model->id_masalah = app(MrpIdGenerator::class)->generateMasalahId($tahun);
            }

            if (! $model->apakah_memerlukan_perubahan) {
                $model->deskripsi_perubahan = null;
            }
        });

        static::updating(function (self $model) {
            if (! $model->apakah_memerlukan_perubahan) {
                $model->deskripsi_perubahan = null;
            }

            if (auth()->check() && ! $model->isDirty('updated_by')) {
                $model->updated_by = auth()->id();
            }
        });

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
