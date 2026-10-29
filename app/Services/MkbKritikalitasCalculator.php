<?php

namespace App\Services;

use App\Models\MkbKritikalitas;
use App\Models\RefKriteriaBia;

class MkbKritikalitasCalculator
{
    public const TOTAL_BOBOT = 144.0;

    /**
     * Rumus Excel Kolom K (Nilai): (Bobot / 100) * Skor Pilihan.
     */
    public function hitungNilaiTertimbang(int $bobot, int $skorPilihan): float
    {
        return round(($bobot / 100) * $skorPilihan, 2);
    }

    /**
     * Rumus Excel Sel J66:
     * IFS(K62>=70%, "DRP", K62>=40%, "BCP", K62<40%, "NON BCP/DRP")
     */
    public function tentukanKesimpulan(float $persentase): string
    {
        if ($persentase >= 70.0) {
            return MkbKritikalitas::KESIMPULAN_DRP;
        }

        if ($persentase >= 40.0) {
            return MkbKritikalitas::KESIMPULAN_BCP;
        }

        return MkbKritikalitas::KESIMPULAN_NON_BCP_DRP;
    }

    /**
     * Menghitung subtotal per kategori, total nilai, persentase, dan kesimpulan
     * dari kumpulan item yang memiliki kunci/properti:
     * - kategori ('dampak_operasional' | 'ketergantungan_pengguna' | 'solusi_alternatif' | 'ketergantungan_sistem')
     * - bobot (int)
     * - skor_pilihan (int) atau nilai_tertimbang (float)
     *
     * @param  iterable<int, array<string, mixed>|object>  $items
     * @return array{
     *     skor_dampak_operasional: float,
     *     skor_ketergantungan_pengguna: float,
     *     skor_solusi_alternatif: float,
     *     skor_ketergantungan_sistem: float,
     *     total_nilai: float,
     *     persentase_nilai: float,
     *     kesimpulan: string
     * }
     */
    public function hitungRekap(iterable $items): array
    {
        $subtotals = [
            RefKriteriaBia::KATEGORI_DAMPAK_OPERASIONAL => 0.0,
            RefKriteriaBia::KATEGORI_KETERGANTUNGAN_PENGGUNA => 0.0,
            RefKriteriaBia::KATEGORI_SOLUSI_ALTERNATIF => 0.0,
            RefKriteriaBia::KATEGORI_KETERGANTUNGAN_SISTEM => 0.0,
        ];

        foreach ($items as $item) {
            $data = is_array($item) ? $item : (array) $item;
            $kategori = $data['kategori'] ?? null;

            if (isset($data['nilai_tertimbang'])) {
                $nilai = (float) $data['nilai_tertimbang'];
            } else {
                $bobot = (int) ($data['bobot'] ?? 0);
                $skor = (int) ($data['skor_pilihan'] ?? 0);
                $nilai = $this->hitungNilaiTertimbang($bobot, $skor);
            }

            if ($kategori !== null && array_key_exists($kategori, $subtotals)) {
                $subtotals[$kategori] += $nilai;
            }
        }

        $skorDampak = round($subtotals[RefKriteriaBia::KATEGORI_DAMPAK_OPERASIONAL], 2);
        $skorPengguna = round($subtotals[RefKriteriaBia::KATEGORI_KETERGANTUNGAN_PENGGUNA], 2);
        $skorAlternatif = round($subtotals[RefKriteriaBia::KATEGORI_SOLUSI_ALTERNATIF], 2);
        $skorSistem = round($subtotals[RefKriteriaBia::KATEGORI_KETERGANTUNGAN_SISTEM], 2);

        $totalNilai = round($skorDampak + $skorPengguna + $skorAlternatif + $skorSistem, 2);
        $persentaseRasio = ($totalNilai / self::TOTAL_BOBOT) * 100;
        $persentaseNilai = round($persentaseRasio, 2);

        return [
            'skor_dampak_operasional' => $skorDampak,
            'skor_ketergantungan_pengguna' => $skorPengguna,
            'skor_solusi_alternatif' => $skorAlternatif,
            'skor_ketergantungan_sistem' => $skorSistem,
            'total_nilai' => $totalNilai,
            'persentase_nilai' => $persentaseNilai,
            'kesimpulan' => $this->tentukanKesimpulan($persentaseRasio),
        ];
    }

    /**
     * Menghitung ulang dan menyimpan rekap skor pada model MkbKritikalitas dari relasi details.
     */
    public function sinkronkanHeader(MkbKritikalitas $kritikalitas): MkbKritikalitas
    {
        $details = $kritikalitas->details()->with('kriteriaBia')->get();

        $items = $details->map(fn ($detail) => [
            'kategori' => $detail->kriteriaBia?->kategori,
            'bobot' => $detail->bobot,
            'skor_pilihan' => $detail->skor_pilihan,
            'nilai_tertimbang' => $detail->nilai_tertimbang,
        ]);

        $rekap = $this->hitungRekap($items);
        $kritikalitas->fill($rekap)->save();

        return $kritikalitas->refresh();
    }
}
