<?php

namespace App\Services\Export\Support;

use App\Models\MrLampiran;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExcelStyleHelper
{
    public const COLOR_HEADER_BG = '1E3A8A';      // Biru tua kedinasan

    public const COLOR_HEADER_TEXT = 'FFFFFF';    // Putih

    public const COLOR_SUBHEADER_BG = 'DBEAFE';   // Biru muda lembut

    public const COLOR_SUBHEADER_TEXT = '1E3A8A'; // Biru tua

    public const COLOR_SECTION_BG = 'F1F5F9';     // Abu-abu terang (Slate 100)

    public const COLOR_BORDER = 'CBD5E1';         // Abu-abu border (Slate 300)

    public const COLOR_ZEBRA = 'F8FAFC';          // Abu-abu sangat muda untuk baris genap

    public const COLOR_LINK = '2563EB';           // Biru hyperlink

    /**
     * Konfigurasi properti dokumen dan default font pada Spreadsheet.
     */
    public static function siapkanSpreadsheet(Spreadsheet $spreadsheet, string $judulDokumen): Spreadsheet
    {
        $spreadsheet->getProperties()
            ->setCreator('SITERA — Sistem Tata Kelola Pemerintahan Digital Diskominfo')
            ->setLastModifiedBy('SITERA Diskominfo')
            ->setTitle($judulDokumen)
            ->setSubject($judulDokumen)
            ->setDescription('Dokumen Kertas Kerja Hasil Export Sistem SITERA Diskominfo');

        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);
        $spreadsheet->getDefaultStyle()->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

        return $spreadsheet;
    }

    /**
     * Sanitasi judul tab sheet agar mematuhi aturan Excel (maks 31 karakter, tanpa karakter terlarang).
     */
    public static function bersihkanJudulSheet(string $judul): string
    {
        $bersih = str_replace(['\\', '/', '?', '*', ':', '[', ']'], '-', trim($judul));
        $bersih = preg_replace('/\s+/', ' ', $bersih) ?? $bersih;
        $dipotong = mb_substr($bersih, 0, 31);

        return $dipotong !== '' ? $dipotong : 'Sheet';
    }

    /**
     * Tulis blok Header Identitas Kertas Kerja di bagian atas sheet dan kembalikan nomor baris kosong berikutnya.
     *
     * @param  array<string, scalar|null>  $metadata  Pasangan Label => Nilai
     */
    public static function tulisBlokIdentitas(
        Worksheet $sheet,
        string $judulUtama,
        string $subjudulFormulir,
        array $metadata = [],
        int $totalKolom = 8,
        int $barisMulai = 1
    ): int {
        $kolomAkhir = Coordinate::stringFromColumnIndex(max(2, $totalKolom));
        $baris = $barisMulai;

        // Baris 1: Judul Utama
        $sheet->setCellValue("A{$baris}", $judulUtama);
        $sheet->mergeCells("A{$baris}:{$kolomAkhir}{$baris}");
        $sheet->getStyle("A{$baris}:{$kolomAkhir}{$baris}")->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 13,
                'color' => ['rgb' => self::COLOR_HEADER_BG],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension($baris)->setRowHeight(22);
        $baris++;

        // Baris 2: Subjudul / Nomor Formulir
        $sheet->setCellValue("A{$baris}", $subjudulFormulir);
        $sheet->mergeCells("A{$baris}:{$kolomAkhir}{$baris}");
        $sheet->getStyle("A{$baris}:{$kolomAkhir}{$baris}")->applyFromArray([
            'font' => [
                'italic' => true,
                'size' => 10,
                'color' => ['rgb' => '475569'],
            ],
        ]);
        $sheet->getRowDimension($baris)->setRowHeight(18);
        $baris++;

        // Baris Metadata (Key - Value)
        if (! empty($metadata)) {
            $baris++; // 1 baris spasi
            $barisAwalMeta = $baris;
            foreach ($metadata as $label => $nilai) {
                $sheet->setCellValue("A{$baris}", $label);
                $sheet->setCellValue("B{$baris}", ($nilai !== null && $nilai !== '') ? (string) $nilai : '-');
                if ($totalKolom > 2) {
                    $sheet->mergeCells("B{$baris}:{$kolomAkhir}{$baris}");
                }
                $sheet->getStyle("A{$baris}")->getFont()->setBold(true);
                $sheet->getStyle("A{$baris}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB(self::COLOR_SECTION_BG);
                $baris++;
            }
            $barisAkhirMeta = $baris - 1;
            self::terapkanBorderTabel($sheet, "A{$barisAwalMeta}:{$kolomAkhir}{$barisAkhirMeta}");
        }

        return $baris + 1; // Beri 1 baris kosong sebelum tabel berikutnya
    }

    /**
     * Tulis sub-judul seksi di tengah-tengah sheet dan kembalikan baris berikutnya.
     */
    public static function tulisJudulSeksi(
        Worksheet $sheet,
        int $baris,
        string $judulSeksi,
        int $totalKolom = 8
    ): int {
        $kolomAkhir = Coordinate::stringFromColumnIndex(max(1, $totalKolom));
        $sheet->setCellValue("A{$baris}", $judulSeksi);
        if ($totalKolom > 1) {
            $sheet->mergeCells("A{$baris}:{$kolomAkhir}{$baris}");
        }
        $sheet->getStyle("A{$baris}:{$kolomAkhir}{$baris}")->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 11,
                'color' => ['rgb' => self::COLOR_SUBHEADER_TEXT],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => self::COLOR_SUBHEADER_BG],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => self::COLOR_BORDER],
                ],
            ],
        ]);
        $sheet->getRowDimension($baris)->setRowHeight(22);

        return $baris + 1;
    }

    /**
     * Tulis baris header tabel 1 tingkat dan terapkan styling header kedinasan.
     *
     * @param  list<string>  $headers
     */
    public static function tulisHeaderTabel(Worksheet $sheet, int $baris, array $headers): int
    {
        foreach ($headers as $idx => $teksHeader) {
            $kolom = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$kolom}{$baris}", $teksHeader);
        }

        $kolomAkhir = Coordinate::stringFromColumnIndex(max(1, count($headers)));
        self::terapkanStyleHeaderTabel($sheet, "A{$baris}:{$kolomAkhir}{$baris}");
        $sheet->getRowDimension($baris)->setRowHeight(26);

        return $baris + 1;
    }

    /**
     * Terapkan styling header tabel (latar biru tua, teks putih bold, center, wrap, border).
     */
    public static function terapkanStyleHeaderTabel(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 10,
                'color' => ['rgb' => self::COLOR_HEADER_TEXT],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => self::COLOR_HEADER_BG],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => self::COLOR_BORDER],
                ],
            ],
        ]);
    }

    /**
     * Terapkan border tipis & text-wrap pada rentang tabel data.
     */
    public static function terapkanBorderTabel(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'alignment' => [
                'vertical' => Alignment::VERTICAL_TOP,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => self::COLOR_BORDER],
                ],
            ],
        ]);
    }

    /**
     * Tulis baris placeholder "Belum ada data" jika koleksi kosong.
     */
    public static function tulisBarisKosong(
        Worksheet $sheet,
        int $baris,
        int $totalKolom,
        string $pesan = 'Belum ada data yang diisi pada bagian ini.'
    ): int {
        $kolomAkhir = Coordinate::stringFromColumnIndex(max(1, $totalKolom));
        $sheet->setCellValue("A{$baris}", $pesan);
        if ($totalKolom > 1) {
            $sheet->mergeCells("A{$baris}:{$kolomAkhir}{$baris}");
        }
        $sheet->getStyle("A{$baris}:{$kolomAkhir}{$baris}")->applyFromArray([
            'font' => [
                'italic' => true,
                'color' => ['rgb' => '64748B'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => self::COLOR_BORDER],
                ],
            ],
        ]);
        $sheet->getRowDimension($baris)->setRowHeight(22);

        return $baris + 1;
    }

    /**
     * Terapkan warna sel berdasarkan label Level Risiko (MR 4 level & MPR 3 level) atau Kategori Dampak MKB.
     */
    public static function warnaiSelRisiko(Worksheet $sheet, string $cellCoordinate, ?string $label): void
    {
        $palet = self::paletWarnaRisiko($label);
        if (! $palet) {
            return;
        }

        $sheet->getStyle($cellCoordinate)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => $palet['text']],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => $palet['bg']],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
    }

    /**
     * Kembalikan pasangan kode warna RGB [bg, text] untuk label risiko / kritikalitas.
     *
     * @return array{bg: string, text: string}|null
     */
    public static function paletWarnaRisiko(?string $label): ?array
    {
        if (! $label) {
            return null;
        }

        return match (strtoupper(trim($label))) {
            'RENDAH', 'TIDAK KRITIS', 'NON BCP/DRP', 'BERHASIL', 'DISETUJUI', 'SELESAI', 'CLOSED' => [
                'bg' => 'DCFCE7',
                'text' => '166534',
            ],
            'SEDANG', 'MENENGAH', 'BCP', 'HYBRID', 'DALAM PROSES', 'ON PROGRESS', 'MONITORING' => [
                'bg' => 'FEF9C3',
                'text' => '854D0E',
            ],
            'TINGGI', 'KRITIS' => [
                'bg' => 'FFEDD5',
                'text' => '9A3412',
            ],
            'SANGAT TINGGI', 'SANGAT KRITIS', 'DRP', 'TIDAK BERHASIL', 'TIDAK DISETUJUI' => [
                'bg' => 'FEE2E2',
                'text' => '991B1B',
            ],
            default => null,
        };
    }

    /**
     * Set sel sebagai Hyperlink aktif (untuk lampiran tunggal atau URL).
     */
    public static function setSelHyperlink(
        Worksheet $sheet,
        string $cellCoordinate,
        ?string $labelTampil,
        ?string $urlTarget
    ): void {
        if (! $urlTarget) {
            $sheet->setCellValue($cellCoordinate, $labelTampil ?: '-');

            return;
        }

        $teks = $labelTampil ?: $urlTarget;
        $sheet->setCellValue($cellCoordinate, $teks);

        // Hanya pasang hyperlink jika URL diawali http:// atau https://
        if (preg_match('#^https?://#i', $urlTarget)) {
            $sheet->getCell($cellCoordinate)->getHyperlink()->setUrl($urlTarget);
            $sheet->getStyle($cellCoordinate)->applyFromArray([
                'font' => [
                    'color' => ['rgb' => self::COLOR_LINK],
                    'underline' => true,
                ],
            ]);
        }
    }

    /**
     * Format koleksi MrLampiran ke dalam satu sel (mendukung hyperlink langsung ke lampiran pertama
     * dan menampilkan daftar lengkap nama file + URL jika lebih dari satu).
     *
     * @param  iterable<MrLampiran>  $lampiranCollection
     */
    public static function tulisSelLampiran(
        Worksheet $sheet,
        string $cellCoordinate,
        iterable $lampiranCollection
    ): void {
        $items = collect($lampiranCollection);
        if ($items->isEmpty()) {
            $sheet->setCellValue($cellCoordinate, '-');

            return;
        }

        if ($items->count() === 1) {
            $first = $items->first();
            $url = $first->path_file ? url('storage/'.ltrim($first->path_file, '/')) : null;
            self::setSelHyperlink($sheet, $cellCoordinate, $first->nama_file ?: 'Unduh Lampiran', $url);

            return;
        }

        // Jika banyak lampiran: tampilkan daftar bernomor beserta URL-nya, dan arahkan hyperlink sel ke file pertama
        $barisTeks = [];
        $firstUrl = null;
        foreach ($items->values() as $idx => $lampiran) {
            $url = $lampiran->path_file ? url('storage/'.ltrim($lampiran->path_file, '/')) : null;
            if ($idx === 0 && $url) {
                $firstUrl = $url;
            }
            $no = $idx + 1;
            $barisTeks[] = "{$no}. {$lampiran->nama_file}".($url ? " ({$url})" : '');
        }

        self::setSelHyperlink($sheet, $cellCoordinate, implode("\n", $barisTeks), $firstUrl);
    }

    /**
     * Atur lebar kolom secara proporsional berdasarkan isi sel dengan batas lebar minimum & maksimum
     * agar kolom narasi panjang tetap rapi dan ter-wrap.
     */
    public static function sesuaikanLebarKolom(
        Worksheet $sheet,
        int $totalKolom,
        int $minWidth = 12,
        int $maxWidth = 45
    ): void {
        $maxRow = min(200, $sheet->getHighestDataRow());

        for ($colIdx = 1; $colIdx <= $totalKolom; $colIdx++) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $panjangMaks = $minWidth;

            for ($row = 4; $row <= $maxRow; $row++) {
                $coord = "{$colLetter}{$row}";
                if (! $sheet->cellExists($coord)) {
                    continue;
                }
                $cell = $sheet->getCell($coord);
                if ($cell->isInMergeRange()) {
                    continue;
                }
                $nilai = (string) $cell->getValue();
                if ($nilai === '') {
                    continue;
                }
                // Ambil baris terpanjang jika multi-line
                foreach (explode("\n", $nilai) as $potongan) {
                    $len = mb_strlen($potongan) + 3;
                    if ($len > $panjangMaks) {
                        $panjangMaks = $len;
                    }
                }
            }

            $lebarFinal = max($minWidth, min($maxWidth, $panjangMaks));
            $sheet->getColumnDimension($colLetter)->setWidth($lebarFinal);
        }
    }
}
