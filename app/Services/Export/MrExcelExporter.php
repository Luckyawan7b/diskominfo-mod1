<?php

namespace App\Services\Export;

use App\Models\MrKonteks;
use App\Services\Export\Contracts\KonteksExcelExporter;
use App\Services\Export\Support\ExcelStyleHelper;
use App\Services\Export\Support\ExportFilenameGenerator;
use App\Services\RiskMatrixCalculator;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MrExcelExporter implements KonteksExcelExporter
{
    private MrKonteks $konteks;

    private RiskMatrixCalculator $calculator;

    public function __construct(MrKonteks $konteks)
    {
        $this->konteks = $konteks->loadMissing([
            'layanan.creator',
            'strukturPelaksana',
            'sasaranUpr.sasaranNasional',
            'sasaranUpr.indikator',
            'risiko' => fn ($q) => $q->orderBy('prioritas_risiko')->orderBy('kode_risiko'),
            'risiko.perlakuan',
            'risiko.residual',
            'risiko.kolomTambahan',
            'risiko.layananDigital',
            'risiko.lampiran',
            'risiko.pemantauan' => fn ($q) => $q->orderBy('tahun')->orderBy('periode'),
            'risiko.pemantauan.lampiran',
        ]);

        $this->calculator = app(RiskMatrixCalculator::class);
    }

    public function filename(): string
    {
        return ExportFilenameGenerator::untukKonteksModul(
            'MR',
            $this->konteks->layanan,
            $this->konteks->tahun_penilaian,
            $this->konteks->nama_instansi
        );
    }

    public function buildSpreadsheet(): Spreadsheet
    {
        $spreadsheet = ExcelStyleHelper::siapkanSpreadsheet(
            new Spreadsheet,
            "Kertas Kerja Manajemen Risiko — {$this->konteks->nama_instansi} ({$this->konteks->tahun_penilaian})"
        );

        // Sheet 1: Konteks & Struktur Pelaksana (aktif secara default)
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle(ExcelStyleHelper::bersihkanJudulSheet('1. Konteks & Struktur'));
        $this->bangunSheetKonteksDanStruktur($sheet1);

        // Sheet 2: Sasaran UPR
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle(ExcelStyleHelper::bersihkanJudulSheet('2. Sasaran UPR'));
        $this->bangunSheetSasaranUpr($sheet2);

        // Sheet 3: Kertas Kerja Risiko
        $sheet3 = $spreadsheet->createSheet();
        $sheet3->setTitle(ExcelStyleHelper::bersihkanJudulSheet('3. Kertas Kerja Risiko'));
        $this->bangunSheetKertasKerjaRisiko($sheet3);

        // Sheet 4: Peta Risiko 5x5
        $sheet4 = $spreadsheet->createSheet();
        $sheet4->setTitle(ExcelStyleHelper::bersihkanJudulSheet('4. Peta Risiko 5x5'));
        $this->bangunSheetPetaRisiko($sheet4);

        // Sheet 5: Pemantauan Risiko
        $sheet5 = $spreadsheet->createSheet();
        $sheet5->setTitle(ExcelStyleHelper::bersihkanJudulSheet('5. Pemantauan Risiko'));
        $this->bangunSheetPemantauanRisiko($sheet5);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Sheet 1: Formulir 1, 3, dan 4 (Penetapan Konteks, Selera Risiko & Struktur Pelaksana)
     */
    private function bangunSheetKonteksDanStruktur(Worksheet $sheet): void
    {
        $layanan = $this->konteks->layanan;
        $struktur = $this->konteks->strukturPelaksana;

        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 1: MANAJEMEN RISIKO SPBE',
            'Formulir 1, 3 & 4: Penetapan Konteks, Struktur Pelaksana, dan Selera Risiko',
            [
                'Nama Instansi / Perangkat Daerah' => $this->konteks->nama_instansi,
                'Nama Unit Pemilik Risiko (UPR)' => $this->konteks->nama_upr,
                'Tugas Pokok UPR' => $this->konteks->tugas_upr,
                'Fungsi UPR' => $this->konteks->fungsi_upr,
                'Tahun Penilaian' => $this->konteks->tahun_penilaian,
                'Tahun Pelaksanaan' => $this->konteks->tahun_pelaksanaan ?: '-',
                'Batas Selera Risiko (Risk Appetite)' => $this->konteks->selera_risiko.' ('.$this->calculator->label((int) $this->konteks->selera_risiko).')',
                'Nama Layanan' => $layanan?->nama_layanan ?: '-',
                'Deskripsi Layanan' => $layanan?->deskripsi_layanan ?: '-',
                'Target Pengguna Layanan' => $layanan?->target_pengguna ?: '-',
            ],
            4
        );

        // Seksi Formulir 3: Struktur Pelaksana
        $baris = ExcelStyleHelper::tulisJudulSeksi(
            $sheet,
            $baris,
            'Formulir 3: Struktur Pelaksana Manajemen Risiko',
            4
        );

        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, [
            'No',
            'Peran dalam Struktur Pelaksana',
            'Pejabat / Penanggung Jawab / Anggota',
            'Keterangan Peran',
        ]);

        $barisAwal = $baris;
        $dataStruktur = [
            [1, 'Pemilik Risiko', $struktur?->pemilik_risiko ?: '-', 'Pejabat pimpinan tertinggi pada Unit Pemilik Risiko'],
            [2, 'Koordinator Risiko', $struktur?->koordinator_risiko ?: '-', 'Pejabat yang mengoordinasikan pengelolaan risiko di tingkat UPR'],
            [3, 'Pengelola Risiko', $struktur?->pengelola_risiko ?: '-', 'Tim / pelaksana teknis pengelolaan dan pemantauan risiko'],
        ];

        foreach ($dataStruktur as [$no, $peran, $pejabat, $ket]) {
            $sheet->setCellValue("A{$baris}", $no);
            $sheet->setCellValue("B{$baris}", $peran);
            $sheet->setCellValue("C{$baris}", $pejabat);
            $sheet->setCellValue("D{$baris}", $ket);
            $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $baris++;
        }

        ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal}:D".($baris - 1));
        ExcelStyleHelper::sesuaikanLebarKolom($sheet, 4, 15, 55);
    }

    /**
     * Sheet 2: Formulir 2 (Penetapan Sasaran UPR & Indikator Kinerja)
     */
    private function bangunSheetSasaranUpr(Worksheet $sheet): void
    {
        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 1: MANAJEMEN RISIKO — SASARAN UPR',
            'Formulir 2: Penetapan Sasaran Unit Pemilik Risiko dan Indikator Kinerja',
            $this->metadataRingkas(),
            5
        );

        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, [
            'No',
            'Sasaran Pembangunan Nasional',
            'Sasaran UPR',
            'Indikator Kinerja',
            'Target Kinerja',
        ]);

        $sasaranList = $this->konteks->sasaranUpr;
        if ($sasaranList->isEmpty()) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, 5, 'Belum ada data Sasaran UPR yang diisi.');
            ExcelStyleHelper::sesuaikanLebarKolom($sheet, 5);

            return;
        }

        $barisAwal = $baris;
        $no = 1;
        foreach ($sasaranList as $sasaran) {
            $indikatorList = $sasaran->indikator;
            $teksNasional = $sasaran->sasaranNasional?->teks_sasaran ?: '-';
            $teksUpr = $sasaran->sasaran_upr ?: '-';

            if ($indikatorList->isEmpty()) {
                $sheet->setCellValue("A{$baris}", $no++);
                $sheet->setCellValue("B{$baris}", $teksNasional);
                $sheet->setCellValue("C{$baris}", $teksUpr);
                $sheet->setCellValue("D{$baris}", '-');
                $sheet->setCellValue("E{$baris}", '-');
                $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $baris++;

                continue;
            }

            foreach ($indikatorList as $indikator) {
                $sheet->setCellValue("A{$baris}", $no++);
                $sheet->setCellValue("B{$baris}", $teksNasional);
                $sheet->setCellValue("C{$baris}", $teksUpr);
                $sheet->setCellValue("D{$baris}", $indikator->indikator_kinerja ?: '-');
                $sheet->setCellValue("E{$baris}", $indikator->target_kinerja ?: '-');
                $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $baris++;
            }
        }

        ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal}:E".($baris - 1));
        ExcelStyleHelper::sesuaikanLebarKolom($sheet, 5, 10, 50);
    }

    /**
     * Sheet 3: Formulir 5–7 & Kolom Tambahan SPBE (Kertas Kerja Risiko Lengkap)
     */
    private function bangunSheetKertasKerjaRisiko(Worksheet $sheet): void
    {
        $headers = [
            'No',
            'Kode Risiko',
            'Kategori Risiko',
            'Sasaran Pembangunan Nasional',
            'Sasaran UPR',
            'Indikator Kinerja',
            'Peristiwa Risiko',
            'Penyebab',
            'Dampak',
            'Area Dampak',
            'Level Kemungkinan (1-5)',
            'Level Dampak (1-5)',
            'Besaran Risiko (1-25)',
            'Kategori Level Risiko',
            'Prioritas Risiko',
            'Melampaui Selera?',
            'Keputusan Perlakuan',
            'Deskripsi Detail Perlakuan',
            'Waktu Rencana Perlakuan',
            'Penanggung Jawab Perlakuan',
            'Lampiran Perlakuan',
            'Kemungkinan Residual',
            'Dampak Residual',
            'Besaran Residual',
            'Level Risiko Residual',
            'Keterangan Residual',
            'Layanan Pendukung (SPBE)',
            'Kategori Layanan Prioritas',
            'Pemilik Layanan',
            'Strategis / Operasional',
            'Lintas Sektor?',
            'IPPD Terkait',
            'Membutuhkan Perubahan?',
            'Perlu MKB?',
            'PIC Penyusunan MKB',
            'Target Waktu MKB',
        ];

        $totalKolom = count($headers);

        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 1: KERTAS KERJA MANAJEMEN RISIKO SPBE',
            'Formulir 5–7 & Kolom Tambahan SPBE: Identifikasi, Analisis, Evaluasi, Perlakuan, Residual, dan Atribut Layanan Digital',
            $this->metadataRingkas(),
            10
        );

        // Baris Group Header (Tingkat 1)
        $grupHeaders = [
            ['A', 'J', 'Formulir 5: Identifikasi Risiko'],
            ['K', 'P', 'Formulir 6: Analisis & Evaluasi Risiko Inherent'],
            ['Q', 'U', 'Formulir 7: Rencana Perlakuan Risiko'],
            ['V', 'Z', 'Target Risiko Residual'],
            ['AA', 'AJ', 'Kolom Tambahan SPBE & Kebutuhan MKB'],
        ];

        foreach ($grupHeaders as [$colStart, $colEnd, $labelGrup]) {
            $sheet->setCellValue("{$colStart}{$baris}", $labelGrup);
            $sheet->mergeCells("{$colStart}{$baris}:{$colEnd}{$baris}");
        }
        $kolomAkhir = Coordinate::stringFromColumnIndex($totalKolom);
        ExcelStyleHelper::terapkanStyleHeaderTabel($sheet, "A{$baris}:{$kolomAkhir}{$baris}");
        $sheet->getRowDimension($baris)->setRowHeight(22);
        $baris++;

        // Baris Kolom Header (Tingkat 2)
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers);

        $risikoList = $this->konteks->risiko;
        if ($risikoList->isEmpty()) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, $totalKolom, 'Belum ada data identifikasi risiko yang diisi.');
            ExcelStyleHelper::sesuaikanLebarKolom($sheet, $totalKolom);

            return;
        }

        $barisAwal = $baris;
        foreach ($risikoList->values() as $idx => $risiko) {
            $perlakuan = $risiko->perlakuan;
            $residual = $risiko->residual;
            $tambahan = $risiko->kolomTambahan;
            $digital = $risiko->layananDigital;

            $besaran = $risiko->besaran_risiko;
            $labelRisiko = $besaran !== null ? $this->calculator->label((int) $besaran) : '-';
            $melampaui = $besaran !== null
                ? ($this->calculator->melampauiSelera((int) $besaran, (int) $this->konteks->selera_risiko) ? 'Ya (Perlu Perlakuan)' : 'Tidak')
                : '-';

            $besaranRes = $residual?->besaran_risiko;
            $labelResidual = $besaranRes !== null ? $this->calculator->label((int) $besaranRes) : '-';

            $nilaiBaris = [
                $idx + 1,
                $risiko->kode_risiko ?: '-',
                $risiko->kategori_risiko ?: '-',
                $risiko->sasaran_pembangunan_nasional_snapshot ?: '-',
                $risiko->sasaran_upr_snapshot ?: '-',
                $risiko->indikator_kinerja_snapshot ?: '-',
                $risiko->peristiwa_risiko ?: '-',
                $risiko->penyebab ?: '-',
                $risiko->dampak ?: '-',
                $risiko->area_dampak ?: '-',
                $risiko->level_kemungkinan ?? '-',
                $risiko->level_dampak ?? '-',
                $besaran ?? '-',
                $labelRisiko,
                $risiko->prioritas_risiko ?? '-',
                $melampaui,
                $perlakuan?->keputusan_perlakuan ?: '-',
                $perlakuan?->deskripsi_detail_perlakuan ?: '-',
                $perlakuan?->waktu_rencana_perlakuan ?: '-',
                $perlakuan?->penanggung_jawab ?: '-',
                '', // Kolom U (index 21): diisi oleh tulisSelLampiran
                $residual?->level_kemungkinan ?? '-',
                $residual?->level_dampak ?? '-',
                $besaranRes ?? '-',
                $labelResidual,
                $residual?->keterangan_residual ?: '-',
                $tambahan?->layanan_pendukung ?: '-',
                $tambahan?->layanan_prioritas ?: '-',
                $tambahan?->pemilik_layanan ?: '-',
                $tambahan?->strategis_atau_operasional ?: '-',
                $tambahan ? ($tambahan->lintas_sektor ? 'Ya' : 'Tidak') : '-',
                $tambahan?->ippd_terkait ?: '-',
                $tambahan ? ($tambahan->membutuhkan_perubahan ? 'Ya' : 'Tidak') : '-',
                $digital && $digital->perlu_mkb !== null ? ($digital->perlu_mkb ? 'Ya' : 'Tidak') : '-',
                $digital?->pic ?: '-',
                $digital?->target_waktu_penyusunan ?: '-',
            ];

            foreach ($nilaiBaris as $colIdx => $val) {
                $colLetter = Coordinate::stringFromColumnIndex($colIdx + 1);
                $sheet->setCellValue("{$colLetter}{$baris}", $val);
            }

            // Lampiran risiko pada kolom U (kolom ke-21)
            ExcelStyleHelper::tulisSelLampiran($sheet, "U{$baris}", $risiko->lampiran);

            // Warnai sel Level Risiko Inherent (Kolom N) & Residual (Kolom Y)
            if ($labelRisiko !== '-') {
                ExcelStyleHelper::warnaiSelRisiko($sheet, "N{$baris}", $labelRisiko);
            }
            if ($labelResidual !== '-') {
                ExcelStyleHelper::warnaiSelRisiko($sheet, "Y{$baris}", $labelResidual);
            }

            $sheet->getStyle("A{$baris}:B{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("K{$baris}:P{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("V{$baris}:Y{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $baris++;
        }

        ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal}:{$kolomAkhir}".($baris - 1));
        ExcelStyleHelper::sesuaikanLebarKolom($sheet, $totalKolom, 12, 42);
    }

    /**
     * Sheet 4: Visualisasi Matriks Peta Risiko 5x5 (Inherent & Residual)
     */
    private function bangunSheetPetaRisiko(Worksheet $sheet): void
    {
        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 1: PETA RISIKO (MATRIKS 5x5)',
            'Visualisasi Sebaran Kode Risiko Inherent dan Risiko Residual berdasarkan Matriks 5x5 SPBE',
            $this->metadataRingkas(),
            6
        );

        // Kelompokkan kode risiko per koordinat [kemungkinan][dampak]
        $petaInherent = [];
        $petaResidual = [];

        foreach ($this->konteks->risiko as $risiko) {
            $kode = $risiko->kode_risiko ?: "#{$risiko->id}";
            if ($risiko->level_kemungkinan && $risiko->level_dampak) {
                $petaInherent[(int) $risiko->level_kemungkinan][(int) $risiko->level_dampak][] = $kode;
            }

            $res = $risiko->residual;
            if ($res && $res->level_kemungkinan && $res->level_dampak) {
                $petaResidual[(int) $res->level_kemungkinan][(int) $res->level_dampak][] = $kode;
            }
        }

        // 1. Matriks Risiko Inherent
        $baris = ExcelStyleHelper::tulisJudulSeksi(
            $sheet,
            $baris,
            'A. Matriks Peta Risiko Inherent (Sebelum Perlakuan) — Batas Selera Risiko: '.$this->konteks->selera_risiko,
            6
        );
        $baris = $this->renderGridMatriks5x5($sheet, $baris, $petaInherent);

        $baris++; // 1 baris spasi

        // 2. Matriks Risiko Residual
        $baris = ExcelStyleHelper::tulisJudulSeksi(
            $sheet,
            $baris,
            'B. Matriks Peta Risiko Residual (Setelah Perlakuan)',
            6
        );
        $this->renderGridMatriks5x5($sheet, $baris, $petaResidual);

        $sheet->getColumnDimension('A')->setWidth(26);
        foreach (['B', 'C', 'D', 'E', 'F'] as $col) {
            $sheet->getColumnDimension($col)->setWidth(24);
        }
    }

    /**
     * Render grid 5x5 ke dalam Worksheet dan kembalikan baris berikutnya.
     *
     * @param  array<int, array<int, list<string>>>  $sebaranKode
     */
    private function renderGridMatriks5x5(Worksheet $sheet, int $baris, array $sebaranKode): int
    {
        $labelKemungkinan = [
            5 => '5 — Hampir Pasti Terjadi',
            4 => '4 — Sering Terjadi',
            3 => '3 — Kadang Terjadi',
            2 => '2 — Jarang Terjadi',
            1 => '1 — Hampir Tidak Terjadi',
        ];

        $headers = [
            'Kemungkinan \\ Dampak',
            '1 — Tidak Signifikan',
            '2 — Kurang Signifikan',
            '3 — Cukup Signifikan',
            '4 — Signifikan',
            '5 — Sangat Signifikan / Bencana',
        ];

        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers);
        $barisAwalGrid = $baris;

        for ($k = 5; $k >= 1; $k--) {
            $sheet->setCellValue("A{$baris}", $labelKemungkinan[$k]);
            $sheet->getStyle("A{$baris}")->getFont()->setBold(true);
            $sheet->getStyle("A{$baris}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

            for ($d = 1; $d <= 5; $d++) {
                $colLetter = Coordinate::stringFromColumnIndex($d + 1);
                $besaran = (int) $this->calculator->hitung($k, $d);
                $labelZona = $this->calculator->label($besaran);
                $melampaui = $this->calculator->melampauiSelera($besaran, (int) $this->konteks->selera_risiko);
                $daftarKode = $sebaranKode[$k][$d] ?? [];

                $isiSel = "Skor {$besaran} ({$labelZona})".($melampaui ? ' *' : '');
                if (! empty($daftarKode)) {
                    $isiSel .= "\n[".implode(', ', $daftarKode).']';
                }

                $coord = "{$colLetter}{$baris}";
                $sheet->setCellValue($coord, $isiSel);
                ExcelStyleHelper::warnaiSelRisiko($sheet, $coord, $labelZona);
            }

            $sheet->getRowDimension($baris)->setRowHeight(40);
            $baris++;
        }

        $sheet->getStyle("A{$barisAwalGrid}:F".($baris - 1))->applyFromArray([
            'alignment' => [
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => ExcelStyleHelper::COLOR_BORDER],
                ],
            ],
        ]);

        return $baris;
    }

    /**
     * Sheet 5: Formulir 8 (Pemantauan Risiko Berkala Semester 1 & Semester 2)
     */
    private function bangunSheetPemantauanRisiko(Worksheet $sheet): void
    {
        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 1: PEMANTAUAN RISIKO BERKALA',
            'Formulir 8: Laporan Pemantauan Pelaksanaan Rencana Perlakuan Risiko (Semester 1 & Semester 2)',
            $this->metadataRingkas(),
            9
        );

        $headers = [
            'No',
            'Kode Risiko',
            'Peristiwa Risiko',
            'Rencana Perlakuan Risiko',
            'Tahun Pemantauan',
            'Periode Semester',
            'Hasil Pelaksanaan Perlakuan',
            'Data Dukung / Catatan',
            'Link Bukti Dukung',
        ];

        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers);

        $barisAwal = $baris;
        $no = 1;

        foreach ($this->konteks->risiko as $risiko) {
            foreach ($risiko->pemantauan as $pantau) {
                $labelPeriode = match ($pantau->periode) {
                    'semester_1' => 'Semester 1',
                    'semester_2' => 'Semester 2',
                    default => $pantau->periode ?: '-',
                };

                $sheet->setCellValue("A{$baris}", $no++);
                $sheet->setCellValue("B{$baris}", $risiko->kode_risiko ?: '-');
                $sheet->setCellValue("C{$baris}", $risiko->peristiwa_risiko ?: '-');
                $sheet->setCellValue("D{$baris}", $risiko->perlakuan?->deskripsi_detail_perlakuan ?: '-');
                $sheet->setCellValue("E{$baris}", $pantau->tahun ?: $this->konteks->tahun_penilaian);
                $sheet->setCellValue("F{$baris}", $labelPeriode);
                $sheet->setCellValue("G{$baris}", $pantau->hasil_pelaksanaan ?: '-');
                $sheet->setCellValue("H{$baris}", $pantau->data_dukung_catatan ?: '-');

                if ($pantau->link_bukti_dukung && $pantau->lampiran->isEmpty()) {
                    ExcelStyleHelper::setSelHyperlink($sheet, "I{$baris}", $pantau->link_bukti_dukung, $pantau->link_bukti_dukung);
                } elseif ($pantau->link_bukti_dukung && $pantau->lampiran->isNotEmpty()) {
                    $barisLampiran = [$pantau->link_bukti_dukung];
                    foreach ($pantau->lampiran as $lampiran) {
                        $urlLampiran = $lampiran->path_file ? url('storage/'.ltrim($lampiran->path_file, '/')) : null;
                        $barisLampiran[] = ($lampiran->nama_file ?: 'Lampiran').($urlLampiran ? " ({$urlLampiran})" : '');
                    }
                    ExcelStyleHelper::setSelHyperlink($sheet, "I{$baris}", implode("\n", $barisLampiran), $pantau->link_bukti_dukung);
                } elseif ($pantau->lampiran->isNotEmpty()) {
                    ExcelStyleHelper::tulisSelLampiran($sheet, "I{$baris}", $pantau->lampiran);
                } else {
                    $sheet->setCellValue("I{$baris}", '-');
                }

                $sheet->getStyle("A{$baris}:B{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$baris}:F{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $baris++;
            }
        }

        if ($no === 1) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headers), 'Belum ada catatan pemantauan risiko pada konteks ini.');
        } else {
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal}:I".($baris - 1));
        }

        ExcelStyleHelper::sesuaikanLebarKolom($sheet, count($headers), 12, 45);
    }

    /**
     * Metadata ringkas untuk ditampilkan di header Sheet 2 s/d Sheet 5.
     *
     * @return array<string, scalar|null>
     */
    private function metadataRingkas(): array
    {
        return [
            'Nama Instansi / UPR' => "{$this->konteks->nama_instansi} — {$this->konteks->nama_upr}",
            'Nama Layanan' => $this->konteks->layanan?->nama_layanan ?: '-',
            'Tahun Penilaian / Pelaksanaan' => $this->konteks->tahun_penilaian.' / '.($this->konteks->tahun_pelaksanaan ?: '-'),
            'Batas Selera Risiko' => $this->konteks->selera_risiko,
        ];
    }
}
