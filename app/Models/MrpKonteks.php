<?php

namespace App\Models;

use App\Contracts\HasLayananContext;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MrpKonteks extends Model implements HasLayananContext
{
    use HasFactory, SoftDeletes;

    protected $table = 'mrp_konteks';

    protected $fillable = [
        'layanan_id',
        'tahun_penilaian',
        'created_by',
        'deleted_by',
    ];

    protected $casts = [
        'tahun_penilaian' => 'integer',
    ];

    // ─── Relations ───────────────────────────────────────────────────────────

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'layanan_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function permintaanLayanan(): HasMany
    {
        return $this->hasMany(MrpPermintaanLayanan::class, 'mrp_konteks_id');
    }

    public function kueri(): HasMany
    {
        return $this->hasMany(MrpKueri::class, 'mrp_konteks_id');
    }

    public function insiden(): HasMany
    {
        return $this->hasMany(MrpInsiden::class, 'mrp_konteks_id');
    }

    public function masalah(): HasMany
    {
        return $this->hasMany(MrpMasalah::class, 'mrp_konteks_id');
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /**
     * Ambil atau buat otomatis konteks MRP untuk layanan & tahun tertentu
     * (misal ketika laporan masuk dari form publik).
     */
    public static function untukLayananTahun(Layanan|int $layanan, ?int $tahun = null, ?int $createdBy = null): self
    {
        $layananModel = $layanan instanceof Layanan ? $layanan : Layanan::findOrFail($layanan);
        $tahunPenilaian = $tahun ?? (int) date('Y');

        return self::firstOrCreate(
            [
                'layanan_id'      => $layananModel->id,
                'tahun_penilaian' => $tahunPenilaian,
            ],
            [
                'created_by' => $createdBy ?? auth()->id() ?? $layananModel->created_by,
            ]
        );
    }

    public function isEditableByOperator(): bool
    {
        return true;
    }

    /**
     * Pada modul MRP, baik Operator pemilik layanan maupun Admin memiliki akses CRUD penuh.
     */
    public function isEditableBy(?User $user = null): bool
    {
        $user ??= auth()->user();

        if (! $user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isOperator() && $this->layanan?->created_by === $user->id;
    }

    // ─── Lifecycle Hooks ──────────────────────────────────────────────────────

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
}
