<?php

namespace Tests\Feature\Mrp;

use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrpKueri;
use App\Services\Export\LayananBundleZipExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Concerns\MembuatSkafoldMrp;
use Tests\TestCase;
use ZipArchive;

class MrpExcelExportTest extends TestCase
{
    use MembuatSkafoldMrp, RefreshDatabase;

    public function test_operator_pemilik_dan_admin_dapat_export_excel_mrp_4_sheet_lengkap_dengan_multi_row(): void
    {
        $data = $this->siapkanDataMrp();

        // Tambahkan kueri ke-2 pada insiden yang sama & insiden ke-2 pada masalah yang sama untuk menguji multi-row
        MrpKueri::factory()->sebagaiInsiden()->create([
            'mrp_konteks_id' => $data->konteks->id,
            'mrp_insiden_id' => $data->insiden->id,
            'id_kueri' => 'Q-2026-002',
        ]);
        MrpInsiden::factory()->create([
            'mrp_konteks_id' => $data->konteks->id,
            'mrp_masalah_id' => $data->masalah->id,
            'id_insiden' => 'INC-2026-002',
        ]);

        $response = $this->actingAs($data->operator)
            ->get(route('export.mrp', $data->konteks));

        $response->assertOk();
        $binary = $response->streamedContent();
        $this->assertNotEmpty($binary);

        $tempFile = tempnam(sys_get_temp_dir(), 'mrp_test_') . '.xlsx';
        file_put_contents($tempFile, $binary);

        $spreadsheet = IOFactory::load($tempFile);
        @unlink($tempFile);

        $this->assertSame(4, $spreadsheet->getSheetCount());
        $this->assertSame([
            '1. Form 2 Permintaan Layanan',
            '2. Form 3a Kueri',
            '3. Form 3b Manajemen Insiden',
            '4. Form 3c Manajemen Masalah',
        ], $spreadsheet->getSheetNames());

        $spreadsheet->disconnectWorksheets();

        // Admin juga dapat mengunduh
        $this->actingAs($data->admin)
            ->get(route('export.mrp', $data->konteks))
            ->assertOk();
    }

    public function test_export_mrp_konteks_kosong_dan_integrasi_layanan_bundle_zip(): void
    {
        $data = $this->siapkanDataMrp();

        // Konteks tahun 2027 kosong (menguji cabang tulisBarisKosong pada ke-4 sheet)
        $konteksKosong = MrpKonteks::factory()->ownedBy($data->operator, $data->layanan)->create([
            'tahun_penilaian' => 2027,
        ]);

        $this->actingAs($data->operator)
            ->get(route('export.mrp', $konteksKosong))
            ->assertOk();

        // Uji LayananBundleZipExporter menyertakan dokumen 05_MRP_...
        $bundleExporter = new LayananBundleZipExporter($data->layanan);
        $zipPath = $bundleExporter->buildZipFile();
        $this->assertFileExists($zipPath);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipPath) === true);

        $entryNames = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryNames[] = $zip->getNameIndex($i);
        }
        $zip->close();
        @unlink($zipPath);

        $mrpEntries = array_filter($entryNames, fn (string $name) => str_starts_with($name, '05_MRP_'));
        $this->assertCount(2, $mrpEntries);
    }

    public function test_operator_opd_lain_ditolak_403_saat_export_mrp(): void
    {
        $data = $this->siapkanDataMrp();
        $lain = $this->buatOperatorLainMrp();

        $this->actingAs($lain->operator)
            ->get(route('export.mrp', $data->konteks))
            ->assertForbidden();
    }
}
