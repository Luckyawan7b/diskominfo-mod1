<?php

namespace App\Models;

use App\Services\MrpIdGenerator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MrpKueri extends Model
{
    use HasFactory, SoftDeletes;

    public const JENIS_PERTANYAAN = 'Pertanyaan';
    public const JENIS_KELUHAN    = 'Keluhan';
    public const JENIS_PELAPORAN  = 'Pelaporan';
    public const JENIS_MASUKAN    = 'Masukan';

    public const JENIS_OPTIONS = [
        self::JENIS_PERTANYAAN,
        self::JENIS_KELUHAN,
        self::JENIS_PELAPORAN,
        self::JENIS_MASUKAN,
    ];

    public const URGENSI_RENDAH = 'Rendah';
    public const URGENSI_SEDANG = 'Sedang';
    public const URGENSI_TINGGI = 'Tinggi';

    public const URGENSI_OPTIONS = [
        self::URGENSI_RENDAH,
        self::URGENSI_SEDANG,
        self::URGENSI_TINGGI,
    ];

    public const STATUS_DIAJUKAN     = 'Diajukan';
    public const STATUS_DITERIMA     = 'Diterima';
    public const STATUS_DIPROSES     = 'Diproses';
    public const STATUS_DIKEMBALIKAN = 'Dikembalikan';
    public const STATUS_DITOLAK      = 'Ditolak';
    public const STATUS_SELESAI      = 'Selesai';
    public const STATUS_DITUTUP      = 'Ditutup';

    public const STATUS_OPTIONS = [
        self::STATUS_DIAJUKAN,
        self::STATUS_DITERIMA,
        self::STATUS_DIPROSES,
        self::STATUS_DIKEMBALIKAN,
        self::STATUS_DITOLAK,
        self::STATUS_SELESAI,
        self::STATUS_DITUTUP,
    ];

    public const KANAL_LAIN_LAIN = 'Lain-lain';

    public const KANAL_MASUK_OPTIONS = [
        'WA',
        'Telepon',
        'Lentik',
        'Email',
        'Website',
        self::KANAL_LAIN_LAIN,
    ];

    /** Tabel 3a. Jenis Kueri */
    public const TABEL_3A_JENIS = [
        self::JENIS_PERTANYAAN => 'Digunakan ketika pengguna ingin meminta informasi, klarifikasi, atau penjelasan terkait layanan. Kueri ini biasanya belum menunjukkan adanya masalah, tetapi lebih kepada kebutuhan pengguna untuk memahami prosedur, persyaratan, status layanan, atau cara penggunaan layanan.',
        self::JENIS_KELUHAN    => 'Digunakan ketika pengguna menyampaikan ketidakpuasan terhadap layanan yang diterima, baik karena keterlambatan, kendala akses, respons yang kurang memadai, kesalahan layanan, atau pengalaman pengguna yang tidak sesuai harapan. Keluhan perlu ditindaklanjuti untuk menjaga kualitas layanan dan kepuasan pengguna.',
        self::JENIS_PELAPORAN  => 'Digunakan ketika pengguna menyampaikan informasi mengenai suatu kejadian, gangguan, kesalahan sistem, pelanggaran, atau kondisi tertentu yang perlu diketahui dan ditangani oleh pengelola layanan. Pelaporan biasanya bersifat faktual dan membutuhkan verifikasi atau tindak lanjut dari pihak terkait.',
        self::JENIS_MASUKAN    => 'Digunakan ketika pengguna memberikan saran, ide, rekomendasi, atau usulan perbaikan terhadap layanan. Masukan tidak selalu membutuhkan penyelesaian langsung, tetapi penting sebagai bahan evaluasi dan peningkatan kualitas layanan secara berkelanjutan.',
    ];

    /** Tabel 3b. Urgensi Kueri (Matriks Tingkat Urgensi per Jenis Kueri) */
    public const TABEL_3B_URGENSI = [
        self::URGENSI_RENDAH => [
            self::JENIS_PERTANYAAN => 'Pertanyaan umum tentang informasi layanan, alur, persyaratan, atau penggunaan fitur.',
            self::JENIS_KELUHAN    => 'Ketidaknyamanan ringan yang tidak menghambat pengguna menyelesaikan layanan.',
            self::JENIS_MASUKAN    => 'Saran umum untuk peningkatan layanan di masa mendatang.',
            self::JENIS_PELAPORAN  => 'Informasi atau temuan ringan yang belum berdampak langsung pada layanan.',
        ],
        self::URGENSI_SEDANG => [
            self::JENIS_PERTANYAAN => 'Pertanyaan terkait proses layanan yang sedang berjalan atau memiliki batas waktu tertentu.',
            self::JENIS_KELUHAN    => 'Keluhan yang mulai menghambat kelancaran pengguna, tetapi belum berdampak luas.',
            self::JENIS_MASUKAN    => 'Usulan perbaikan yang relevan dengan kendala layanan yang sering terjadi.',
            self::JENIS_PELAPORAN  => 'Pelaporan kendala yang memengaruhi sebagian pengguna, unit, atau proses layanan tertentu.',
        ],
        self::URGENSI_TINGGI => [
            self::JENIS_PERTANYAAN => 'Pertanyaan yang harus segera dijawab karena berkaitan dengan tenggat, kepatuhan, atau keputusan penting.',
            self::JENIS_KELUHAN    => 'Keluhan serius karena layanan tidak berjalan, pengguna terdampak signifikan, atau ada potensi eskalasi.',
            self::JENIS_MASUKAN    => 'Masukan kritis yang berkaitan dengan risiko layanan, keamanan, kepatuhan, atau dampak luas.',
            self::JENIS_PELAPORAN  => 'Pelaporan gangguan besar, kesalahan data, insiden keamanan, atau masalah yang menghambat layanan utama.',
        ],
    ];

    /** Tabel 3c. Status Kueri */
    public const TABEL_3C_STATUS = [
        self::STATUS_DIAJUKAN     => 'Kueri telah disampaikan oleh pengguna melalui kanal layanan dan tercatat sebagai pertanyaan, keluhan, pelaporan, atau masukan, tetapi belum diperiksa oleh pengelola layanan.',
        self::STATUS_DITERIMA     => 'Kueri telah diperiksa secara awal dan dinyatakan relevan untuk ditindaklanjuti oleh pengelola layanan sesuai jenisnya.',
        self::STATUS_DIPROSES     => 'Kueri sedang dianalisis, dijawab, diverifikasi, atau ditindaklanjuti oleh pengelola layanan maupun unit terkait. Untuk pertanyaan berarti sedang disiapkan jawaban; untuk keluhan dan pelaporan berarti sedang diperiksa; untuk masukan berarti sedang dikaji.',
        self::STATUS_DIKEMBALIKAN => 'Kueri dikembalikan kepada pengguna karena informasi yang disampaikan belum lengkap, kurang jelas, atau membutuhkan bukti/keterangan tambahan sebelum dapat diproses lebih lanjut.',
        self::STATUS_DITOLAK      => 'Kueri tidak dapat diproses karena tidak relevan dengan layanan, berada di luar kewenangan pengelola, tidak memenuhi ketentuan, atau tidak memiliki dasar informasi yang memadai untuk ditindaklanjuti.',
        self::STATUS_SELESAI      => 'Kueri telah ditangani sesuai kebutuhan, misalnya pertanyaan sudah dijawab, keluhan sudah ditindaklanjuti, pelaporan sudah diverifikasi atau diselesaikan, dan masukan sudah dicatat atau dikaji.',
        self::STATUS_DITUTUP      => 'Penanganan kueri telah selesai secara administratif, tidak memerlukan tindak lanjut tambahan, dan dapat digunakan sebagai arsip serta bahan evaluasi layanan.',
    ];

    protected $table = 'mrp_kueri';

    protected $fillable = [
        'mrp_konteks_id',
        'mrp_insiden_id',
        'id_kueri',
        'waktu_masuk',
        'cakupan_layanan',
        'id_pengguna',
        'email',
        'no_hp',
        'kanal_masuk',
        'judul',
        'jenis',
        'deskripsi',
        'bukti_tambahan',
        'url_bukti',
        'urgensi',
        'status',
        'pic',
        'respon',
        'waktu_update',
        'waktu_selesai',
        'realisasi_penyelesaian',
        'apakah_insiden',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'waktu_masuk'    => 'datetime',
        'waktu_update'   => 'datetime',
        'waktu_selesai'  => 'datetime',
        'apakah_insiden' => 'boolean',
    ];

    // ─── Relations ───────────────────────────────────────────────────────────

    public function konteks(): BelongsTo
    {
        return $this->belongsTo(MrpKonteks::class, 'mrp_konteks_id');
    }

    public function insiden(): BelongsTo
    {
        return $this->belongsTo(MrpInsiden::class, 'mrp_insiden_id');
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

    /**
     * Format pelapor sesuai tampilan Form 3b Excel: "ID_PENGGUNA (email)"
     */
    public function getIdentitasPelaporAttribute(): string
    {
        if (! empty($this->email)) {
            return "{$this->id_pengguna} ({$this->email})";
        }

        return (string) $this->id_pengguna;
    }

    // ─── Lifecycle Hooks ──────────────────────────────────────────────────────

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->id_kueri)) {
                $tahun = $model->waktu_masuk
                    ? (int) $model->waktu_masuk->format('Y')
                    : (int) ($model->konteks?->tahun_penilaian ?: date('Y'));
                $model->id_kueri = app(MrpIdGenerator::class)->generateKueriId($tahun);
            }

            if (! $model->apakah_insiden) {
                $model->mrp_insiden_id = null;
            }

            if (empty($model->realisasi_penyelesaian) && $model->waktu_masuk && $model->waktu_selesai) {
                $model->realisasi_penyelesaian = MrpIdGenerator::hitungRealisasiWaktu(
                    $model->waktu_masuk,
                    $model->waktu_selesai
                );
            }
        });

        static::updating(function (self $model) {
            if (! $model->apakah_insiden) {
                $model->mrp_insiden_id = null;
            }

            if (
                ($model->isDirty('waktu_masuk') || $model->isDirty('waktu_selesai'))
                && ! $model->isDirty('realisasi_penyelesaian')
            ) {
                $model->realisasi_penyelesaian = MrpIdGenerator::hitungRealisasiWaktu(
                    $model->waktu_masuk,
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
