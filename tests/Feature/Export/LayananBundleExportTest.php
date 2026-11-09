<?php

namespace Tests\Feature\Export;

use App\Models\Layanan;
use App\Models\MkbKonteks;
use App\Models\MrKonteks;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;
use ZipArchive;

class LayananBundleExportTest extends TestCase
{
    use RefreshDatabase;

    private Role $adminRole;

    private Role $operatorRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole = Role::firstOrCreate(
            ['name' => 'admin'],
            ['label' => 'Administrator']
        );
        $this->operatorRole = Role::firstOrCreate(
            ['name' => 'operator'],
            ['label' => 'Operator Perangkat Daerah']
        );
    }

    public function test_operator_pemilik_dapat_mengunduh_bundel_zip_berisi_deskripsi_dan_modul_yang_ada(): void
    {
        $operator = User::factory()->create([
            'role_id' => $this->operatorRole->id,
            'nama_dinas' => 'Dinas Komunikasi dan Informatika',
            'alias' => 'DISKOMINFO',
        ]);

        $layanan = Layanan::create([
            'created_by' => $operator->id,
            'nama_layanan' => 'Portal Satu Data',
            'unit_pelaksana' => 'Dinas Komunikasi dan Informatika',
            'bidang_bagian' => 'Bidang Statistik dan Data',
            'status_layanan' => 'berjalan',
            'is_prioritas' => true,
            'deskripsi_layanan' => 'Portal keterbukaan data pemerintah daerah',
            'target_pengguna' => 'publik/masyarakat',
            'sifat_data' => 'terbuka',
            'interoperabilitas' => true,
            'link_aplikasi' => 'https://satudata.pemda.go.id',
            'link_dpa' => 'https://dpa.pemda.go.id/satudata.pdf',
            'tahun_pembuatan' => 2024,
        ]);

        // Buat konteks hanya untuk MR (2026) dan MKB (2026); MPN dan MPR sengaja dikosongkan
        MrKonteks::create([
            'layanan_id' => $layanan->id,
            'nama_instansi' => 'Dinas Komunikasi dan Informatika',
            'nama_upr' => 'Bidang Statistik dan Data',
            'tugas_upr' => 'Mengelola portal satu data',
            'fungsi_upr' => 'Integrasi data sektoral',
            'tahun_penilaian' => 2026,
            'tahun_pelaksanaan' => 2026,
            'selera_risiko' => 12,
            'created_by' => $operator->id,
        ]);

        MkbKonteks::create([
            'layanan_id' => $layanan->id,
            'nama_instansi' => 'Dinas Komunikasi dan Informatika',
            'tahun_penilaian' => 2026,
            'nama_pemilik_risiko' => 'Kepala Diskominfo',
            'created_by' => $operator->id,
        ]);

        $response = $this->actingAs($operator)->get(route('export.layanan.bundle', $layanan));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/zip');

        $file = $response->baseResponse->getFile();
        $zipPath = $file->getPathname();
        $this->assertFileExists($zipPath);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipPath) === true);

        $entryNames = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryNames[] = $zip->getNameIndex($i);
        }

        // Harus ada 3 file: 00_Deskripsi, 01_MR, dan 04_MKB (MPN & MPR di-skip karena kosong)
        $this->assertCount(3, $entryNames);
        $this->assertContains('00_Deskripsi_Layanan_PORTAL_SATU_DATA.xlsx', $entryNames);
        $this->assertContains('01_MR_DISKOMINFO_PORTAL_SATU_DATA_2026.xlsx', $entryNames);
        $this->assertContains('04_MKB_DISKOMINFO_PORTAL_SATU_DATA_2026.xlsx', $entryNames);

        // Ekstrak 00_Deskripsi_Layanan untuk memverifikasi isi dan hyperlink-nya
        $deskripsiBytes = $zip->getFromName('00_Deskripsi_Layanan_PORTAL_SATU_DATA.xlsx');
        $this->assertNotFalse($deskripsiBytes);
        $zip->close();

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'desc_').'.xlsx';
        file_put_contents($tmpXlsx, $deskripsiBytes);

        try {
            $spreadsheet = IOFactory::load($tmpXlsx);
            $this->assertSame(2, $spreadsheet->getSheetCount());
            $this->assertSame('1. Profil Layanan', $spreadsheet->getSheet(0)->getTitle());
            $this->assertSame('2. Ringkasan Modul', $spreadsheet->getSheet(1)->getTitle());

            $sheet2 = $spreadsheet->getSheet(1);
            $this->assertSame('Sudah Terisi', $sheet2->getCell('E11')->getValue()); // MR
            $this->assertSame('Belum Terisi', $sheet2->getCell('E12')->getValue()); // MPN
            $this->assertSame('Belum Terisi', $sheet2->getCell('E13')->getValue()); // MPR
            $this->assertSame('Sudah Terisi', $sheet2->getCell('E14')->getValue()); // MKB

            $spreadsheet->disconnectWorksheets();
        } finally {
            @unlink($tmpXlsx);
            @unlink($zipPath);
        }
    }

    public function test_proteksi_akses_bundel_antar_operator_dan_admin(): void
    {
        $operatorOwner = User::factory()->create([
            'role_id' => $this->operatorRole->id,
            'nama_dinas' => 'Dinas Kesehatan',
            'alias' => 'DINKES',
        ]);
        $operatorLain = User::factory()->create([
            'role_id' => $this->operatorRole->id,
            'nama_dinas' => 'Dinas Pendidikan',
            'alias' => 'DISDIK',
        ]);
        $admin = User::factory()->create([
            'role_id' => $this->adminRole->id,
            'nama_dinas' => 'Diskominfo',
        ]);

        $layanan = Layanan::create([
            'created_by' => $operatorOwner->id,
            'nama_layanan' => 'SIMRS Daerah',
            'status_layanan' => 'berjalan',
            'target_pengguna' => 'publik/masyarakat',
            'sifat_data' => 'terbatas',
        ]);

        // Operator lain ditolak 403
        $this->actingAs($operatorLain)
            ->get(route('export.layanan.bundle', $layanan))
            ->assertForbidden();

        // Admin diizinkan 200 meskipun layanan belum memiliki konteks modul apa pun
        $adminRes = $this->actingAs($admin)
            ->get(route('export.layanan.bundle', $layanan));

        $adminRes->assertOk();
        $zipPath = $adminRes->baseResponse->getFile()->getPathname();
        @unlink($zipPath);
    }
}
