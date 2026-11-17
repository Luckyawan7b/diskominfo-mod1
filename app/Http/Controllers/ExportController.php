<?php

namespace App\Http\Controllers;

use App\Models\Layanan;
use App\Models\MkbKonteks;
use App\Models\MpnKonteks;
use App\Models\MprKonteks;
use App\Models\MrKonteks;
use App\Models\MrpKonteks;
use App\Services\Export\Contracts\KonteksExcelExporter;
use App\Services\Export\LayananBundleZipExporter;
use App\Services\Export\MkbExcelExporter;
use App\Services\Export\MpnExcelExporter;
use App\Services\Export\MprExcelExporter;
use App\Services\Export\MrExcelExporter;
use App\Services\Export\MrpExcelExporter;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    /**
     * Export Kertas Kerja Modul 1: Manajemen Risiko (MR) (.xlsx)
     */
    public function mr(MrKonteks $konteks): StreamedResponse
    {
        return $this->streamExporter(new MrExcelExporter($konteks));
    }

    /**
     * Export Kertas Kerja Modul 2: Manajemen Pengetahuan (MPN) (.xlsx)
     */
    public function mpn(MpnKonteks $konteks): StreamedResponse
    {
        return $this->streamExporter(new MpnExcelExporter($konteks));
    }

    /**
     * Export Kertas Kerja Modul 3: Manajemen Perubahan (MPR) (.xlsx)
     */
    public function mpr(MprKonteks $konteks): StreamedResponse
    {
        return $this->streamExporter(new MprExcelExporter($konteks));
    }

    /**
     * Export Kertas Kerja Modul 4: Manajemen Keberlangsungan Bisnis (MKB) (.xlsx)
     */
    public function mkb(MkbKonteks $konteks): StreamedResponse
    {
        return $this->streamExporter(new MkbExcelExporter($konteks));
    }

    /**
     * Export Kertas Kerja Modul 5: Manajemen Relasi Pengguna (MRP) (.xlsx)
     */
    public function mrp(MrpKonteks $konteks): StreamedResponse
    {
        return $this->streamExporter(new MrpExcelExporter($konteks));
    }

    /**
     * Export Bundel 1 Layanan Penuh (.zip berisi 00_Deskripsi_Layanan.xlsx + semua konteks modul yang ada)
     */
    public function layananBundle(Request $request, Layanan $layanan): BinaryFileResponse
    {
        $user = $request->user();

        if (! $user || (! $user->isAdmin() && $layanan->created_by !== $user->id)) {
            abort(403, 'Anda tidak memiliki akses ke dokumen perangkat daerah lain.');
        }

        $exporter = new LayananBundleZipExporter($layanan);
        $zipPath = $exporter->buildZipFile();

        return response()
            ->download($zipPath, $exporter->filename(), [
                'Content-Type' => 'application/zip',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Stream Spreadsheet ke browser tanpa menyimpan file permanen di storage.
     */
    private function streamExporter(KonteksExcelExporter $exporter): StreamedResponse
    {
        $spreadsheet = $exporter->buildSpreadsheet();
        $filename = $exporter->filename();

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->setPreCalculateFormulas(false);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
