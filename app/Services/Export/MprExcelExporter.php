<?php

namespace App\Services\Export;

use App\Models\MprKonteks;
use App\Services\Export\Contracts\KonteksExcelExporter;
use App\Services\Export\Support\ExcelStyleHelper;
use App\Services\Export\Support\ExportFilenameGenerator;
use App\Services\MprAlurResolver;
use App\Services\RiskMatrixCalculator;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MprExcelExporter implements KonteksExcelExporter
{
    private MprKonteks $konteks;

    private RiskMatrixCalculator $calculator;

    public function __construct(MprKonteks $konteks)
    {
        $this->konteks = $konteks->loadMissing([
            'layanan.creator',
            'analisisPrioritas.aspek',
            'analisisPrioritas.indikator',
            'perubahan.analisisPrioritas',
            'perubahan.klasifikasi',
            'perubahan.lingkup',
            'perubahan.analisisRisiko',
            'perubahan.analisisOrganisasi.ukuranKompleksitas',
            'perubahan.analisisOrganisasi.areas.area',
            'perubahan.analisisOrganisasi.areas.ukuranKompleksitas',
            'perubahan.analisisOrganisasi.areas.indikator',
            'perubahan.persetujuan',
            'perubahan.implementasi',
            'perubahan.sumberDaya',
            'perubahan.indikatorKeberhasilan',
            'perubahan.strategi.strategiIt',
            'perubahan.strategi.strategiOrganisasi',
            'perubahan.stakeholder.kategori',
            'perubahan.stakeholder.jenisResistensi',
            'perubahan.stakeholder.tingkatResistensi',
            'perubahan.komunikasi',
            'perubahan.pelatihan',
            'perubahan.evaluasi',
            'perubahan.logbook.lampiran',
        ]);

        $this->calculator = app(RiskMatrixCalculator::class);
    }

    public function filename(): string
    {
        return ExportFilenameGenerator::untukKonteksModul(
            'MPR',
            $this->konteks->layanan,
            $this->konteks->tahun_penilaian,
            $this->konteks->nama_instansi
        );
    }

    public function buildSpreadsheet(): Spreadsheet
    {
        $instansi = $this->konteks->nama_instansi ?: ($this->konteks->layanan?->creator?->nama_dinas ?: 'Perangkat Daerah');
        $spreadsheet = ExcelStyleHelper::siapkanSpreadsheet(
            new Spreadsheet,
            "Kertas Kerja Manajemen Perubahan — {$instansi} ({$this->konteks->tahun_penilaian})"
        );

        // Sheet 1: Form 1.1 & 1.2 Prioritas
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle(ExcelStyleHelper::bersihkanJudulSheet('1. Form 1.1 & 1.2 Prioritas'));
        $this->bangunSheetForm1KonteksDanPrioritas($sheet1);

        // Sheet 2: Form 1.3 Daftar Perubahan
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle(ExcelStyleHelper::bersihkanJudulSheet('2. Form 1.3 Daftar Perubahan'));
        $this->bangunSheetForm13DaftarPerubahan($sheet2);

        // Sheet 3: Form 2.A Analisis Risiko
        $sheet3 = $spreadsheet->createSheet();
        $sheet3->setTitle(ExcelStyleHelper::bersihkanJudulSheet('3. Form 2.A Analisis Risiko'));
        $this->bangunSheetForm2AAnalisisRisiko($sheet3);

        // Sheet 4: Form 2.B Dampak Organisasi
        $sheet4 = $spreadsheet->createSheet();
        $sheet4->setTitle(ExcelStyleHelper::bersihkanJudulSheet('4. Form 2.B Dampak Organisasi'));
        $this->bangunSheetForm2BDampakOrganisasi($sheet4);

        // Sheet 5: Form 3 Perencanaan
        $sheet5 = $spreadsheet->createSheet();
        $sheet5->setTitle(ExcelStyleHelper::bersihkanJudulSheet('5. Form 3 Perencanaan'));
        $this->bangunSheetForm3Perencanaan($sheet5);

        // Sheet 6: Form 4.0 Evaluasi
        $sheet6 = $spreadsheet->createSheet();
        $sheet6->setTitle(ExcelStyleHelper::bersihkanJudulSheet('6. Form 4.0 Evaluasi'));
        $this->bangunSheetForm4Evaluasi($sheet6);

        // Sheet 7: Form 5.0 Logbook
        $sheet7 = $spreadsheet->createSheet();
        $sheet7->setTitle(ExcelStyleHelper::bersihkanJudulSheet('7. Form 5.0 Logbook'));
        $this->bangunSheetForm5Logbook($sheet7);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Sheet 1: Formulir 1.1 (Konteks) & Formulir 1.2 (Analisis Prioritas Perubahan)
     */
    private function bangunSheetForm1KonteksDanPrioritas(Worksheet $sheet): void
    {
        $headers = [
            'No',
            'Nama Layanan Prioritas',
            'Kondisi yang Perlu Berubah',
            'Kondisi Saat Ini (As-Is)',
            'Kondisi Harapan (To-Be)',
            'Aspek PemDi Terkait',
            'Indikator PemDi Terkait',
            'Urutan / Skor Prioritas',
        ];

        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 3: MANAJEMEN PERUBAHAN SPBE — FORMULIR 1.1 & 1.2',
            'Formulir 1.1: Penetapan Konteks & Formulir 1.2: Analisis Prioritas Perubahan Layanan Digital',
            $this->metadataKonteks(),
            count($headers)
        );

        $baris = ExcelStyleHelper::tulisJudulSeksi(
            $sheet,
            $baris,
            'Formulir 1.2 — Analisis Prioritas Perubahan',
            count($headers)
        );

        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers);

        $prioritasList = $this->konteks->analisisPrioritas;
        if ($prioritasList->isEmpty()) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headers), 'Belum ada data Analisis Prioritas (Formulir 1.2).');
            ExcelStyleHelper::sesuaikanLebarKolom($sheet, count($headers));

            return;
        }

        $barisAwal = $baris;
        foreach ($prioritasList->values() as $idx => $item) {
            $aspekTeks = $item->aspek->pluck('nama')->filter()->implode('; ') ?: '-';
            $indikatorTeks = $item->indikator->pluck('nama')->filter()->implode('; ') ?: '-';

            $sheet->setCellValue("A{$baris}", $idx + 1);
            $sheet->setCellValue("B{$baris}", $item->nama_layanan_prioritas ?: '-');
            $sheet->setCellValue("C{$baris}", $item->kondisi_perlu_berubah ?: '-');
            $sheet->setCellValue("D{$baris}", $item->as_is ?: '-');
            $sheet->setCellValue("E{$baris}", $item->to_be ?: '-');
            $sheet->setCellValue("F{$baris}", $aspekTeks);
            $sheet->setCellValue("G{$baris}", $indikatorTeks);
            $sheet->setCellValue("H{$baris}", $item->prioritas ?? '-');

            $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("H{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $baris++;
        }

        ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal}:H".($baris - 1));
        ExcelStyleHelper::sesuaikanLebarKolom($sheet, count($headers), 12, 45);
    }

    /**
     * Sheet 2: Formulir 1.3 (Identifikasi & Daftar Perubahan)
     */
    private function bangunSheetForm13DaftarPerubahan(Worksheet $sheet): void
    {
        $headers = [
            'No',
            'ID Perubahan',
            'Acuan Analisis Prioritas',
            'Nama Layanan Digital',
            'Termasuk Layanan Prioritas?',
            'Detail Perubahan',
            'Unit Pemohon',
            'Klasifikasi Perubahan',
            'Lingkup Perubahan',
            'Wajib Analisis Teknis (2A)?',
            'Wajib Analisis Organisasi (2B)?',
            'Wajib Persetujuan?',
        ];

        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 3: MANAJEMEN PERUBAHAN — FORMULIR 1.3 (DAFTAR PERUBAHAN)',
            'Formulir 1.3: Identifikasi Permohonan Perubahan, Klasifikasi, dan Lingkup Perubahan',
            $this->metadataKonteks(),
            count($headers)
        );

        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers);

        $perubahanList = $this->konteks->perubahan;
        if ($perubahanList->isEmpty()) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headers), 'Belum ada data Permohonan Perubahan (Formulir 1.3).');
            ExcelStyleHelper::sesuaikanLebarKolom($sheet, count($headers));

            return;
        }

        $barisAwal = $baris;
        foreach ($perubahanList->values() as $idx => $p) {
            $resolver = ($p->klasifikasi && $p->lingkup) ? MprAlurResolver::untuk($p) : null;

            $nilaiBaris = [
                $idx + 1,
                $p->id_perubahan ?: '-',
                $p->analisisPrioritas?->kondisi_perlu_berubah ?: '-',
                $p->nama_layanan_digital ?: '-',
                $p->is_layanan_prioritas ? 'Ya' : 'Tidak',
                $p->detail_perubahan ?: '-',
                $p->unit_pemohon ?: '-',
                $p->klasifikasi?->nama ?: '-',
                $p->lingkup?->nama ?: '-',
                $resolver ? ($resolver->perluAnalisisTeknis() ? 'Wajib' : 'Tidak') : '-',
                $resolver ? ($resolver->perluAnalisisOrganisasi() ? 'Wajib' : 'Tidak') : '-',
                $resolver ? ($resolver->perluPersetujuan() ? 'Wajib' : 'Tidak') : '-',
            ];

            foreach ($nilaiBaris as $colIdx => $val) {
                $col = Coordinate::stringFromColumnIndex($colIdx + 1);
                $sheet->setCellValue("{$col}{$baris}", $val);
            }

            $sheet->getStyle("A{$baris}:B{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("J{$baris}:L{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $baris++;
        }

        $kolomAkhir = Coordinate::stringFromColumnIndex(count($headers));
        ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal}:{$kolomAkhir}".($baris - 1));
        ExcelStyleHelper::sesuaikanLebarKolom($sheet, count($headers), 12, 45);
    }

    /**
     * Sheet 3: Formulir 2.A (Analisis Risiko Teknis Perubahan & Persetujuan Teknis)
     */
    private function bangunSheetForm2AAnalisisRisiko(Worksheet $sheet): void
    {
        $headers = [
            'No',
            'ID Perubahan',
            'Nama Layanan Digital',
            'Kode Risiko',
            'Sumber Risiko',
            'Peristiwa Risiko',
            'Penyebab Risiko',
            'Level Kemungkinan (1-5)',
            'Level Dampak (1-5)',
            'Besaran Risiko (1-25)',
            'Level Risiko MPR (3 Level)',
            'Perencanaan Keberlangsungan',
            'Status Persetujuan Teknis',
            'PIC Penyetuju Teknis',
            'Tanggal Persetujuan',
            'Catatan Persetujuan',
        ];

        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 3: MANAJEMEN PERUBAHAN — FORMULIR 2.A (ANALISIS RISIKO TEKNIS)',
            'Formulir 2.A: Analisis Risiko Teknis Akibat Perubahan dan Persetujuan Analisis Teknis',
            $this->metadataKonteks(),
            10
        );

        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers);
        $barisAwal = $baris;
        $no = 1;

        foreach ($this->konteks->perubahan as $p) {
            $persetujuanTeknis = $p->persetujuan->firstWhere('tahap', 'analisis_teknis');

            foreach ($p->analisisRisiko as $risiko) {
                $besaran = $risiko->besaran_risiko;
                $labelMpr = $besaran !== null ? $this->calculator->labelMpr((int) $besaran) : '-';

                $nilaiBaris = [
                    $no++,
                    $p->id_perubahan ?: '-',
                    $p->nama_layanan_digital ?: '-',
                    $risiko->kode_risiko ?: '-',
                    $risiko->sumber_risiko ?: '-',
                    $risiko->risiko ?: '-',
                    $risiko->penyebab ?: '-',
                    $risiko->level_kemungkinan ?? '-',
                    $risiko->level_dampak ?? '-',
                    $besaran ?? '-',
                    $labelMpr,
                    $risiko->perencanaan_keberlangsungan ?: '-',
                    $persetujuanTeknis?->status ?: '-',
                    $persetujuanTeknis?->pic_penyetuju ?: '-',
                    $persetujuanTeknis?->tanggal?->format('Y-m-d') ?: '-',
                    $persetujuanTeknis?->catatan ?: '-',
                ];

                foreach ($nilaiBaris as $colIdx => $val) {
                    $col = Coordinate::stringFromColumnIndex($colIdx + 1);
                    $sheet->setCellValue("{$col}{$baris}", $val);
                }

                if ($labelMpr !== '-') {
                    ExcelStyleHelper::warnaiSelRisiko($sheet, "K{$baris}", $labelMpr);
                }
                if ($persetujuanTeknis?->status) {
                    ExcelStyleHelper::warnaiSelRisiko($sheet, "M{$baris}", $persetujuanTeknis->status);
                }

                $sheet->getStyle("A{$baris}:B{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D{$baris}:E{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("H{$baris}:K{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $baris++;
            }
        }

        if ($no === 1) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headers), 'Belum ada data Analisis Risiko Teknis (Formulir 2.A).');
        } else {
            $kolomAkhir = Coordinate::stringFromColumnIndex(count($headers));
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal}:{$kolomAkhir}".($baris - 1));
        }

        ExcelStyleHelper::sesuaikanLebarKolom($sheet, count($headers), 12, 42);
    }

    /**
     * Sheet 4: Formulir 2.B (Analisis Dampak Organisasi & Persetujuan Organisasi)
     */
    private function bangunSheetForm2BDampakOrganisasi(Worksheet $sheet): void
    {
        $headers = [
            'No',
            'ID Perubahan',
            'Nama Layanan Digital',
            'Rincian Penilaian 4 Area Dampak Organisasi & Indikator Terpilih',
            'Kesimpulan Ukuran Kompleksitas',
            'Rekomendasi Strategi Organisasi',
            'Status Persetujuan Organisasi',
            'PIC Penyetuju Organisasi',
            'Tanggal Persetujuan',
            'Catatan Persetujuan',
        ];

        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 3: MANAJEMEN PERUBAHAN — FORMULIR 2.B (ANALISIS DAMPAK ORGANISASI)',
            'Formulir 2.B: Penilaian Area Dampak Organisasi, Kesimpulan Kompleksitas, dan Persetujuan Analisis Organisasi',
            $this->metadataKonteks(),
            count($headers)
        );

        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers);
        $barisAwal = $baris;
        $no = 1;

        foreach ($this->konteks->perubahan as $p) {
            $org = $p->analisisOrganisasi;
            $persetujuanOrg = $p->persetujuan->firstWhere('tahap', 'analisis_organisasi');

            if (! $org && ! $persetujuanOrg) {
                continue;
            }

            $rincianArea = [];
            if ($org) {
                foreach ($org->areas as $areaRow) {
                    $namaArea = $areaRow->area?->nama ?: 'Area Dampak';
                    $kompleksitasArea = $areaRow->ukuranKompleksitas?->nama ?: 'Belum dinilai';
                    $indikatorList = $areaRow->indikator->pluck('teks')->filter()->implode('; ');
                    $rincianArea[] = "• {$namaArea}: [{$kompleksitasArea}]".($indikatorList ? " — {$indikatorList}" : '');
                }
            }

            $kesimpulan = $org?->ukuranKompleksitas?->nama ?: '-';

            $nilaiBaris = [
                $no++,
                $p->id_perubahan ?: '-',
                $p->nama_layanan_digital ?: '-',
                ! empty($rincianArea) ? implode("\n", $rincianArea) : '-',
                $kesimpulan,
                $org?->rekomendasi ?: '-',
                $persetujuanOrg?->status ?: '-',
                $persetujuanOrg?->pic_penyetuju ?: '-',
                $persetujuanOrg?->tanggal?->format('Y-m-d') ?: '-',
                $persetujuanOrg?->catatan ?: '-',
            ];

            foreach ($nilaiBaris as $colIdx => $val) {
                $col = Coordinate::stringFromColumnIndex($colIdx + 1);
                $sheet->setCellValue("{$col}{$baris}", $val);
            }

            if ($kesimpulan !== '-') {
                ExcelStyleHelper::warnaiSelRisiko($sheet, "E{$baris}", $kesimpulan);
            }
            if ($persetujuanOrg?->status) {
                ExcelStyleHelper::warnaiSelRisiko($sheet, "G{$baris}", $persetujuanOrg->status);
            }

            $sheet->getStyle("A{$baris}:B{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $baris++;
        }

        if ($no === 1) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headers), 'Belum ada data Analisis Dampak Organisasi (Formulir 2.B).');
        } else {
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal}:J".($baris - 1));
        }

        ExcelStyleHelper::sesuaikanLebarKolom($sheet, count($headers), 12, 50);
    }

    /**
     * Sheet 5: Formulir 3.1 s/d 3.5 (Perencanaan Implementasi, Strategi, Sumber Daya, Stakeholder, Komunikasi, Pelatihan)
     */
    private function bangunSheetForm3Perencanaan(Worksheet $sheet): void
    {
        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 3: MANAJEMEN PERUBAHAN — FORMULIR 3 (PERENCANAAN PERUBAHAN)',
            'Formulir 3.1 s/d 3.5: Jadwal Implementasi, Strategi IT/Organisasi, Sumber Daya, Stakeholder, Komunikasi & Pelatihan',
            $this->metadataKonteks(),
            13
        );

        // --- TABEL 3.1a & 3.2: Jadwal Implementasi, Strategi & Persetujuan Pelaksanaan ---
        $headersImpl = [
            'No',
            'ID Perubahan',
            'Nama Layanan Digital',
            'Tanggal Mulai',
            'Tanggal Selesai',
            'Jangka Waktu',
            'PIC Implementasi',
            'Strategi IT (3.2)',
            'Deskripsi Strategi IT',
            'Rollback Plan',
            'Strategi Organisasi (3.2)',
            'Detail Strategi Organisasi',
            'Persetujuan Pelaksanaan (Status & PIC)',
        ];

        $baris = ExcelStyleHelper::tulisJudulSeksi(
            $sheet,
            $baris,
            'Formulir 3.1 & 3.2 — Jadwal Implementasi, Strategi IT/Organisasi, dan Persetujuan Pelaksanaan',
            count($headersImpl)
        );
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headersImpl);

        $barisAwalImpl = $baris;
        $noImpl = 1;
        foreach ($this->konteks->perubahan as $p) {
            $impl = $p->implementasi;
            $strat = $p->strategi;
            $setujuPelaksanaan = $p->persetujuan->firstWhere('tahap', 'pelaksanaan');

            if (! $impl && ! $strat && ! $setujuPelaksanaan) {
                continue;
            }

            $infoPersetujuan = $setujuPelaksanaan
                ? trim(($setujuPelaksanaan->status ?: '-').' — '.($setujuPelaksanaan->pic_penyetuju ?: '-'))
                : '-';

            $nilai = [
                $noImpl++,
                $p->id_perubahan ?: '-',
                $p->nama_layanan_digital ?: '-',
                $impl?->tanggal_mulai?->format('Y-m-d') ?: '-',
                $impl?->tanggal_selesai?->format('Y-m-d') ?: '-',
                $impl?->jangka_waktu ?: '-',
                $impl?->pic_implementasi ?: '-',
                $strat?->strategiIt?->nama ?: '-',
                $strat?->deskripsi_strategi_it ?: '-',
                $strat?->rollback_plan ?: '-',
                $strat?->strategiOrganisasi?->nama ?: '-',
                $strat?->detail_strategi_organisasi ?: '-',
                $infoPersetujuan,
            ];

            foreach ($nilai as $colIdx => $val) {
                $col = Coordinate::stringFromColumnIndex($colIdx + 1);
                $sheet->setCellValue("{$col}{$baris}", $val);
            }
            $sheet->getStyle("A{$baris}:B{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $baris++;
        }

        if ($noImpl === 1) {
            $baris = ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headersImpl), 'Belum ada data Jadwal Implementasi & Strategi (Formulir 3.1 & 3.2).');
        } else {
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwalImpl}:M".($baris - 1));
        }

        $baris++; // spasi

        // --- TABEL 3.1b: Kebutuhan Sumber Daya & Anggaran ---
        $headersSd = [
            'No',
            'ID Perubahan',
            'Jenis Sumber Daya',
            'Deskripsi Sumber Daya',
            'Alokasi Anggaran (Rp)',
            'Skema Pembiayaan',
            'Penanggung Jawab (PIC)',
        ];
        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Formulir 3.1 — Kebutuhan Sumber Daya & Alokasi Anggaran', count($headersSd));
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headersSd);
        $barisAwalSd = $baris;
        $noSd = 1;

        foreach ($this->konteks->perubahan as $p) {
            foreach ($p->sumberDaya as $sd) {
                $sheet->setCellValue("A{$baris}", $noSd++);
                $sheet->setCellValue("B{$baris}", $p->id_perubahan ?: '-');
                $sheet->setCellValue("C{$baris}", $sd->jenis ?: '-');
                $sheet->setCellValue("D{$baris}", $sd->deskripsi ?: '-');
                $sheet->setCellValue("E{$baris}", $sd->alokasi_anggaran !== null ? number_format((float) $sd->alokasi_anggaran, 2, ',', '.') : '-');
                $sheet->setCellValue("F{$baris}", $sd->skema_pembiayaan ?: '-');
                $sheet->setCellValue("G{$baris}", $sd->pic ?: '-');
                $sheet->getStyle("A{$baris}:B{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $baris++;
            }
        }
        if ($noSd === 1) {
            $baris = ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headersSd), 'Belum ada data Sumber Daya (Formulir 3.1).');
        } else {
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwalSd}:G".($baris - 1));
        }

        $baris++;

        // --- TABEL 3.3: Pemetaan Stakeholder ---
        $headersSt = [
            'No',
            'ID Perubahan',
            'Nama Stakeholder',
            'Kategori Stakeholder',
            'Jenis Resistensi',
            'Tingkat Resistensi',
        ];
        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Formulir 3.3 — Pemetaan Pemangku Kepentingan (Stakeholder)', count($headersSt));
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headersSt);
        $barisAwalSt = $baris;
        $noSt = 1;

        foreach ($this->konteks->perubahan as $p) {
            foreach ($p->stakeholder as $st) {
                $sheet->setCellValue("A{$baris}", $noSt++);
                $sheet->setCellValue("B{$baris}", $p->id_perubahan ?: '-');
                $sheet->setCellValue("C{$baris}", $st->nama_stakeholder ?: '-');
                $sheet->setCellValue("D{$baris}", $st->kategori?->nama ?: '-');
                $sheet->setCellValue("E{$baris}", $st->jenisResistensi?->nama ?: '-');
                $sheet->setCellValue("F{$baris}", $st->tingkatResistensi?->nama ?: '-');
                $sheet->getStyle("A{$baris}:B{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $baris++;
            }
        }
        if ($noSt === 1) {
            $baris = ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headersSt), 'Belum ada data Pemetaan Stakeholder (Formulir 3.3).');
        } else {
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwalSt}:F".($baris - 1));
        }

        $baris++;

        // --- TABEL 3.4: Rencana Komunikasi ---
        $headersKom = [
            'No',
            'ID Perubahan',
            'Informasi yang Disampaikan',
            'Pengirim',
            'Target Audiens',
            'Media Komunikasi',
            'Periode Komunikasi',
        ];
        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Formulir 3.4 — Rencana Komunikasi Perubahan', count($headersKom));
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headersKom);
        $barisAwalKom = $baris;
        $noKom = 1;

        foreach ($this->konteks->perubahan as $p) {
            foreach ($p->komunikasi as $kom) {
                $sheet->setCellValue("A{$baris}", $noKom++);
                $sheet->setCellValue("B{$baris}", $p->id_perubahan ?: '-');
                $sheet->setCellValue("C{$baris}", $kom->informasi ?: '-');
                $sheet->setCellValue("D{$baris}", $kom->pengirim ?: '-');
                $sheet->setCellValue("E{$baris}", $kom->target_audiens ?: '-');
                $sheet->setCellValue("F{$baris}", $kom->media_komunikasi ?: '-');
                $sheet->setCellValue("G{$baris}", $kom->periode_komunikasi ?: '-');
                $sheet->getStyle("A{$baris}:B{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $baris++;
            }
        }
        if ($noKom === 1) {
            $baris = ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headersKom), 'Belum ada data Rencana Komunikasi (Formulir 3.4).');
        } else {
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwalKom}:G".($baris - 1));
        }

        $baris++;

        // --- TABEL 3.5: Rencana Pelatihan ---
        $headersPel = [
            'No',
            'ID Perubahan',
            'Nama Pelatihan',
            'Target Peserta',
            'Target Jumlah Peserta',
            'Metode Pelatihan',
            'Tanggal Pelaksanaan',
        ];
        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Formulir 3.5 — Rencana Pelatihan Perubahan', count($headersPel));
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headersPel);
        $barisAwalPel = $baris;
        $noPel = 1;

        foreach ($this->konteks->perubahan as $p) {
            foreach ($p->pelatihan as $pel) {
                $sheet->setCellValue("A{$baris}", $noPel++);
                $sheet->setCellValue("B{$baris}", $p->id_perubahan ?: '-');
                $sheet->setCellValue("C{$baris}", $pel->nama_pelatihan ?: '-');
                $sheet->setCellValue("D{$baris}", $pel->target_peserta ?: '-');
                $sheet->setCellValue("E{$baris}", $pel->target_jumlah ?? '-');
                $sheet->setCellValue("F{$baris}", $pel->metode_pelatihan ?: '-');
                $sheet->setCellValue("G{$baris}", $pel->tanggal_pelaksanaan?->format('Y-m-d') ?: '-');
                $sheet->getStyle("A{$baris}:B{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $baris++;
            }
        }
        if ($noPel === 1) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headersPel), 'Belum ada data Rencana Pelatihan (Formulir 3.5).');
        } else {
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwalPel}:G".($baris - 1));
        }

        ExcelStyleHelper::sesuaikanLebarKolom($sheet, 13, 12, 42);
    }

    /**
     * Sheet 6: Formulir 4.0 (Evaluasi Perubahan & Indikator Keberhasilan)
     */
    private function bangunSheetForm4Evaluasi(Worksheet $sheet): void
    {
        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 3: MANAJEMEN PERUBAHAN — FORMULIR 4.0 (EVALUASI PERUBAHAN)',
            'Formulir 4.0: Evaluasi Hasil Perubahan, Lesson Learned, dan Realisasi Indikator Keberhasilan',
            $this->metadataKonteks(),
            6
        );

        // Bagian A: Ringkasan Evaluasi Perubahan
        $headersEval = [
            'No',
            'ID Perubahan',
            'Nama Layanan Digital',
            'Hasil Evaluasi',
            'Lesson Learned',
            'Rekomendasi Solusi / Tindak Lanjut',
        ];

        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Bagian A — Ringkasan Evaluasi Pelaksanaan Perubahan', count($headersEval));
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headersEval);
        $barisAwalEval = $baris;
        $noEval = 1;

        foreach ($this->konteks->perubahan as $p) {
            $eval = $p->evaluasi;
            if (! $eval) {
                continue;
            }

            $sheet->setCellValue("A{$baris}", $noEval++);
            $sheet->setCellValue("B{$baris}", $p->id_perubahan ?: '-');
            $sheet->setCellValue("C{$baris}", $p->nama_layanan_digital ?: '-');
            $sheet->setCellValue("D{$baris}", $eval->hasil ?: '-');
            $sheet->setCellValue("E{$baris}", $eval->lesson_learned ?: '-');
            $sheet->setCellValue("F{$baris}", $eval->rekomendasi_solusi ?: '-');

            if ($eval->hasil) {
                ExcelStyleHelper::warnaiSelRisiko($sheet, "D{$baris}", $eval->hasil);
            }
            $sheet->getStyle("A{$baris}:B{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $baris++;
        }

        if ($noEval === 1) {
            $baris = ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headersEval), 'Belum ada data Evaluasi Perubahan (Formulir 4.0).');
        } else {
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwalEval}:F".($baris - 1));
        }

        $baris++;

        // Bagian B: Indikator Keberhasilan (Target vs Realisasi)
        $headersIk = [
            'No',
            'ID Perubahan',
            'Indikator Keberhasilan',
            'Satuan',
            'Target',
            'Realisasi',
        ];

        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Bagian B — Capaian Indikator Keberhasilan (Formulir 3.1 & 4.0)', count($headersIk));
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headersIk);
        $barisAwalIk = $baris;
        $noIk = 1;

        foreach ($this->konteks->perubahan as $p) {
            foreach ($p->indikatorKeberhasilan as $ik) {
                $sheet->setCellValue("A{$baris}", $noIk++);
                $sheet->setCellValue("B{$baris}", $p->id_perubahan ?: '-');
                $sheet->setCellValue("C{$baris}", $ik->indikator ?: '-');
                $sheet->setCellValue("D{$baris}", $ik->satuan ?: '-');
                $sheet->setCellValue("E{$baris}", $ik->target !== null ? (float) $ik->target : '-');
                $sheet->setCellValue("F{$baris}", $ik->realisasi !== null ? (float) $ik->realisasi : '-');
                $sheet->getStyle("A{$baris}:B{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D{$baris}:F{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $baris++;
            }
        }

        if ($noIk === 1) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headersIk), 'Belum ada data Indikator Keberhasilan.');
        } else {
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwalIk}:F".($baris - 1));
        }

        ExcelStyleHelper::sesuaikanLebarKolom($sheet, 6, 12, 45);
    }

    /**
     * Sheet 7: Formulir 5.0 (Logbook Pelaksanaan Perubahan)
     */
    private function bangunSheetForm5Logbook(Worksheet $sheet): void
    {
        $headers = [
            'No',
            'ID Perubahan',
            'Nama Layanan Digital',
            'Klasifikasi Perubahan',
            'Unit Pelaksana',
            'PIC Pelaksana',
            'Tanggal Mulai Aktual',
            'Tanggal Selesai Aktual',
            'Status Perubahan',
            'Catatan Pelaksanaan',
            'Tautan Bukti (URL)',
            'Lampiran Berkas Logbook',
        ];

        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 3: MANAJEMEN PERUBAHAN — FORMULIR 5.0 (LOGBOOK PELAKSANAAN)',
            'Formulir 5.0: Logbook Pencatatan Pelaksanaan Perubahan Layanan Digital',
            $this->metadataKonteks(),
            count($headers)
        );

        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers);
        $barisAwal = $baris;
        $no = 1;

        foreach ($this->konteks->perubahan as $p) {
            $logbook = $p->logbook;
            if (! $logbook) {
                continue;
            }

            $nilaiBaris = [
                $no++,
                $p->id_perubahan ?: '-',
                $p->nama_layanan_digital ?: '-',
                $p->klasifikasi?->nama ?: '-',
                $logbook->unit_pelaksana ?: '-',
                $logbook->pic_pelaksana ?: '-',
                $logbook->tanggal_mulai?->format('Y-m-d') ?: '-',
                $logbook->tanggal_selesai?->format('Y-m-d') ?: '-',
                $logbook->status_perubahan ?: '-',
                $logbook->catatan ?: '-',
                '', // Kolom K: Bukti URL
                '', // Kolom L: Lampiran Logbook
            ];

            foreach ($nilaiBaris as $colIdx => $val) {
                $col = Coordinate::stringFromColumnIndex($colIdx + 1);
                $sheet->setCellValue("{$col}{$baris}", $val);
            }

            ExcelStyleHelper::setSelHyperlink($sheet, "K{$baris}", $logbook->bukti_url ?: '-', $logbook->bukti_url);
            ExcelStyleHelper::tulisSelLampiran($sheet, "L{$baris}", $logbook->lampiran);

            $sheet->getStyle("A{$baris}:B{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("G{$baris}:I{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $baris++;
        }

        if ($no === 1) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headers), 'Belum ada catatan Logbook Pelaksanaan (Formulir 5.0).');
        } else {
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal}:L".($baris - 1));
        }

        ExcelStyleHelper::sesuaikanLebarKolom($sheet, count($headers), 12, 45);
    }

    /**
     * @return array<string, scalar|null>
     */
    private function metadataKonteks(): array
    {
        return [
            'Nama Instansi / Perangkat Daerah' => $this->konteks->nama_instansi ?: ($this->konteks->layanan?->creator?->nama_dinas ?: '-'),
            'OPD Terkait' => $this->konteks->nama_opd_terkait ?: '-',
            'Nama Layanan' => $this->konteks->layanan?->nama_layanan ?: '-',
            'Tahun Penilaian' => $this->konteks->tahun_penilaian,
            'Periode Perencanaan' => $this->konteks->periode_perencanaan ?: '-',
        ];
    }
}
