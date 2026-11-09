<?php

namespace Tests\Unit\Export;

use App\Models\Layanan;
use App\Models\User;
use App\Services\Export\Support\ExcelStyleHelper;
use App\Services\Export\Support\ExportFilenameGenerator;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class ExportFoundationTest extends TestCase
{
    public function test_generator_nama_file_konteks_modul_dan_bundel(): void
    {
        $user = new User([
            'alias' => 'DISKOMINFO',
            'nama_dinas' => 'Dinas Komunikasi dan Informatika',
        ]);

        $layanan = new Layanan([
            'nama_layanan' => 'Sistem Pemerintahan Berbasis Elektronik (SPBE) #1',
        ]);
        $layanan->setRelation('creator', $user);

        $namaMr = ExportFilenameGenerator::untukKonteksModul('MR', $layanan, 2026);
        $this->assertSame('MR_DISKOMINFO_SISTEM_PEMERINTAHAN_BERBASIS_ELEKTRONIK_2026.xlsx', $namaMr);

        $namaDeskripsi = ExportFilenameGenerator::untukDeskripsiLayanan($layanan);
        $this->assertSame('00_Deskripsi_Layanan_SISTEM_PEMERINTAHAN_BERBASIS_ELEKTRONIK.xlsx', $namaDeskripsi);

        $namaBundel = ExportFilenameGenerator::untukBundelLayanan($layanan);
        $this->assertSame('BUNDEL_SPBE_DISKOMINFO_SISTEM_PEMERINTAHAN_BERBASIS_ELEKTRONIK.zip', $namaBundel);
    }

    public function test_excel_style_helper_sanitasi_judul_dan_format_sheet(): void
    {
        $judulBersih = ExcelStyleHelper::bersihkanJudulSheet('1. Form 1/2: Perencanaan [Kritikalitas] Sangat Panjang Sekali');
        $this->assertLessThanOrEqual(31, mb_strlen($judulBersih));
        $this->assertStringNotContainsString('/', $judulBersih);
        $this->assertStringNotContainsString(':', $judulBersih);
        $this->assertStringNotContainsString('[', $judulBersih);

        $spreadsheet = ExcelStyleHelper::siapkanSpreadsheet(new Spreadsheet, 'Dokumen Uji');
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($judulBersih);

        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MANAJEMEN RISIKO SPBE',
            'Formulir 1 & 4: Penetapan Konteks',
            [
                'Nama Instansi' => 'Dinas Kominfo',
                'Tahun Penilaian' => 2026,
            ],
            5
        );

        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, ['No', 'Kode', 'Risiko', 'Level', 'Tautan']);
        $sheet->setCellValue("A{$baris}", 1);
        $sheet->setCellValue("B{$baris}", 'R-01');
        $sheet->setCellValue("C{$baris}", 'Server down saat jam sibuk');
        $sheet->setCellValue("D{$baris}", 'Sangat Tinggi');
        ExcelStyleHelper::warnaiSelRisiko($sheet, "D{$baris}", 'Sangat Tinggi');
        ExcelStyleHelper::setSelHyperlink($sheet, "E{$baris}", 'Bukti.pdf', 'https://example.com/bukti.pdf');
        ExcelStyleHelper::sesuaikanLebarKolom($sheet, 5);

        $this->assertSame('MANAJEMEN RISIKO SPBE', $sheet->getCell('A1')->getValue());
        $this->assertSame('https://example.com/bukti.pdf', $sheet->getCell("E{$baris}")->getHyperlink()->getUrl());
        $this->assertSame('FEE2E2', $sheet->getStyle("D{$baris}")->getFill()->getStartColor()->getRGB());

        $spreadsheet->disconnectWorksheets();
    }
}
