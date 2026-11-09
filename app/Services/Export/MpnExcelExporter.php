<?php

namespace App\Services\Export;

use App\Models\MpnAlihPengetahuan;
use App\Models\MpnKonteks;
use App\Services\Export\Contracts\KonteksExcelExporter;
use App\Services\Export\Support\ExcelStyleHelper;
use App\Services\Export\Support\ExportFilenameGenerator;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MpnExcelExporter implements KonteksExcelExporter
{
    private MpnKonteks $konteks;

    public function __construct(MpnKonteks $konteks)
    {
        $this->konteks = $konteks->loadMissing([
            'layanan.creator',
            'indikatorCapaian.evaluasi',
            'pengetahuan.aspekPemdi',
            'pengetahuan.indikatorPemdi',
            'pengetahuan.rencanaDokumentasi',
            'pengetahuan.pengumpulan.metodePengolahan',
            'pengetahuan.pengumpulan.revisiDari',
            'pengetahuan.pengumpulan.pemanfaatan',
            'pengetahuan.pengumpulan.alihPengetahuan',
        ]);
    }

    public function filename(): string
    {
        return ExportFilenameGenerator::untukKonteksModul(
            'MPN',
            $this->konteks->layanan,
            $this->konteks->tahun_penilaian,
            $this->konteks->layanan?->creator?->nama_dinas
        );
    }

    public function buildSpreadsheet(): Spreadsheet
    {
        $instansi = $this->konteks->layanan?->creator?->nama_dinas ?: 'Perangkat Daerah';
        $spreadsheet = ExcelStyleHelper::siapkanSpreadsheet(
            new Spreadsheet,
            "Kertas Kerja Manajemen Pengetahuan — {$instansi} ({$this->konteks->tahun_penilaian})"
        );

        // Sheet 1: Form 1 Perencanaan (Tabel 1a & Tabel 1b)
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle(ExcelStyleHelper::bersihkanJudulSheet('1. Form 1 Perencanaan'));
        $this->bangunSheetForm1Perencanaan($sheet1);

        // Sheet 2: Form 2 Pengumpulan & Pengolahan
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle(ExcelStyleHelper::bersihkanJudulSheet('2. Form 2 Pengumpulan'));
        $this->bangunSheetForm2Pengumpulan($sheet2);

        // Sheet 3: Form 3 Pemanfaatan & Alih Pengetahuan
        $sheet3 = $spreadsheet->createSheet();
        $sheet3->setTitle(ExcelStyleHelper::bersihkanJudulSheet('3. Form 3 Pemanfaatan & Alih'));
        $this->bangunSheetForm3PemanfaatanDanAlih($sheet3);

        // Sheet 4: Form 4 Evaluasi
        $sheet4 = $spreadsheet->createSheet();
        $sheet4->setTitle(ExcelStyleHelper::bersihkanJudulSheet('4. Form 4 Evaluasi'));
        $this->bangunSheetForm4Evaluasi($sheet4);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Sheet 1: Formulir 1 (Tabel 1a Indikator Capaian & Tabel 1b Perencanaan Pengumpulan Pengetahuan / Critical Knowledge)
     */
    private function bangunSheetForm1Perencanaan(Worksheet $sheet): void
    {
        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 2: MANAJEMEN PENGETAHUAN SPBE — FORMULIR 1 (PERENCANAAN)',
            'Formulir 1: Indikator Capaian (Tabel 1a) & Perencanaan Pengumpulan Pengetahuan / Critical Knowledge (Tabel 1b)',
            $this->metadataKonteks(),
            13
        );

        // --- TABEL 1a: Indikator Capaian ---
        $baris = ExcelStyleHelper::tulisJudulSeksi(
            $sheet,
            $baris,
            'Tabel 1a — Indikator Capaian Manajemen Pengetahuan',
            4
        );

        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, [
            'No',
            'Indikator Capaian',
            'Kondisi Saat Ini (As-Is)',
            'Target Perencanaan (To-Be)',
        ]);

        $indikatorList = $this->konteks->indikatorCapaian;
        if ($indikatorList->isEmpty()) {
            $baris = ExcelStyleHelper::tulisBarisKosong($sheet, $baris, 4, 'Belum ada data Indikator Capaian (Tabel 1a).');
        } else {
            $barisAwal1a = $baris;
            foreach ($indikatorList->values() as $idx => $ind) {
                $sheet->setCellValue("A{$baris}", $idx + 1);
                $sheet->setCellValue("B{$baris}", $ind->indikator ?: '-');
                $sheet->setCellValue("C{$baris}", $ind->kondisi_as_is ?? '-');
                $sheet->setCellValue("D{$baris}", $ind->kondisi_to_be ?? '-');
                $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("C{$baris}:D{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $baris++;
            }
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal1a}:D".($baris - 1));
        }

        $baris++; // 1 baris spasi

        // --- TABEL 1b: Critical Knowledge & Rencana Dokumentasi ---
        $headers1b = [
            'No',
            'Nama Sub-Fitur / Menu Layanan',
            'Layanan Prioritas?',
            'Nama Pengetahuan (Critical Knowledge)',
            'Sudah Terdokumentasi?',
            'Aspek PemDi Terkait',
            'Indikator PemDi Terkait',
            'Akan Didokumentasikan?',
            'Target Tahun Ini?',
            'Pemilik Pengetahuan (Unit/Instansi)',
            'Tipe Dokumentasi',
            'Penanggung Jawab (PIC)',
            'Target Waktu Dokumentasi',
        ];

        $baris = ExcelStyleHelper::tulisJudulSeksi(
            $sheet,
            $baris,
            'Tabel 1b — Perencanaan Pengumpulan Pengetahuan (Critical Knowledge & Rencana Dokumentasi)',
            count($headers1b)
        );

        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers1b);

        $pengetahuanList = $this->konteks->pengetahuan;
        if ($pengetahuanList->isEmpty()) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headers1b), 'Belum ada data Perencanaan Pengetahuan (Tabel 1b).');
            ExcelStyleHelper::sesuaikanLebarKolom($sheet, count($headers1b), 12, 42);

            return;
        }

        $barisAwal1b = $baris;
        foreach ($pengetahuanList->values() as $idx => $item) {
            $rencana = $item->rencanaDokumentasi;

            $tipeDok = [];
            if ($rencana) {
                if ($rencana->tipe_teks) {
                    $tipeDok[] = 'Teks';
                }
                if ($rencana->tipe_gambar) {
                    $tipeDok[] = 'Gambar';
                }
                if ($rencana->tipe_audio) {
                    $tipeDok[] = 'Audio';
                }
                if ($rencana->tipe_video) {
                    $tipeDok[] = 'Video';
                }
            }

            $apakahTerdokumentasi = $item->apakah_terdokumentasi === null
                ? '-'
                : ($item->apakah_terdokumentasi ? 'Ya (Sudah Terdokumentasi)' : 'Tidak (Perlu Rencana Dokumentasi)');

            $nilaiBaris = [
                $idx + 1,
                $item->nama_sub_fitur ?: '-',
                $item->layanan_prioritas ? 'Ya' : 'Tidak',
                $item->nama_pengetahuan ?: '-',
                $item->sudah_terdokumentasi ?: '-',
                $item->aspekPemdi?->nama ?: '-',
                $item->indikatorPemdi?->nama ?: '-',
                $apakahTerdokumentasi,
                $rencana ? ($rencana->target_tahun_ini ? 'Ya' : 'Tidak') : '-',
                $rencana?->pemilik_pengetahuan ?: '-',
                ! empty($tipeDok) ? implode(', ', $tipeDok) : '-',
                $rencana?->penanggung_jawab ?: '-',
                $rencana?->target_waktu_dokumentasi ?: '-',
            ];

            foreach ($nilaiBaris as $colIdx => $val) {
                $col = Coordinate::stringFromColumnIndex($colIdx + 1);
                $sheet->setCellValue("{$col}{$baris}", $val);
            }

            $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("I{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $baris++;
        }

        $kolomAkhir = Coordinate::stringFromColumnIndex(count($headers1b));
        ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal1b}:{$kolomAkhir}".($baris - 1));
        ExcelStyleHelper::sesuaikanLebarKolom($sheet, count($headers1b), 12, 42);
    }

    /**
     * Sheet 2: Formulir 2 (Database Pengumpulan, Pengolahan & Metadata Pengetahuan)
     */
    private function bangunSheetForm2Pengumpulan(Worksheet $sheet): void
    {
        $headers = [
            'No',
            'ID Pengetahuan',
            'Status Versi',
            'Revisi Dari ID',
            'Nama Sub-Fitur',
            'Nama Pengetahuan',
            'Tanggal Pengumpulan',
            'Unit Pengumpulan',
            'Lokasi Penyimpanan',
            'Keterangan Lokasi',
            'Status Publikasi',
            'Visibilitas Dokumen',
            'Metode Pengolahan',
            'Deskripsi Pengolahan',
            'Tanggal Update Terakhir',
            'Rata-rata Rating',
            'Penulis (Metadata)',
            'Kontributor (Metadata)',
            'Label / Tag (Metadata)',
            'URL Dokumen (Metadata)',
        ];

        $totalKolom = count($headers);

        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 2: MANAJEMEN PENGETAHUAN — FORMULIR 2 (PENGUMPULAN & PENGOLAHAN)',
            'Formulir 2: Database Pengumpulan, Riwayat Revisi, Pengolahan, dan Kartu Metadata Pengetahuan',
            $this->metadataKonteks(),
            10
        );

        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers);

        $barisAwal = $baris;
        $no = 1;

        foreach ($this->konteks->pengetahuan as $pengetahuan) {
            foreach ($pengetahuan->pengumpulan as $kumpul) {
                $isRevisi = (bool) $kumpul->revisi_dari_id;
                $revisiDariKode = $kumpul->revisiDari?->id_pengetahuan ?: '-';

                $nilaiBaris = [
                    $no++,
                    $kumpul->id_pengetahuan ?: '-',
                    $isRevisi ? 'Versi Revisi' : 'Versi Awal',
                    $revisiDariKode,
                    $pengetahuan->nama_sub_fitur ?: '-',
                    $kumpul->nama_pengetahuan ?: ($pengetahuan->nama_pengetahuan ?: '-'),
                    $kumpul->tanggal_pengumpulan ?: '-',
                    $kumpul->unit_pengumpulan ?: '-',
                    $kumpul->lokasi_penyimpanan_lain ?: '-',
                    $kumpul->keterangan_lokasi_lainnya ?: '-',
                    $kumpul->status_publikasi_simpan ?: '-',
                    $kumpul->visibilitas_dokumen ?: '-',
                    $kumpul->metodePengolahan?->nama ?: '-',
                    $kumpul->deskripsi_pengolahan ?: '-',
                    $kumpul->tanggal_update_terakhir ?: '-',
                    $kumpul->rating_pengetahuan !== null ? number_format((float) $kumpul->rating_pengetahuan, 2) : '-',
                    $kumpul->penulis ?: '-',
                    $kumpul->kontributor ?: '-',
                    $kumpul->label_tags ?: '-',
                    '', // Kolom T (20): URL Hyperlink
                ];

                foreach ($nilaiBaris as $colIdx => $val) {
                    $col = Coordinate::stringFromColumnIndex($colIdx + 1);
                    $sheet->setCellValue("{$col}{$baris}", $val);
                }

                ExcelStyleHelper::setSelHyperlink($sheet, "T{$baris}", $kumpul->url ?: '-', $kumpul->url);

                $sheet->getStyle("A{$baris}:D{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("G{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("O{$baris}:P{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $baris++;
            }
        }

        if ($no === 1) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, $totalKolom, 'Belum ada data Pengumpulan & Pengolahan Pengetahuan (Formulir 2).');
        } else {
            $kolomAkhir = Coordinate::stringFromColumnIndex($totalKolom);
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal}:{$kolomAkhir}".($baris - 1));
        }

        ExcelStyleHelper::sesuaikanLebarKolom($sheet, $totalKolom, 12, 42);
    }

    /**
     * Sheet 3: Formulir 3 (Penggunaan/Pemanfaatan & Alih Pengetahuan)
     */
    private function bangunSheetForm3PemanfaatanDanAlih(Worksheet $sheet): void
    {
        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 2: MANAJEMEN PENGETAHUAN — FORMULIR 3 (PEMANFAATAN & ALIH PENGETAHUAN)',
            'Formulir 3: Pencatatan Penggunaan/Pemanfaatan Pengetahuan (Tabel 3a) dan Kegiatan Alih Pengetahuan',
            $this->metadataKonteks(),
            8
        );

        // --- BAGIAN A: Pemanfaatan Pengetahuan ---
        $headersPemanfaatan = [
            'No',
            'ID Pengetahuan',
            'Nama Pengetahuan',
            'Tanggal Pemanfaatan',
            'Jenis Pengguna',
            'Unit Pengguna',
            'Tujuan Pemanfaatan',
            'Rating (1-5)',
        ];

        $baris = ExcelStyleHelper::tulisJudulSeksi(
            $sheet,
            $baris,
            'Bagian A — Penggunaan / Pemanfaatan Pengetahuan (Formulir 3)',
            count($headersPemanfaatan)
        );

        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headersPemanfaatan);
        $barisAwalA = $baris;
        $noA = 1;

        foreach ($this->konteks->pengetahuan as $pengetahuan) {
            foreach ($pengetahuan->pengumpulan as $kumpul) {
                foreach ($kumpul->pemanfaatan as $manfaat) {
                    $sheet->setCellValue("A{$baris}", $noA++);
                    $sheet->setCellValue("B{$baris}", $kumpul->id_pengetahuan ?: '-');
                    $sheet->setCellValue("C{$baris}", $kumpul->nama_pengetahuan ?: ($pengetahuan->nama_pengetahuan ?: '-'));
                    $sheet->setCellValue("D{$baris}", $manfaat->tanggal_pemanfaatan ?: '-');
                    $sheet->setCellValue("E{$baris}", $manfaat->jenis_pengguna ?: '-');
                    $sheet->setCellValue("F{$baris}", $manfaat->unit_pengguna ?: '-');
                    $sheet->setCellValue("G{$baris}", $manfaat->tujuan_pemanfaatan ?: '-');
                    $sheet->setCellValue("H{$baris}", $manfaat->rating ?? '-');

                    $sheet->getStyle("A{$baris}:B{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("D{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("H{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $baris++;
                }
            }
        }

        if ($noA === 1) {
            $baris = ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headersPemanfaatan), 'Belum ada catatan Pemanfaatan Pengetahuan.');
        } else {
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwalA}:H".($baris - 1));
        }

        $baris++; // 1 baris spasi

        // --- BAGIAN B: Alih Pengetahuan ---
        $headersAlih = [
            'No',
            'ID Pengetahuan',
            'Nama Pengetahuan',
            'Tanggal Kegiatan',
            'Metode Alih Pengetahuan',
            'Keterangan Metode Lainnya',
            'Penerima Pengetahuan',
            'Hasil Evaluasi Alih Pengetahuan',
        ];

        $baris = ExcelStyleHelper::tulisJudulSeksi(
            $sheet,
            $baris,
            'Bagian B — Kegiatan Alih Pengetahuan (Formulir 3)',
            count($headersAlih)
        );

        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headersAlih);
        $barisAwalB = $baris;
        $noB = 1;

        foreach ($this->konteks->pengetahuan as $pengetahuan) {
            foreach ($pengetahuan->pengumpulan as $kumpul) {
                foreach ($kumpul->alihPengetahuan as $alih) {
                    $sheet->setCellValue("A{$baris}", $noB++);
                    $sheet->setCellValue("B{$baris}", $kumpul->id_pengetahuan ?: '-');
                    $sheet->setCellValue("C{$baris}", $kumpul->nama_pengetahuan ?: ($pengetahuan->nama_pengetahuan ?: '-'));
                    $sheet->setCellValue("D{$baris}", $alih->tanggal_kegiatan ?: '-');
                    $sheet->setCellValue("E{$baris}", $this->formatMetodeAlih($alih));
                    $sheet->setCellValue("F{$baris}", $alih->keterangan_lainnya ?: '-');
                    $sheet->setCellValue("G{$baris}", $alih->penerima_pengetahuan ?: '-');
                    $sheet->setCellValue("H{$baris}", $alih->hasil_evaluasi ?: '-');

                    $sheet->getStyle("A{$baris}:B{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("D{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $baris++;
                }
            }
        }

        if ($noB === 1) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headersAlih), 'Belum ada catatan Alih Pengetahuan.');
        } else {
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwalB}:H".($baris - 1));
        }

        ExcelStyleHelper::sesuaikanLebarKolom($sheet, 8, 12, 45);
    }

    /**
     * Sheet 4: Formulir 4 (Evaluasi Realisasi Indikator Capaian)
     */
    private function bangunSheetForm4Evaluasi(Worksheet $sheet): void
    {
        $headers = [
            'No',
            'Indikator Capaian',
            'Kondisi Saat Ini (As-Is)',
            'Target Perencanaan (To-Be)',
            'Realisasi Akhir Tahun',
            'Gap (Realisasi - Target)',
            'Status Capaian',
            'Analisis Capaian',
            'Tindak Lanjut',
            'Pelaksana Terkait',
        ];

        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 2: MANAJEMEN PENGETAHUAN — FORMULIR 4 (EVALUASI)',
            'Formulir 4: Evaluasi Realisasi terhadap Target Indikator Capaian Manajemen Pengetahuan',
            $this->metadataKonteks(),
            count($headers)
        );

        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers);

        $indikatorList = $this->konteks->indikatorCapaian;
        if ($indikatorList->isEmpty()) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headers), 'Belum ada data Evaluasi Indikator Capaian (Formulir 4).');
            ExcelStyleHelper::sesuaikanLebarKolom($sheet, count($headers));

            return;
        }

        $barisAwal = $baris;
        foreach ($indikatorList->values() as $idx => $ind) {
            $eval = $ind->evaluasi;
            $target = $ind->kondisi_to_be;
            $realisasi = $eval?->realisasi;

            $gap = ($realisasi !== null && $target !== null)
                ? round((float) $realisasi - (float) $target, 2)
                : null;

            $statusCapaian = '-';
            if ($gap !== null) {
                $statusCapaian = $gap >= 0 ? 'Tercapai' : 'Belum Tercapai';
            }

            $sheet->setCellValue("A{$baris}", $idx + 1);
            $sheet->setCellValue("B{$baris}", $ind->indikator ?: '-');
            $sheet->setCellValue("C{$baris}", $ind->kondisi_as_is ?? '-');
            $sheet->setCellValue("D{$baris}", $target ?? '-');
            $sheet->setCellValue("E{$baris}", $realisasi ?? '-');
            $sheet->setCellValue("F{$baris}", $gap !== null ? ($gap > 0 ? "+{$gap}" : (string) $gap) : '-');
            $sheet->setCellValue("G{$baris}", $statusCapaian);
            $sheet->setCellValue("H{$baris}", $eval?->analisis ?: '-');
            $sheet->setCellValue("I{$baris}", $eval?->tindak_lanjut ?: '-');
            $sheet->setCellValue("J{$baris}", $eval?->pelaksana_terkait ?: '-');

            if ($statusCapaian !== '-') {
                ExcelStyleHelper::warnaiSelRisiko($sheet, "G{$baris}", $statusCapaian === 'Tercapai' ? 'Berhasil' : 'Tidak Berhasil');
            }

            $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C{$baris}:G{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $baris++;
        }

        ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal}:J".($baris - 1));
        ExcelStyleHelper::sesuaikanLebarKolom($sheet, count($headers), 12, 45);
    }

    private function formatMetodeAlih(MpnAlihPengetahuan $alih): string
    {
        $metode = [];
        if ($alih->metode_pelatihan) {
            $metode[] = 'Pelatihan';
        }
        if ($alih->metode_workshop) {
            $metode[] = 'Workshop';
        }
        if ($alih->metode_sosialisasi) {
            $metode[] = 'Sosialisasi';
        }
        if ($alih->metode_mentoring) {
            $metode[] = 'Mentoring';
        }
        if ($alih->metode_sharing) {
            $metode[] = 'Sharing Session';
        }
        if ($alih->metode_lainnya) {
            $metode[] = 'Lainnya';
        }

        return ! empty($metode) ? implode(', ', $metode) : '-';
    }

    /**
     * @return array<string, scalar|null>
     */
    private function metadataKonteks(): array
    {
        return [
            'Perangkat Daerah / Instansi' => $this->konteks->layanan?->creator?->nama_dinas ?: '-',
            'Nama Layanan' => $this->konteks->layanan?->nama_layanan ?: '-',
            'Tahun Penilaian' => $this->konteks->tahun_penilaian,
            'Tahun Pelaksanaan' => $this->konteks->tahun_pelaksanaan ?: '-',
        ];
    }
}
