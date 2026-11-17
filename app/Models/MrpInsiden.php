<?php

namespace App\Models;

use App\Services\MrpIdGenerator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MrpInsiden extends Model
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

    public const STATUS_DILAPORKAN       = 'Dilaporkan';
    public const STATUS_DALAM_PENANGANAN = 'Dalam Penanganan';
    public const STATUS_SELESAI          = 'Selesai';

    public const STATUS_OPTIONS = [
        self::STATUS_DILAPORKAN,
        self::STATUS_DALAM_PENANGANAN,
        self::STATUS_SELESAI,
    ];

    /** Tabel 3e. Prioritas Insiden */
    public const TABEL_3E_PRIORITAS = [
        self::PRIORITAS_RENDAH => 'Insiden berdampak terbatas dan tidak mengganggu layanan utama secara signifikan. Pengguna masih dapat menggunakan layanan atau memiliki alternatif sementara. Dari sisi pengelola layanan, insiden ini dapat ditangani sesuai antrean normal karena tidak menimbulkan risiko besar terhadap operasional maupun kepentingan pengguna.',
        self::PRIORITAS_SEDANG => 'Insiden mulai mengganggu kelancaran layanan, pekerjaan pengguna, atau proses operasional tertentu, tetapi belum menyebabkan layanan utama berhenti sepenuhnya. Pengelola layanan perlu memantau dan menindaklanjuti dalam waktu wajar agar gangguan tidak meluas atau meningkat menjadi insiden serius.',
        self::PRIORITAS_TINGGI => 'Insiden berdampak langsung pada keberlangsungan layanan utama, banyak pengguna, pelayanan publik, keamanan, kepatuhan, atau proses penting organisasi. Insiden ini harus menjadi prioritas utama pengelola layanan karena keterlambatan penanganan dapat menimbulkan dampak luas bagi pengguna maupun instansi.',
    ];

    /** Tabel 3f. Status Insiden */
    public const TABEL_3F_STATUS = [
        self::STATUS_DILAPORKAN       => 'Insiden telah disampaikan oleh pengguna atau terdeteksi oleh pengelola layanan, tetapi belum ditangani lebih lanjut. Pada tahap ini, pengelola layanan perlu mencatat insiden, memeriksa informasi awal, dan memastikan insiden benar-benar berkaitan dengan gangguan layanan.',
        self::STATUS_DALAM_PENANGANAN => 'Insiden sedang diverifikasi, dianalisis, dan ditindaklanjuti oleh pengelola layanan atau unit teknis terkait. Pada tahap ini dapat dilakukan identifikasi penyebab, pemberian solusi sementara, eskalasi, atau pemulihan layanan agar dampak insiden dapat dikurangi.',
        self::STATUS_SELESAI          => 'Insiden telah ditangani dan layanan telah kembali berjalan normal atau solusi telah diberikan kepada pengguna. Status ini menunjukkan bahwa insiden tidak lagi memerlukan tindak lanjut teknis utama, meskipun tetap dapat dicatat sebagai bahan evaluasi dan pencegahan insiden berulang.',
    ];

    protected $table = 'mrp_insiden';

    protected $fillable = [
        'mrp_konteks_id',
        'mrp_masalah_id',
        'id_insiden',
        'waktu_terdeteksi',
        'deskripsi_insiden',
        'prioritas',
        'diagnosa_awal',
        'eskalasi',
        'tindakan',
        'target_waktu_selesai',
        'status',
        'waktu_selesai',
        'realisasi_penyelesaian',
        'apakah_berulang',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'waktu_terdeteksi'     => 'datetime',
        'target_waktu_selesai' => 'datetime',
        'waktu_selesai'        => 'datetime',
        'apakah_berulang'      => 'boolean',
    ];

    // ─── Relations ───────────────────────────────────────────────────────────

    public function konteks(): BelongsTo
    {
        return $this->belongsTo(MrpKonteks::class, 'mrp_konteks_id');
    }

    public function masalah(): BelongsTo
    {
        return $this->belongsTo(MrpMasalah::class, 'mrp_masalah_id');
    }

    public function kueriAsal(): HasMany
    {
        return $this->hasMany(MrpKueri::class, 'mrp_insiden_id');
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
            if (empty($model->id_insiden)) {
                $tahun = $model->waktu_terdeteksi
                    ? (int) $model->waktu_terdeteksi->format('Y')
                    : (int) ($model->konteks?->tahun_penilaian ?: date('Y'));
                $model->id_insiden = app(MrpIdGenerator::class)->generateInsidenId($tahun);
            }

            if (empty($model->realisasi_penyelesaian) && $model->waktu_terdeteksi && $model->waktu_selesai) {
                $model->realisasi_penyelesaian = MrpIdGenerator::hitungRealisasiWaktu(
                    $model->waktu_terdeteksi,
                    $model->waktu_selesai
                );
            }
        });

        static::updating(function (self $model) {
            if (
                ($model->isDirty('waktu_terdeteksi') || $model->isDirty('waktu_selesai'))
                && ! $model->isDirty('realisasi_penyelesaian')
            ) {
                $model->realisasi_penyelesaian = MrpIdGenerator::hitungRealisasiWaktu(
                    $model->waktu_terdeteksi,
                    $model->waktu_selesai
                );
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
