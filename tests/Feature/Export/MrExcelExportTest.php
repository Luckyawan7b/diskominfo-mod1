<?php

namespace Tests\Feature\Export;

use App\Models\Layanan;
use App\Models\MrIndikatorKinerja;
use App\Models\MrKolomTambahan;
use App\Models\MrKonteks;
use App\Models\MrLampiran;
use App\Models\MrLayananDigital;
use App\Models\MrPemantauanRisiko;
use App\Models\MrRisiko;
use App\Models\MrRisikoPerlakuan;
use App\Models\MrRisikoResidual;
use App\Models\MrSasaranUpr;
use App\Models\MrStrukturPelaksana;
use App\Models\RefSasaranNasional;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class MrExcelExportTest extends TestCase
{
    use RefreshDatabase;

    private function siapkanDataMr(): object
    {
        $roleAdmin = Role::firstOrCreate(['name' => 'admin'], ['label' => 'Admin']);
        $roleOperator = Role::firstOrCreate(['name' => 'operator'], ['label' => 'Operator']);

        $admin = User::factory()->create(['role_id' => $roleAdmin->id]);
        $operator = User::factory()->create([
            'role_id' => $roleOperator->id,
            'nama_dinas' => 'Dinas Komunikasi dan Informatika',
            'alias' => 'DISKOMINFO',
        ]);
        $operatorLain = User::factory()->create(['role_id' => $roleOperator->id]);

        $layanan = Layanan::factory()->create([
            'nama_layanan' => 'Sistem Layanan Publik Terpadu',
            'created_by' => $operator->id,
        ]);

        $konteks = MrKonteks::create([
            'layanan_id' => $layanan->id,
            'nama_instansi' => 'Dinas Komunikasi dan Informatika',
            'nama_upr' => 'Bidang Penyelenggaraan E-Government',
            'tugas_upr' => 'Menyelenggarakan infrastruktur dan layanan SPBE',
            'fungsi_upr' => 'Pengelolaan pusat data dan integrasi aplikasi',
            'tahun_penilaian' => 2026,
            'tahun_pelaksanaan' => 2026,
            'selera_risiko' => 12,
            'created_by' => $operator->id,
        ]);

        MrStrukturPelaksana::create([
            'mr_konteks_id' => $konteks->id,
            'pemilik_risiko' => 'Kepala Dinas Kominfo',
            'koordinator_risiko' => 'Sekretaris Dinas',
            'pengelola_risiko' => 'Kepala Bidang E-Government',
        ]);

        $sasaranNas = RefSasaranNasional::create([
            'teks_sasaran' => 'Terwujudnya Tata Kelola Pemerintahan Digital yang Andal',
        ]);

        $sasaranUpr = MrSasaranUpr::create([
            'mr_konteks_id' => $konteks->id,
            'ref_sasaran_nasional_id' => $sasaranNas->id,
            'sasaran_upr' => 'Meningkatnya ketersediaan layanan digital pemda',
            'urutan' => 1,
        ]);

        MrIndikatorKinerja::create([
            'mr_sasaran_upr_id' => $sasaranUpr->id,
            'indikator_kinerja' => 'Persentase uptime server utama',
            'target_kinerja' => '99.5%',
            'urutan' => 1,
        ]);

        $risiko = MrRisiko::create([
            'mr_konteks_id' => $konteks->id,
            'mr_sasaran_upr_id' => $sasaranUpr->id,
            'sasaran_pembangunan_nasional_snapshot' => $sasaranNas->teks_sasaran,
            'sasaran_upr_snapshot' => $sasaranUpr->sasaran_upr,
            'indikator_kinerja_snapshot' => 'Persentase uptime server utama',
            'kode_risiko' => 'R-EGOV-01',
            'peristiwa_risiko' => 'Gangguan listrik dan jaringan pada ruang server utama',
            'kategori_risiko' => 'Risiko Operasional SPBE',
            'penyebab' => 'UPS cadangan belum diperbarui',
            'dampak' => 'Layanan publik tidak dapat diakses selama 4 jam',
            'area_dampak' => 'Gangguan Terhadap Layanan Organisasi',
            'level_kemungkinan' => 4,
            'level_dampak' => 5,
            'besaran_risiko' => 20,
            'prioritas_risiko' => 1,
            'created_by' => $operator->id,
        ]);

        MrRisikoPerlakuan::create([
            'mr_risiko_id' => $risiko->id,
            'keputusan_perlakuan' => 'Mengurangi risiko',
            'deskripsi_detail_perlakuan' => 'Pengadaan UPS redundant dan genset otomatis',
            'waktu_rencana_perlakuan' => 'Triwulan II 2026',
            'penanggung_jawab' => 'Kabid E-Gov',
        ]);

        MrRisikoResidual::create([
            'mr_risiko_id' => $risiko->id,
            'level_kemungkinan' => 2,
            'level_dampak' => 3,
            'besaran_risiko' => 6,
            'keterangan_residual' => 'Risiko turun ke level Sedang setelah pemasangan UPS ganda',
        ]);

        MrKolomTambahan::updateOrCreate(
            ['mr_risiko_id' => $risiko->id],
            [
                'layanan_pendukung' => 'Data Center Pemda',
                'layanan_prioritas' => 'Prioritas',
                'pemilik_layanan' => 'Milik sendiri',
                'strategis_atau_operasional' => 'Strategis',
                'lintas_sektor' => true,
                'ippd_terkait' => 'Indeks SPBE',
                'membutuhkan_perubahan' => true,
            ]
        );

        MrLayananDigital::updateOrCreate(
            ['mr_risiko_id' => $risiko->id],
            [
                'perlu_mkb' => true,
                'pic' => 'Tim Infrastruktur',
                'target_waktu_penyusunan' => 'Semester I 2026',
            ]
        );

        MrLampiran::create([
            'lampirable_type' => MrRisiko::class,
            'lampirable_id' => $risiko->id,
            'nama_file' => 'SOP_Mitigasi_Server.pdf',
            'path_file' => 'lampiran/sop_mitigasi.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_kb' => 250,
            'uploaded_by' => $operator->id,
        ]);

        $pemantauan = MrPemantauanRisiko::create([
            'mr_risiko_id' => $risiko->id,
            'periode' => 'semester_1',
            'tahun' => 2026,
            'hasil_pelaksanaan' => 'UPS cadangan telah terpasang dan diuji coba',
            'data_dukung_catatan' => 'Berita acara instalasi BAST-09',
            'link_bukti_dukung' => 'https://drive.google.com/file/d/bast-ups-2026/view',
            'created_by' => $operator->id,
        ]);

        $pemantauanLegacy = MrPemantauanRisiko::create([
            'mr_risiko_id' => $risiko->id,
            'periode' => 'semester_2',
            'tahun' => 2026,
            'hasil_pelaksanaan' => 'Evaluasi lanjutan UPS dan genset',
            'data_dukung_catatan' => 'Lampiran berkas lama',
            'created_by' => $operator->id,
        ]);

        MrLampiran::create([
            'lampirable_type' => MrPemantauanRisiko::class,
            'lampirable_id' => $pemantauanLegacy->id,
            'nama_file' => 'BAST_UPS.pdf',
            'path_file' => 'lampiran/bast_ups.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_kb' => 310,
            'uploaded_by' => $operator->id,
        ]);

        return (object) compact('admin', 'operator', 'operatorLain', 'layanan', 'konteks', 'risiko');
    }

    public function test_operator_pemilik_dan_admin_dapat_export_excel_mr_dengan_5_sheet_lengkap(): void
    {
        $data = $this->siapkanDataMr();

        // 1. Uji akses Operator Pemilik
        $response = $this->actingAs($data->operator)
            ->get(route('export.mr', $data->konteks));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $binary = $response->streamedContent();
        $this->assertNotEmpty($binary);

        $tempFile = tempnam(sys_get_temp_dir(), 'mr_test_').'.xlsx';
        file_put_contents($tempFile, $binary);

        $spreadsheet = IOFactory::load($tempFile);
        @unlink($tempFile);

        $this->assertSame(5, $spreadsheet->getSheetCount());
        $this->assertSame([
            '1. Konteks & Struktur',
            '2. Sasaran UPR',
            '3. Kertas Kerja Risiko',
            '4. Peta Risiko 5x5',
            '5. Pemantauan Risiko',
        ], $spreadsheet->getSheetNames());

        // Verifikasi isi Sheet 1 (Konteks & Struktur)
        $sheet1 = $spreadsheet->getSheet(0);
        $this->assertSame('Dinas Komunikasi dan Informatika', $sheet1->getCell('B4')->getValue());
        $this->assertSame('Kepala Dinas Kominfo', $sheet1->getCell('C17')->getValue());

        // Verifikasi isi Sheet 3 (Kertas Kerja Risiko)
        $sheet3 = $spreadsheet->getSheet(2);
        $this->assertSame('R-EGOV-01', $sheet3->getCell('B11')->getValue());
        $this->assertSame('Sangat Tinggi', $sheet3->getCell('N11')->getValue());
        $this->assertSame('SOP_Mitigasi_Server.pdf', $sheet3->getCell('U11')->getValue());
        $this->assertStringContainsString('storage/lampiran/sop_mitigasi.pdf', $sheet3->getCell('U11')->getHyperlink()->getUrl());

        // Verifikasi isi Sheet 4 (Peta Risiko 5x5) memuat kode risiko R-EGOV-01
        $sheet4 = $spreadsheet->getSheet(3);
        // Kemungkinan 4 (baris kedua matriks), Dampak 5 (kolom F)
        $this->assertStringContainsString('R-EGOV-01', (string) $sheet4->getCell('F12')->getValue());

        // Verifikasi isi Sheet 5 (Pemantauan Risiko)
        $sheet5 = $spreadsheet->getSheet(4);
        $this->assertSame('Semester 1', $sheet5->getCell('F10')->getValue());
        $this->assertSame('https://drive.google.com/file/d/bast-ups-2026/view', $sheet5->getCell('I10')->getValue());
        $this->assertSame('https://drive.google.com/file/d/bast-ups-2026/view', $sheet5->getCell('I10')->getHyperlink()->getUrl());
        $this->assertSame('Semester 2', $sheet5->getCell('F11')->getValue());
        $this->assertSame('BAST_UPS.pdf', $sheet5->getCell('I11')->getValue());

        $spreadsheet->disconnectWorksheets();

        // 2. Uji akses Admin juga 200 OK
        $this->actingAs($data->admin)
            ->get(route('export.mr', $data->konteks))
            ->assertOk();
    }

    public function test_operator_opd_lain_ditolak_403_saat_export_mr(): void
    {
        $data = $this->siapkanDataMr();

        $this->actingAs($data->operatorLain)
            ->get(route('export.mr', $data->konteks))
            ->assertForbidden();
    }
}
