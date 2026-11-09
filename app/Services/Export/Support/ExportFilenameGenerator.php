<?php

namespace App\Services\Export\Support;

use App\Models\Layanan;
use Illuminate\Support\Str;

class ExportFilenameGenerator
{
    /**
     * Hasilkan nama file standar untuk export konteks modul:
     * {KODE_MODUL}_{ALIAS_DINAS}_{NAMA_LAYANAN}_{TAHUN}.xlsx
     */
    public static function untukKonteksModul(
        string $kodeModul,
        ?Layanan $layanan,
        int|string|null $tahunPenilaian = null,
        ?string $fallbackInstansi = null
    ): string {
        $modul = strtoupper(self::bersihkanSegmen($kodeModul ?: 'DOKUMEN'));
        $dinas = self::ekstrakSegmenDinas($layanan, $fallbackInstansi);
        $namaLayanan = self::bersihkanSegmen($layanan?->nama_layanan ?: 'LAYANAN', 40);
        $tahun = $tahunPenilaian ? (string) $tahunPenilaian : date('Y');

        return "{$modul}_{$dinas}_{$namaLayanan}_{$tahun}.xlsx";
    }

    /**
     * Hasilkan nama file untuk 00_Deskripsi_Layanan.xlsx di dalam bundel.
     */
    public static function untukDeskripsiLayanan(Layanan $layanan): string
    {
        $namaLayanan = self::bersihkanSegmen($layanan->nama_layanan ?: 'LAYANAN', 40);

        return "00_Deskripsi_Layanan_{$namaLayanan}.xlsx";
    }

    /**
     * Hasilkan nama file .zip untuk bundel 1 Layanan:
     * BUNDEL_SPBE_{ALIAS_DINAS}_{NAMA_LAYANAN}.zip
     */
    public static function untukBundelLayanan(Layanan $layanan): string
    {
        $dinas = self::ekstrakSegmenDinas($layanan);
        $namaLayanan = self::bersihkanSegmen($layanan->nama_layanan ?: 'LAYANAN', 40);

        return "BUNDEL_SPBE_{$dinas}_{$namaLayanan}.zip";
    }

    /**
     * Ekstrak alias atau nama dinas singkat dari creator Layanan atau fallback instansi.
     */
    public static function ekstrakSegmenDinas(?Layanan $layanan, ?string $fallbackInstansi = null): string
    {
        $creator = $layanan?->creator;
        $kandidat = $creator?->alias
            ?: $creator?->nama_dinas
            ?: $layanan?->unit_pelaksana
            ?: $fallbackInstansi
            ?: 'PEMDA';

        return self::bersihkanSegmen($kandidat, 25);
    }

    /**
     * Bersihkan teks menjadi segmen nama file huruf kapital dengan underscore.
     */
    public static function bersihkanSegmen(string $teks, int $maxLength = 50): string
    {
        $slug = Str::slug($teks, '_');
        $upper = strtoupper($slug);
        $trimmed = trim(substr($upper, 0, $maxLength), '_');

        return $trimmed !== '' ? $trimmed : 'DATA';
    }
}
