<?php

namespace App\Services\Export;

use App\Models\Layanan;
use App\Models\MkbKonteks;
use App\Models\MpnKonteks;
use App\Models\MprKonteks;
use App\Models\MrKonteks;
use App\Models\MrpKonteks;
use App\Services\Export\Contracts\KonteksExcelExporter;
use App\Services\Export\Support\ExportFilenameGenerator;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use ZipArchive;

class LayananBundleZipExporter
{
    public function __construct(
        private readonly Layanan $layanan
    ) {
        $this->layanan->loadMissing('creator');
    }

    /**
     * Nama file unduhan .zip untuk bundel 1 Layanan.
     */
    public function filename(): string
    {
        return ExportFilenameGenerator::untukBundelLayanan($this->layanan);
    }

    /**
     * Bangun arsip .zip di direktori sementara dan kembalikan path absolutnya.
     * File hasil selalu berisi minimal 00_Deskripsi_Layanan_{NAMA_LAYANAN}.xlsx
     * ditambah seluruh konteks modul (MR, MPN, MPR, MKB) lintas tahun yang tersedia.
     */
    public function buildZipFile(): string
    {
        $tmpDir = storage_path('app/private/tmp_exports');
        if (! is_dir($tmpDir)) {
            mkdir($tmpDir, 0775, true);
        }

        $token = $this->layanan->id.'_'.uniqid('', true);
        $zipPath = $tmpDir.DIRECTORY_SEPARATOR."bundel_{$token}.zip";

        $zip = new ZipArchive;
        $status = $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        if ($status !== true) {
            throw new RuntimeException("Gagal membuat arsip ZIP untuk bundel layanan (kode: {$status}).");
        }

        // 00. Profil & Deskripsi Layanan (selalu disertakan)
        $deskripsiExporter = new LayananDeskripsiExporter($this->layanan);
        $this->tambahkanKeZip($zip, $deskripsiExporter, $deskripsiExporter->filename(), $tmpDir, $token);

        // 01. Modul 1: Manajemen Risiko (MR)
        $mrList = MrKonteks::where('layanan_id', $this->layanan->id)
            ->orderBy('tahun_penilaian')
            ->get();
        foreach ($mrList as $konteks) {
            $exporter = new MrExcelExporter($konteks);
            $this->tambahkanKeZip($zip, $exporter, '01_'.$exporter->filename(), $tmpDir, $token);
        }

        // 02. Modul 2: Manajemen Pengetahuan (MPN)
        $mpnList = MpnKonteks::where('layanan_id', $this->layanan->id)
            ->orderBy('tahun_penilaian')
            ->get();
        foreach ($mpnList as $konteks) {
            $exporter = new MpnExcelExporter($konteks);
            $this->tambahkanKeZip($zip, $exporter, '02_'.$exporter->filename(), $tmpDir, $token);
        }

        // 03. Modul 3: Manajemen Perubahan (MPR)
        $mprList = MprKonteks::where('layanan_id', $this->layanan->id)
            ->orderBy('tahun_penilaian')
            ->get();
        foreach ($mprList as $konteks) {
            $exporter = new MprExcelExporter($konteks);
            $this->tambahkanKeZip($zip, $exporter, '03_'.$exporter->filename(), $tmpDir, $token);
        }

        // 04. Modul 4: Manajemen Keberlangsungan Bisnis (MKB)
        $mkbList = MkbKonteks::where('layanan_id', $this->layanan->id)
            ->orderBy('tahun_penilaian')
            ->get();
        foreach ($mkbList as $konteks) {
            $exporter = new MkbExcelExporter($konteks);
            $this->tambahkanKeZip($zip, $exporter, '04_'.$exporter->filename(), $tmpDir, $token);
        }

        // 05. Modul 5: Manajemen Relasi Pengguna (MRP)
        $mrpList = MrpKonteks::where('layanan_id', $this->layanan->id)
            ->orderBy('tahun_penilaian')
            ->get();
        foreach ($mrpList as $konteks) {
            $exporter = new MrpExcelExporter($konteks);
            $this->tambahkanKeZip($zip, $exporter, '05_'.$exporter->filename(), $tmpDir, $token);
        }

        $zip->close();

        return $zipPath;
    }

    /**
     * Render satu KonteksExcelExporter menjadi biner .xlsx, masukkan ke ZipArchive,
     * dan langsung bebaskan memori worksheet.
     */
    private function tambahkanKeZip(
        ZipArchive $zip,
        KonteksExcelExporter $exporter,
        string $entryName,
        string $tmpDir,
        string $token
    ): void {
        $spreadsheet = $exporter->buildSpreadsheet();
        $tempXlsx = $tmpDir.DIRECTORY_SEPARATOR.'part_'.$token.'_'.md5($entryName).'.xlsx';

        try {
            $writer = new Xlsx($spreadsheet);
            $writer->setPreCalculateFormulas(false);
            $writer->save($tempXlsx);

            $contents = file_get_contents($tempXlsx);
            if ($contents !== false) {
                $zip->addFromString($entryName, $contents);
            }
        } finally {
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
            if (is_file($tempXlsx)) {
                @unlink($tempXlsx);
            }
        }
    }
}
