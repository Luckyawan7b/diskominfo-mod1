<?php

namespace App\Services;

use App\Models\MrpInsiden;
use App\Models\MrpKueri;
use App\Models\MrpMasalah;
use App\Models\MrpPermintaanLayanan;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * MrpIdGenerator
 *
 * Menghasilkan kode unik otomatis untuk ke-4 formulir Modul Manajemen Relasi Pengguna (MRP):
 * - Form 2  (Permintaan Layanan) : SR-{TAHUN}-{NNN}   (contoh: SR-2026-001)
 * - Form 3a (Kueri)              : Q-{TAHUN}-{NNN}    (contoh: Q-2026-001)
 * - Form 3b (Manajemen Insiden)  : INC-{TAHUN}-{NNN}  (contoh: INC-2026-001)
 * - Form 3c (Manajemen Masalah)  : PRB-{TAHUN}-{NNN}  (contoh: PRB-2026-001)
 *
 * Juga menyediakan utilitas kalkulasi durasi 'Realisasi Waktu Penyelesaian' (X Jam Y Menit).
 */
class MrpIdGenerator
{
    public const PREFIX_REQUEST = 'SR';
    public const PREFIX_KUERI   = 'Q';
    public const PREFIX_INSIDEN = 'INC';
    public const PREFIX_MASALAH = 'PRB';

    public function generateRequestId(?int $tahun = null): string
    {
        return $this->generateForModel(
            MrpPermintaanLayanan::class,
            'id_request',
            self::PREFIX_REQUEST,
            $tahun ?? (int) date('Y')
        );
    }

    public function generateKueriId(?int $tahun = null): string
    {
        return $this->generateForModel(
            MrpKueri::class,
            'id_kueri',
            self::PREFIX_KUERI,
            $tahun ?? (int) date('Y')
        );
    }

    public function generateInsidenId(?int $tahun = null): string
    {
        return $this->generateForModel(
            MrpInsiden::class,
            'id_insiden',
            self::PREFIX_INSIDEN,
            $tahun ?? (int) date('Y')
        );
    }

    public function generateMasalahId(?int $tahun = null): string
    {
        return $this->generateForModel(
            MrpMasalah::class,
            'id_masalah',
            self::PREFIX_MASALAH,
            $tahun ?? (int) date('Y')
        );
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function generateForModel(string $modelClass, string $column, string $prefix, int $tahun): string
    {
        $fullPrefix = "{$prefix}-{$tahun}-";

        $tertinggi = $modelClass::withTrashed()
            ->where($column, 'like', $fullPrefix . '%')
            ->pluck($column)
            ->map(fn (string $kode) => preg_match('/-(\d+)$/', $kode, $m) ? (int) $m[1] : 0)
            ->max() ?? 0;

        $seq = $tertinggi + 1;
        do {
            $kandidat = $fullPrefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            $ada = $modelClass::withTrashed()->where($column, $kandidat)->exists();
            $seq++;
        } while ($ada);

        return $kandidat;
    }

    /**
     * Hitung durasi waktu penyelesaian dalam format "X Jam Y Menit" (misal: "08 Jam 00 Menit" atau "3 Jam 38 Menit").
     */
    public static function hitungRealisasiWaktu(
        CarbonInterface|string|null $waktuMulai,
        CarbonInterface|string|null $waktuSelesai
    ): ?string {
        if (! $waktuMulai || ! $waktuSelesai) {
            return null;
        }

        $mulai = $waktuMulai instanceof CarbonInterface ? $waktuMulai : Carbon::parse($waktuMulai);
        $selesai = $waktuSelesai instanceof CarbonInterface ? $waktuSelesai : Carbon::parse($waktuSelesai);

        if ($selesai->lessThan($mulai)) {
            return null;
        }

        $totalMenit = (int) $mulai->diffInMinutes($selesai);
        $jam = intdiv($totalMenit, 60);
        $menit = $totalMenit % 60;

        return sprintf('%d Jam %02d Menit', $jam, $menit);
    }
}
