<?php

namespace Tests\Feature\Export;

use App\Models\MprAnalisisOrganisasi;
use App\Models\MprAnalisisPrioritas;
use App\Models\MprAnalisisRisiko;
use App\Models\MprEvaluasi;
use App\Models\MprImplementasi;
use App\Models\MprIndikatorKeberhasilan;
use App\Models\MprKomunikasi;
use App\Models\MprLogbook;
use App\Models\MprOrgArea;
use App\Models\MprPelatihan;
use App\Models\MprPersetujuan;
use App\Models\MprStakeholder;
use App\Models\MprStrategi;
use App\Models\MprSumberDaya;
use App\Models\MrLampiran;
use App\Models\RefAreaDampakOrg;
use App\Models\RefIndikatorAreaDampak;
use App\Models\RefStrategiIt;
use App\Models\RefStrategiOrganisasi;
use App\Models\RefUkuranKompleksitas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Concerns\MembuatSkafoldMpr;
use Tests\TestCase;

class MprExcelExportTest extends TestCase
{
    use MembuatSkafoldMpr, RefreshDatabase;

    public function test_operator_pemilik_dan_admin_dapat_export_excel_mpr_dengan_7_sheet_lengkap(): void
    {
        $data = $this->siapkanDataMpr();
        $perubahan = $data->perubahan;
        $perubahan->update(['id_perubahan' => 'MPR-KOMINFO-2026-001']);

        // Form 1.2 Analisis Prioritas
        MprAnalisisPrioritas::create([
            'mpr_konteks_id' => $data->konteks->id,
            'nama_layanan_prioritas' => $data->layanan->nama_layanan,
            'kondisi_perlu_berubah' => 'Proses verifikasi masih manual',
            'as_is' => 'Verifikasi 3 hari kerja',
            'to_be' => 'Verifikasi otomatis kurang dari 1 jam',
            'prioritas' => 1,
            'urutan' => 1,
        ]);

        // Form 2.A Analisis Risiko Teknis
        MprAnalisisRisiko::create([
            'mpr_perubahan_id' => $perubahan->id,
            'layanan_id' => $data->layanan->id,
            'kode_risiko' => 'MPR-R-01',
            'sumber_risiko' => 'baru',
            'risiko' => 'Downtime saat migrasi skema database',
            'penyebab' => 'Perubahan struktur tabel transaksi utama',
            'level_kemungkinan' => 4,
            'level_dampak' => 5,
            'besaran_risiko' => 20,
            'perencanaan_keberlangsungan' => 'Backup penuh sebelum cutover',
            'created_by' => $data->operator->id,
        ]);

        MprPersetujuan::create([
            'mpr_perubahan_id' => $perubahan->id,
            'tahap' => 'analisis_teknis',
            'status' => 'Disetujui',
            'pic_penyetuju' => 'Kabid Aplikasi Informatika',
            'tanggal' => '2026-03-01',
            'catatan' => 'Lanjutkan dengan skenario rollback siap pakai',
        ]);

        // Form 2.B Analisis Dampak Organisasi
        $kompleksitas = RefUkuranKompleksitas::firstOrCreate(
            ['nama' => 'Tinggi'],
            ['definisi' => 'Perubahan berdampak luas lintas unit', 'bobot' => 3]
        );
        $areaRef = RefAreaDampakOrg::firstOrCreate(
            ['nama' => 'Proses Bisnis'],
            ['urutan' => 1]
        );
        $indArea = RefIndikatorAreaDampak::create([
            'ref_area_dampak_org_id' => $areaRef->id,
            'teks' => 'Perubahan alur persetujuan lintas bidang',
            'urutan' => 1,
        ]);

        $org = MprAnalisisOrganisasi::create([
            'mpr_perubahan_id' => $perubahan->id,
            'ref_ukuran_kompleksitas_id' => $kompleksitas->id,
            'rekomendasi' => 'Sosialisasi intensif dan pendampingan teknis',
        ]);

        $orgArea = MprOrgArea::create([
            'mpr_analisis_organisasi_id' => $org->id,
            'ref_area_dampak_org_id' => $areaRef->id,
            'ref_ukuran_kompleksitas_id' => $kompleksitas->id,
        ]);
        $orgArea->indikator()->attach($indArea->id);

        // Form 3 Perencanaan
        MprImplementasi::create([
            'mpr_perubahan_id' => $perubahan->id,
            'tanggal_mulai' => '2026-04-01',
            'tanggal_selesai' => '2026-04-30',
            'jangka_waktu' => '30 Hari',
            'pic_implementasi' => 'Tim Integrasi Sistem',
        ]);

        $stratIt = RefStrategiIt::firstOrCreate(['nama' => 'Canary Deployment']);
        $stratOrg = RefStrategiOrganisasi::firstOrCreate(['nama' => 'Pendampingan Bertahap']);

        MprStrategi::create([
            'mpr_perubahan_id' => $perubahan->id,
            'ref_strategi_it_id' => $stratIt->id,
            'deskripsi_strategi_it' => 'Rilis ke 10% pengguna terlebih dahulu',
            'rollback_plan' => 'Restore snapshot database v1',
            'ref_strategi_organisasi_id' => $stratOrg->id,
            'detail_strategi_organisasi' => 'Bimbingan teknis per OPD',
        ]);

        MprSumberDaya::create([
            'mpr_perubahan_id' => $perubahan->id,
            'jenis' => 'TIK',
            'deskripsi' => 'Server staging tambahan',
            'alokasi_anggaran' => 25000000,
            'skema_pembiayaan' => 'APBD 2026',
            'pic' => 'Subbag Perencanaan',
            'urutan' => 1,
        ]);

        MprStakeholder::create([
            'mpr_perubahan_id' => $perubahan->id,
            'nama_stakeholder' => 'Admin Pelayanan Kecamatan',
        ]);

        MprKomunikasi::create([
            'mpr_perubahan_id' => $perubahan->id,
            'informasi' => 'Jadwal pemeliharaan dan cutover',
            'pengirim' => 'Diskominfo',
            'target_audiens' => 'Seluruh OPD',
            'media_komunikasi' => 'Surat Edaran & Grup WA Resmi',
            'periode_komunikasi' => 'H-7 sebelum rilis',
        ]);

        MprPelatihan::create([
            'mpr_perubahan_id' => $perubahan->id,
            'nama_pelatihan' => 'Bimtek Modul Verifikasi Otomatis',
            'target_peserta' => 'Operator OPD',
            'target_jumlah' => 45,
            'metode_pelatihan' => 'Tatap Muka',
            'tanggal_pelaksanaan' => '2026-04-15',
        ]);

        // Form 4.0 Evaluasi & Indikator Keberhasilan
        MprIndikatorKeberhasilan::create([
            'mpr_perubahan_id' => $perubahan->id,
            'indikator' => 'Waktu rata-rata verifikasi berkas',
            'satuan' => 'Menit',
            'target' => 30,
            'realisasi' => 20,
            'urutan' => 1,
        ]);

        MprEvaluasi::create([
            'mpr_perubahan_id' => $perubahan->id,
            'hasil' => 'Berhasil',
            'lesson_learned' => 'Uji beban sebelum rilis sangat membantu kelancaran migrasi',
            'rekomendasi_solusi' => 'Terapkan otomatis di modul layanan lain',
        ]);

        // Form 5.0 Logbook
        $logbook = MprLogbook::create([
            'mpr_perubahan_id' => $perubahan->id,
            'unit_pelaksana' => 'Bidang E-Gov',
            'pic_pelaksana' => 'Andi Wijaya',
            'tanggal_mulai' => '2026-04-01',
            'tanggal_selesai' => '2026-04-28',
            'catatan' => 'Seluruh tahapan cutover berjalan sesuai jadwal',
            'bukti_url' => 'https://example.com/log-cutover',
            'status_perubahan' => 'Berhasil',
        ]);

        MrLampiran::create([
            'lampirable_type' => MprLogbook::class,
            'lampirable_id' => $logbook->id,
            'nama_file' => 'Berita_Acara_Cutover.pdf',
            'path_file' => 'lampiran/ba_cutover.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_kb' => 420,
            'uploaded_by' => $data->operator->id,
        ]);

        $response = $this->actingAs($data->operator)
            ->get(route('export.mpr', $data->konteks));

        $response->assertOk();
        $binary = $response->streamedContent();
        $this->assertNotEmpty($binary);

        $tempFile = tempnam(sys_get_temp_dir(), 'mpr_test_').'.xlsx';
        file_put_contents($tempFile, $binary);

        $spreadsheet = IOFactory::load($tempFile);
        @unlink($tempFile);

        $this->assertSame(7, $spreadsheet->getSheetCount());
        $this->assertSame([
            '1. Form 1.1 & 1.2 Prioritas',
            '2. Form 1.3 Daftar Perubahan',
            '3. Form 2.A Analisis Risiko',
            '4. Form 2.B Dampak Organisasi',
            '5. Form 3 Perencanaan',
            '6. Form 4.0 Evaluasi',
            '7. Form 5.0 Logbook',
        ], $spreadsheet->getSheetNames());

        // Sheet 2: Form 1.3 Daftar Perubahan memuat ID Perubahan MPR-KOMINFO-2026-001
        $sheet2 = $spreadsheet->getSheet(1);
        $this->assertSame('MPR-KOMINFO-2026-001', $sheet2->getCell('B11')->getValue());

        // Sheet 3: Form 2.A Analisis Risiko (Besaran 20 -> Tinggi pada skala 3-level MPR)
        $sheet3 = $spreadsheet->getSheet(2);
        $this->assertSame('MPR-R-01', $sheet3->getCell('D11')->getValue());
        $this->assertSame('Tinggi', $sheet3->getCell('K11')->getValue());
        $this->assertSame('Disetujui', $sheet3->getCell('M11')->getValue());

        // Sheet 7: Form 5.0 Logbook
        $sheet7 = $spreadsheet->getSheet(6);
        $this->assertSame('Berita_Acara_Cutover.pdf', $sheet7->getCell('L11')->getValue());
        $this->assertStringContainsString('storage/lampiran/ba_cutover.pdf', $sheet7->getCell('L11')->getHyperlink()->getUrl());

        $spreadsheet->disconnectWorksheets();

        // Admin juga 200 OK
        $this->actingAs($data->admin)
            ->get(route('export.mpr', $data->konteks))
            ->assertOk();
    }

    public function test_operator_opd_lain_ditolak_403_saat_export_mpr(): void
    {
        $data = $this->siapkanDataMpr();
        $lain = $this->buatOperatorLainMpr();

        $this->actingAs($lain->operator)
            ->get(route('export.mpr', $data->konteks))
            ->assertForbidden();
    }
}
