<?php

namespace App\Services\Export;

use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrpKueri;
use App\Models\MrpMasalah;
use App\Models\MrpPermintaanLayanan;
use App\Services\Export\Contracts\KonteksExcelExporter;
use App\Services\Export\Support\ExcelStyleHelper;
use App\Services\Export\Support\ExportFilenameGenerator;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MrpExcelExporter implements KonteksExcelExporter
{
    private MrpKonteks $konteks;

    public function __construct(MrpKonteks $konteks)
    {
        $this->konteks = $konteks->load([
            'layanan.creator',
            'permintaanLayanan',
            'kueri.insiden',
            'insiden.kueriAsal',
            'insiden.masalah',
            'masalah.insiden',
        ]);
    }

    public function filename(): string
    {
        return ExportFilenameGenerator::untukKonteksModul(
            'MRP',
            $this->konteks->layanan,
            $this->konteks->tahun_penilaian,
            $this->konteks->layanan?->creator?->nama_dinas
        );
    }

    public function buildSpreadsheet(): Spreadsheet
    {
        $instansi = $this->konteks->layanan?->creator?->nama_dinas ?: 'Perangkat Daerah';
        $namaLayanan = $this->konteks->layanan?->nama_layanan ?: 'Layanan';

        $spreadsheet = ExcelStyleHelper::siapkanSpreadsheet(
            new Spreadsheet,
            "Kertas Kerja Manajemen Relasi Pengguna (MRP) — {$namaLayanan} ({$this->konteks->tahun_penilaian})"
        );

        // Sheet 1: Form 2 Permintaan Layanan
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle(ExcelStyleHelper::bersihkanJudulSheet('1. Form 2 Permintaan Layanan'));
        $this->bangunSheetForm2($sheet1, $instansi, $namaLayanan);

        // Sheet 2: Form 3a Kueri
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle(ExcelStyleHelper::bersihkanJudulSheet('2. Form 3a Kueri'));
        $this->bangunSheetForm3a($sheet2, $instansi, $namaLayanan);

        // Sheet 3: Form 3b Manajemen Insiden
        $sheet3 = $spreadsheet->createSheet();
        $sheet3->setTitle(ExcelStyleHelper::bersihkanJudulSheet('3. Form 3b Manajemen Insiden'));
        $this->bangunSheetForm3b($sheet3, $instansi, $namaLayanan);

        // Sheet 4: Form 3c Manajemen Masalah
        $sheet4 = $spreadsheet->createSheet();
        $sheet4->setTitle(ExcelStyleHelper::bersihkanJudulSheet('4. Form 3c Manajemen Masalah'));
        $this->bangunSheetForm3c($sheet4, $instansi, $namaLayanan);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    private function bangunSheetForm2(Worksheet $sheet, string $instansi, string $namaLayanan): void
    {
        $totalKolom = 21;
        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL MANAJEMEN RELASI PENGGUNA (MRP)',
            'Formulir 2 — Permintaan Layanan, Tanggapan Permintaan, dan Evaluasi SLA',
            [
                'Perangkat Daerah' => $instansi,
                'Nama Layanan'     => $namaLayanan,
                'Tahun Penilaian'  => $this->konteks->tahun_penilaian,
            ],
            $totalKolom
        );

        // Grup Header Tingkat 1
        $sheet->setCellValue("A{$baris}", 'Permintaan Layanan');
        $sheet->mergeCells("A{$baris}:I{$baris}");
        $sheet->setCellValue("J{$baris}", 'Tanggapan Permintaan');
        $sheet->mergeCells("J{$baris}:O{$baris}");
        $sheet->setCellValue("P{$baris}", 'Evaluasi Waktu Respon');
        $sheet->mergeCells("P{$baris}:R{$baris}");
        $sheet->setCellValue("S{$baris}", 'Evaluasi Waktu Penyelesaian');
        $sheet->mergeCells("S{$baris}:U{$baris}");
        ExcelStyleHelper::terapkanStyleHeaderTabel($sheet, "A{$baris}:U{$baris}");
        $baris++;

        $headers = [
            'ID Request',
            'ID Pengguna',
            'Waktu Masuk',
            'Nama Layanan',
            'Cakupan Layanan Terkait',
            'Email',
            'No. Hp',
            'Kanal Masuk',
            'URL Persyaratan/Bukti',
            'Status**',
            'PIC',
            'Urgensi*',
            'Tindakan',
            'Update',
            'Catatan',
            'SLA (Respon)',
            'Realisasi (Respon)',
            'Pencapaian (Respon)',
            'SLA (Penyelesaian)',
            'Realisasi (Penyelesaian)',
            'Pencapaian (Penyelesaian)',
        ];
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers);

        $items = $this->konteks->permintaanLayanan;
        if ($items->isEmpty()) {
            $baris = ExcelStyleHelper::tulisBarisKosong($sheet, $baris, $totalKolom);
        } else {
            $barisAwalData = $baris;
            foreach ($items as $item) {
                $sheet->setCellValue("A{$baris}", $item->id_request);
                $sheet->setCellValueExplicit("B{$baris}", (string) $item->id_pengguna, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet->setCellValue("C{$baris}", $item->waktu_masuk?->format('Y-m-d H:i:s') ?? '-');
                $sheet->setCellValue("D{$baris}", $namaLayanan);
                $sheet->setCellValue("E{$baris}", $item->cakupan_layanan);
                $sheet->setCellValue("F{$baris}", $item->email ?: '-');
                $sheet->setCellValueExplicit("G{$baris}", (string) ($item->no_hp ?: '-'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet->setCellValue("H{$baris}", $item->kanal_masuk);
                ExcelStyleHelper::setSelHyperlink($sheet, "I{$baris}", $item->url_persyaratan ?: '-', $item->url_persyaratan);
                $sheet->setCellValue("J{$baris}", $item->status);
                $sheet->setCellValue("K{$baris}", $item->pic ?: '-');
                $sheet->setCellValue("L{$baris}", $item->urgensi ?: '-');
                $sheet->setCellValue("M{$baris}", $item->tindakan ?: '-');
                $sheet->setCellValue("N{$baris}", $item->waktu_update?->format('Y-m-d H:i:s') ?? '-');
                $sheet->setCellValue("O{$baris}", $item->catatan ?: '-');
                $sheet->setCellValue("P{$baris}", $item->sla_respon ?: '-');
                $sheet->setCellValue("Q{$baris}", $item->realisasi_respon ?: '-');
                $sheet->setCellValue("R{$baris}", $item->pencapaian_respon ?: '-');
                $sheet->setCellValue("S{$baris}", $item->sla_penyelesaian ?: '-');
                $sheet->setCellValue("T{$baris}", $item->realisasi_penyelesaian ?: '-');
                $sheet->setCellValue("U{$baris}", $item->pencapaian_penyelesaian ?: '-');
                $baris++;
            }
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwalData}:U" . ($baris - 1));
        }

        // Tabel Referensi 2a & 2b
        $baris += 2;
        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Tabel 2a. Kategori Tingkat Urgensi Permintaan Layanan', 4);
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, ['Tingkat Urgensi', 'Keterangan']);
        $awalRef2a = $baris;
        foreach (MrpPermintaanLayanan::TABEL_2A_URGENSI as $urg => $ket) {
            $sheet->setCellValue("A{$baris}", $urg);
            $sheet->setCellValue("B{$baris}", $ket);
            $sheet->mergeCells("B{$baris}:D{$baris}");
            $baris++;
        }
        ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$awalRef2a}:D" . ($baris - 1));

        $baris += 2;
        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Tabel 2b. Kategori Status Permintaan Layanan', 4);
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, ['Status', 'Keterangan']);
        $awalRef2b = $baris;
        foreach (MrpPermintaanLayanan::TABEL_2B_STATUS as $st => $ket) {
            $sheet->setCellValue("A{$baris}", $st);
            $sheet->setCellValue("B{$baris}", $ket);
            $sheet->mergeCells("B{$baris}:D{$baris}");
            $baris++;
        }
        ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$awalRef2b}:D" . ($baris - 1));

        ExcelStyleHelper::sesuaikanLebarKolom($sheet, $totalKolom);
    }

    private function bangunSheetForm3a(Worksheet $sheet, string $instansi, string $namaLayanan): void
    {
        $totalKolom = 21;
        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL MANAJEMEN RELASI PENGGUNA (MRP)',
            'Formulir 3a — Kueri (Pertanyaan, Pelaporan, Masukan, dan Keluhan) & Tanggapan Kueri',
            [
                'Perangkat Daerah' => $instansi,
                'Nama Layanan'     => $namaLayanan,
                'Tahun Penilaian'  => $this->konteks->tahun_penilaian,
            ],
            $totalKolom
        );

        // Grup Header Tingkat 1
        $sheet->setCellValue("A{$baris}", 'Kueri (Pertanyaan, Pelaporan, Masukan, dan Keluhan)');
        $sheet->mergeCells("A{$baris}:O{$baris}");
        $sheet->setCellValue("P{$baris}", 'Tanggapan Kueri');
        $sheet->mergeCells("P{$baris}:U{$baris}");
        ExcelStyleHelper::terapkanStyleHeaderTabel($sheet, "A{$baris}:U{$baris}");
        $baris++;

        $headers = [
            'ID kueri',
            'Waktu',
            'Nama Layanan',
            'Cakupan Layanan Terkait',
            'ID Pengguna',
            'Email',
            'No. Hp',
            'Kanal Masuk',
            'Judul',
            'Jenis*',
            'Deskripsi',
            'Bukti Tambahan',
            'URL Bukti',
            'Urgensi**',
            'Status***',
            'PIC',
            'Respon',
            'Update',
            'Waktu Selesai',
            'Realisasi Waktu Penyelesaian',
            'Apakah Insiden?****',
        ];
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers);

        $items = $this->konteks->kueri;
        if ($items->isEmpty()) {
            $baris = ExcelStyleHelper::tulisBarisKosong($sheet, $baris, $totalKolom);
        } else {
            $barisAwalData = $baris;
            foreach ($items as $item) {
                $sheet->setCellValue("A{$baris}", $item->id_kueri);
                $sheet->setCellValue("B{$baris}", $item->waktu_masuk?->format('Y-m-d H:i:s') ?? '-');
                $sheet->setCellValue("C{$baris}", $namaLayanan);
                $sheet->setCellValue("D{$baris}", $item->cakupan_layanan);
                $sheet->setCellValueExplicit("E{$baris}", (string) $item->id_pengguna, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet->setCellValue("F{$baris}", $item->email ?: '-');
                $sheet->setCellValueExplicit("G{$baris}", (string) ($item->no_hp ?: '-'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet->setCellValue("H{$baris}", $item->kanal_masuk);
                $sheet->setCellValue("I{$baris}", $item->judul);
                $sheet->setCellValue("J{$baris}", $item->jenis);
                $sheet->setCellValue("K{$baris}", $item->deskripsi);
                $sheet->setCellValue("L{$baris}", $item->bukti_tambahan ?: 'Tidak ada');
                ExcelStyleHelper::setSelHyperlink($sheet, "M{$baris}", $item->url_bukti ?: '-', $item->url_bukti);
                $sheet->setCellValue("N{$baris}", $item->urgensi ?: '-');
                $sheet->setCellValue("O{$baris}", $item->status);
                $sheet->setCellValue("P{$baris}", $item->pic ?: '-');
                $sheet->setCellValue("Q{$baris}", $item->respon ?: '-');
                $sheet->setCellValue("R{$baris}", $item->waktu_update?->format('Y-m-d H:i:s') ?? '-');
                $sheet->setCellValue("S{$baris}", $item->waktu_selesai?->format('Y-m-d H:i:s') ?? '-');
                $sheet->setCellValue("T{$baris}", $item->realisasi_penyelesaian ?: '-');
                $sheet->setCellValue("U{$baris}", $item->apakah_insiden ? 'Iya' : 'Tidak');
                $baris++;
            }
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwalData}:U" . ($baris - 1));
        }

        // Tabel Referensi 3a, 3b, 3c
        $baris += 2;
        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Tabel 3a. Jenis Kueri', 4);
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, ['Jenis kueri', 'Keterangan']);
        $awalRef3a = $baris;
        foreach (MrpKueri::TABEL_3A_JENIS as $j => $ket) {
            $sheet->setCellValue("A{$baris}", $j);
            $sheet->setCellValue("B{$baris}", $ket);
            $sheet->mergeCells("B{$baris}:D{$baris}");
            $baris++;
        }
        ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$awalRef3a}:D" . ($baris - 1));

        $baris += 2;
        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Tabel 3b. Urgensi Kueri', 5);
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, ['Tingkat Urgensi', 'Pertanyaan', 'Keluhan', 'Masukan', 'Pelaporan']);
        $awalRef3b = $baris;
        foreach (MrpKueri::TABEL_3B_URGENSI as $urg => $kolom) {
            $sheet->setCellValue("A{$baris}", $urg);
            $sheet->setCellValue("B{$baris}", $kolom['Pertanyaan'] ?? '-');
            $sheet->setCellValue("C{$baris}", $kolom['Keluhan'] ?? '-');
            $sheet->setCellValue("D{$baris}", $kolom['Masukan'] ?? '-');
            $sheet->setCellValue("E{$baris}", $kolom['Pelaporan'] ?? '-');
            $baris++;
        }
        ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$awalRef3b}:E" . ($baris - 1));

        $baris += 2;
        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Tabel 3c. Status Kueri', 4);
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, ['Status', 'Keterangan']);
        $awalRef3c = $baris;
        foreach (MrpKueri::TABEL_3C_STATUS as $st => $ket) {
            $sheet->setCellValue("A{$baris}", $st);
            $sheet->setCellValue("B{$baris}", $ket);
            $sheet->mergeCells("B{$baris}:D{$baris}");
            $baris++;
        }
        ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$awalRef3c}:D" . ($baris - 1));

        ExcelStyleHelper::sesuaikanLebarKolom($sheet, $totalKolom);
    }

    private function bangunSheetForm3b(Worksheet $sheet, string $instansi, string $namaLayanan): void
    {
        $totalKolom = 16;
        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL MANAJEMEN RELASI PENGGUNA (MRP)',
            'Formulir 3b — Manajemen Insiden',
            [
                'Perangkat Daerah' => $instansi,
                'Nama Layanan'     => $namaLayanan,
                'Tahun Penilaian'  => $this->konteks->tahun_penilaian,
            ],
            $totalKolom
        );

        $headers = [
            'ID Insiden',
            'ID kueri Asal',
            'Kanal Masuk',
            'ID Pelapor',
            'Waktu terdeteksi',
            'Nama Layanan terkait',
            'Deskripsi Insiden',
            'Prioritas*',
            'Diagnosa Awal',
            'Eskalasi',
            'Tindakan',
            'Target Waktu Selesai',
            'Status**',
            'Waktu Selesai',
            'Realisasi Waktu Penyelesaian',
            'Apakah Berulang?',
        ];
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers);

        $items = $this->konteks->insiden;
        if ($items->isEmpty()) {
            $baris = ExcelStyleHelper::tulisBarisKosong($sheet, $baris, $totalKolom);
        } else {
            $barisAwalData = $baris;
            foreach ($items as $item) {
                $kueriList = $item->kueriAsal->values();
                $firstKueri = $kueriList->first();

                $sheet->setCellValue("A{$baris}", $item->id_insiden);
                $sheet->setCellValue("B{$baris}", $firstKueri?->id_kueri ?? '-');
                $sheet->setCellValue("C{$baris}", $firstKueri?->kanal_masuk ?? '-');
                $sheet->setCellValue("D{$baris}", $firstKueri?->identitas_pelapor ?? '-');
                $sheet->setCellValue("E{$baris}", $item->waktu_terdeteksi?->format('Y-m-d H:i:s') ?? '-');
                $sheet->setCellValue("F{$baris}", $namaLayanan);
                $sheet->setCellValue("G{$baris}", $item->deskripsi_insiden);
                $sheet->setCellValue("H{$baris}", $item->prioritas);
                $sheet->setCellValue("I{$baris}", $item->diagnosa_awal ?: '-');
                $sheet->setCellValue("J{$baris}", $item->eskalasi ?: '-');
                $sheet->setCellValue("K{$baris}", $item->tindakan ?: '-');
                $sheet->setCellValue("L{$baris}", $item->target_waktu_selesai?->format('Y-m-d H:i:s') ?? '-');
                $sheet->setCellValue("M{$baris}", $item->status);
                $sheet->setCellValue("N{$baris}", $item->waktu_selesai?->format('Y-m-d H:i:s') ?? '-');
                $sheet->setCellValue("O{$baris}", $item->realisasi_penyelesaian ?: '-');
                $sheet->setCellValue("P{$baris}", $item->apakah_berulang ? 'Iya' : 'Tidak');
                $baris++;

                // Baris ke-2..N untuk Kueri Asal tambahan (persis seperti format Excel)
                foreach ($kueriList->slice(1) as $extraKueri) {
                    $sheet->setCellValue("B{$baris}", $extraKueri->id_kueri);
                    $sheet->setCellValue("C{$baris}", $extraKueri->kanal_masuk);
                    $sheet->setCellValue("D{$baris}", $extraKueri->identitas_pelapor);
                    $baris++;
                }
            }
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwalData}:P" . ($baris - 1));
        }

        // Tabel Referensi 3e & 3f
        $baris += 2;
        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Tabel 3e. Prioritas Insiden', 4);
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, ['Prioritas Insiden', 'Keterangan']);
        $awalRef3e = $baris;
        foreach (MrpInsiden::TABEL_3E_PRIORITAS as $prio => $ket) {
            $sheet->setCellValue("A{$baris}", $prio);
            $sheet->setCellValue("B{$baris}", $ket);
            $sheet->mergeCells("B{$baris}:D{$baris}");
            $baris++;
        }
        ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$awalRef3e}:D" . ($baris - 1));

        $baris += 2;
        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Tabel 3f. Status Insiden', 4);
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, ['Status', 'Keterangan']);
        $awalRef3f = $baris;
        foreach (MrpInsiden::TABEL_3F_STATUS as $st => $ket) {
            $sheet->setCellValue("A{$baris}", $st);
            $sheet->setCellValue("B{$baris}", $ket);
            $sheet->mergeCells("B{$baris}:D{$baris}");
            $baris++;
        }
        ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$awalRef3f}:D" . ($baris - 1));

        ExcelStyleHelper::sesuaikanLebarKolom($sheet, $totalKolom);
    }

    private function bangunSheetForm3c(Worksheet $sheet, string $instansi, string $namaLayanan): void
    {
        $totalKolom = 11;
        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL MANAJEMEN RELASI PENGGUNA (MRP)',
            'Formulir 3c — Manajemen Masalah (Root Cause Analysis)',
            [
                'Perangkat Daerah' => $instansi,
                'Nama Layanan'     => $namaLayanan,
                'Tahun Penilaian'  => $this->konteks->tahun_penilaian,
            ],
            $totalKolom
        );

        $headers = [
            'ID Masalah',
            'ID Insiden Terkait',
            'Diagnosa Akar Masalah',
            'Deskripsi Akar Masalah',
            'Prioritas*',
            'Solusi Sementara',
            'Solusi Permanen',
            'Target Waktu Selesai',
            'Status**',
            'Apakah Memerlukan Perubahan?',
            'Deskripsi Singkat Perubahan',
        ];
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers);

        $items = $this->konteks->masalah;
        if ($items->isEmpty()) {
            $baris = ExcelStyleHelper::tulisBarisKosong($sheet, $baris, $totalKolom);
        } else {
            $barisAwalData = $baris;
            foreach ($items as $item) {
                $insidenList = $item->insiden->values();
                $firstInsiden = $insidenList->first();

                $sheet->setCellValue("A{$baris}", $item->id_masalah);
                $sheet->setCellValue("B{$baris}", $firstInsiden?->id_insiden ?? '-');
                $sheet->setCellValue("C{$baris}", $item->diagnosa_akar_masalah);
                $sheet->setCellValue("D{$baris}", $item->deskripsi_akar_masalah);
                $sheet->setCellValue("E{$baris}", $item->prioritas);
                $sheet->setCellValue("F{$baris}", $item->solusi_sementara ?: '-');
                $sheet->setCellValue("G{$baris}", $item->solusi_permanen ?: '-');
                $sheet->setCellValue("H{$baris}", $item->target_waktu_selesai?->format('d/m/Y') ?? '-');
                $sheet->setCellValue("I{$baris}", $item->status);
                $sheet->setCellValue("J{$baris}", $item->apakah_memerlukan_perubahan ? 'Iya' : 'Tidak');
                $sheet->setCellValue("K{$baris}", $item->deskripsi_perubahan ?: '-');
                $baris++;

                // Baris ke-2..N untuk ID Insiden Terkait tambahan (persis seperti format Excel)
                foreach ($insidenList->slice(1) as $extraInsiden) {
                    $sheet->setCellValue("B{$baris}", $extraInsiden->id_insiden);
                    $baris++;
                }
            }
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwalData}:K" . ($baris - 1));
        }

        // Tabel Referensi Prioritas & Status Masalah
        $baris += 2;
        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Prioritas Masalah', 4);
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, ['Prioritas Masalah', 'Keterangan']);
        $awalRefPrio = $baris;
        foreach (MrpMasalah::PRIORITAS_KETERANGAN as $prio => $ket) {
            $sheet->setCellValue("A{$baris}", $prio);
            $sheet->setCellValue("B{$baris}", $ket);
            $sheet->mergeCells("B{$baris}:D{$baris}");
            $baris++;
        }
        ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$awalRefPrio}:D" . ($baris - 1));

        $baris += 2;
        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Status Manajemen Masalah', 4);
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, ['Status', 'Keterangan']);
        $awalRefStatus = $baris;
        foreach (MrpMasalah::STATUS_KETERANGAN as $st => $ket) {
            $sheet->setCellValue("A{$baris}", $st);
            $sheet->setCellValue("B{$baris}", $ket);
            $sheet->mergeCells("B{$baris}:D{$baris}");
            $baris++;
        }
        ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$awalRefStatus}:D" . ($baris - 1));

        ExcelStyleHelper::sesuaikanLebarKolom($sheet, $totalKolom);
    }
}
