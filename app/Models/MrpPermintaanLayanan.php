<?php

namespace App\Models;

use App\Services\MrpIdGenerator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MrpPermintaanLayanan extends Model
{
    use HasFactory, SoftDeletes;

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

    public const PENCAPAIAN_TERCAPAI       = 'Tercapai';
    public const PENCAPAIAN_BELUM_TERCAPAI = 'Belum Tercapai';

    public const PENCAPAIAN_OPTIONS = [
        self::PENCAPAIAN_TERCAPAI,
        self::PENCAPAIAN_BELUM_TERCAPAI,
    ];

    public const KANAL_MASUK_OPTIONS = [
        'Website',
        'Aplikasi Mobile',
        'WhatsApp',
        'Loket MPP',
        'Email',
        'Telepon',
    ];

    /** Tabel 2a. Kategori Tingkat Urgensi Permintaan Layanan */
    public const TABEL_2A_URGENSI = [
        self::URGENSI_RENDAH => 'Pengajuan layanan memiliki kepentingan bagi pengaju, tetapi tidak bersifat mendesak dan tidak menimbulkan gangguan langsung terhadap pekerjaan utama, layanan publik, atau operasional organisasi. Dari sisi pengelola layanan, pengajuan ini dapat ditangani sesuai antrean normal karena dampaknya terbatas, misalnya permintaan informasi, konsultasi umum, pembaruan data minor, atau kebutuhan administratif tanpa batas waktu dekat.',
        self::URGENSI_SEDANG => 'Pengajuan layanan cukup penting bagi pengaju karena mulai memengaruhi kelancaran pekerjaan, penyelesaian tugas, atau pemenuhan kebutuhan layanan dalam waktu tertentu. Dari sisi pengelola layanan, pengajuan ini perlu dipantau dan ditindaklanjuti dalam batas waktu yang wajar agar tidak menghambat aktivitas pengguna atau berkembang menjadi masalah yang lebih besar.',
        self::URGENSI_TINGGI => 'Pengajuan layanan sangat penting dan mendesak bagi pengaju karena berdampak langsung pada pelaksanaan pekerjaan utama, pelayanan kepada masyarakat, pemenuhan tenggat waktu penting, kepatuhan regulasi, atau keberlangsungan operasional. Dari sisi pengelola layanan, pengajuan ini perlu diprioritaskan karena keterlambatan penanganan dapat menimbulkan dampak signifikan bagi pengguna, unit kerja, atau kualitas layanan secara keseluruhan.',
    ];

    /** Tabel 2b. Kategori Status Permintaan Layanan */
    public const TABEL_2B_STATUS = [
        self::STATUS_DIAJUKAN     => 'Pengajuan layanan telah dikirim oleh pengguna dan tercatat dalam sistem, tetapi belum dilakukan pemeriksaan atau tindak lanjut oleh pengelola layanan.',
        self::STATUS_DITERIMA     => 'Pengajuan telah diperiksa secara awal dan dinyatakan dapat diproses lebih lanjut oleh pengelola layanan.',
        self::STATUS_DIPROSES     => 'Pengajuan sedang ditindaklanjuti oleh pengelola layanan atau unit terkait sesuai kebutuhan layanan yang diajukan.',
        self::STATUS_DIKEMBALIKAN => 'Pengajuan dikembalikan kepada pengguna karena terdapat data, dokumen, atau informasi yang perlu diperbaiki atau dilengkapi sebelum dapat diproses kembali.',
        self::STATUS_DITOLAK      => 'Pengajuan tidak dapat diproses karena tidak memenuhi ketentuan, berada di luar cakupan layanan, atau tidak sesuai dengan persyaratan yang berlaku.',
        self::STATUS_SELESAI      => 'Pengajuan telah selesai ditangani dan hasil layanan telah diberikan kepada pengguna.',
        self::STATUS_DITUTUP      => 'Pengajuan telah dinyatakan selesai secara administratif, tidak memerlukan tindak lanjut tambahan, dan arsip penanganan dapat digunakan sebagai bahan evaluasi layanan.',
    ];

    protected $table = 'mrp_permintaan_layanan';

    protected $fillable = [
        'mrp_konteks_id',
        'id_request',
        'id_pengguna',
        'waktu_masuk',
        'cakupan_layanan',
        'email',
        'no_hp',
        'kanal_masuk',
        'url_persyaratan',
        'status',
        'pic',
        'urgensi',
        'tindakan',
        'waktu_update',
        'catatan',
        'sla_respon',
        'realisasi_respon',
        'pencapaian_respon',
        'sla_penyelesaian',
        'realisasi_penyelesaian',
        'pencapaian_penyelesaian',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'waktu_masuk'  => 'datetime',
        'waktu_update' => 'datetime',
    ];

    // ─── Relations ───────────────────────────────────────────────────────────

    public function konteks(): BelongsTo
    {
        return $this->belongsTo(MrpKonteks::class, 'mrp_konteks_id');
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
            if (empty($model->id_request)) {
                $tahun = $model->waktu_masuk
                    ? (int) $model->waktu_masuk->format('Y')
                    : (int) ($model->konteks?->tahun_penilaian ?: date('Y'));
                $model->id_request = app(MrpIdGenerator::class)->generateRequestId($tahun);
            }
        });

        static::updating(function (self $model) {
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
