<?php

namespace Tests\Feature\Export;

use App\Models\MpnAlihPengetahuan;
use App\Models\MpnEvaluasiIndikator;
use App\Models\MpnIndikatorCapaian;
use App\Models\MpnPemanfaatan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Concerns\MembuatSkafoldMpn;
use Tests\TestCase;

class MpnExcelExportTest extends TestCase
{
    use MembuatSkafoldMpn, RefreshDatabase;

    public function test_operator_pemilik_dan_admin_dapat_export_excel_mpn_dengan_4_sheet_lengkap(): void
    {
        $data = $this->siapkanDataMpn();

        // Tambahkan Indikator Capaian (Tabel 1a) & Evaluasi (Form 4)
        $indikatorCapaian = MpnIndikatorCapaian::create([
            'mpn_konteks_id' => $data->konteks->id,
            'urutan' => 1,
            'indikator' => 'Persentase SOP layanan digital yang terdokumentasi',
            'kondisi_as_is' => 45.0,
            'kondisi_to_be' => 80.0,
        ]);

        MpnEvaluasiIndikator::create([
            'mpn_indikator_capaian_id' => $indikatorCapaian->id,
            'realisasi' => 85.0,
            'analisis' => 'Target terlampaui berkat lokakarya dokumentasi',
            'tindak_lanjut' => 'Pemeliharaan repositori berkala',
            'pelaksana_terkait' => 'Bidang Statistik & Persandian',
        ]);

        // Update Rencana Dokumentasi pada Pengetahuan
        $data->pengetahuan->rencanaDokumentasi()->updateOrCreate(
            ['mpn_pengetahuan_id' => $data->pengetahuan->id],
            [
                'target_tahun_ini' => true,
                'pemilik_pengetahuan' => 'Bidang E-Government',
                'tipe_teks' => true,
                'tipe_video' => true,
                'penanggung_jawab' => 'Pranata Komputer Ahli Muda',
                'target_waktu_dokumentasi' => 'TW III 2026',
            ]
        );

        // Update URL metadata pada Pengumpulan
        $data->pengumpulan->update([
            'penulis' => 'Budi Santoso',
            'kontributor' => 'Tim DevOps',
            'label_tags' => 'spbe, sop, panduan',
            'url' => 'https://drive.example.com/dokumen-sop',
        ]);

        // Tambah Pemanfaatan & Alih Pengetahuan (Form 3)
        MpnPemanfaatan::create([
            'mpn_pengumpulan_id' => $data->pengumpulan->id,
            'tanggal_pemanfaatan' => '2026-04-10',
            'jenis_pengguna' => 'Internal',
            'unit_pengguna' => 'Subbagian Umum',
            'tujuan_pemanfaatan' => 'Acuan operasional helpdesk',
            'rating' => 5,
            'created_by' => $data->operator->id,
        ]);

        MpnAlihPengetahuan::create([
            'mpn_pengumpulan_id' => $data->pengumpulan->id,
            'tanggal_kegiatan' => '2026-05-15',
            'metode_pelatihan' => true,
            'metode_workshop' => true,
            'penerima_pengetahuan' => 'Operator Layanan OPD',
            'hasil_evaluasi' => 'Peserta memahami alur eskalasi tiket',
        ]);

        $response = $this->actingAs($data->operator)
            ->get(route('export.mpn', $data->konteks));

        $response->assertOk();
        $binary = $response->streamedContent();
        $this->assertNotEmpty($binary);

        $tempFile = tempnam(sys_get_temp_dir(), 'mpn_test_').'.xlsx';
        file_put_contents($tempFile, $binary);

        $spreadsheet = IOFactory::load($tempFile);
        @unlink($tempFile);

        $this->assertSame(4, $spreadsheet->getSheetCount());
        $this->assertSame([
            '1. Form 1 Perencanaan',
            '2. Form 2 Pengumpulan',
            '3. Form 3 Pemanfaatan & Alih',
            '4. Form 4 Evaluasi',
        ], $spreadsheet->getSheetNames());

        // Sheet 1: Tabel 1a & 1b
        $sheet1 = $spreadsheet->getSheet(0);
        $this->assertSame('Persentase SOP layanan digital yang terdokumentasi', $sheet1->getCell('B11')->getValue());
        $this->assertSame('Pengetahuan Tes', $sheet1->getCell('D15')->getValue());
        $this->assertSame('Teks, Video', $sheet1->getCell('K15')->getValue());

        // Sheet 2: Form 2 Pengumpulan & Metadata URL Hyperlink
        $sheet2 = $spreadsheet->getSheet(1);
        $this->assertSame('MRP-TEST-2026-001', $sheet2->getCell('B10')->getValue());
        $this->assertSame('https://drive.example.com/dokumen-sop', $sheet2->getCell('T10')->getHyperlink()->getUrl());

        // Sheet 3: Form 3 Pemanfaatan & Alih
        $sheet3 = $spreadsheet->getSheet(2);
        $this->assertSame('Acuan operasional helpdesk', $sheet3->getCell('G11')->getValue());
        $this->assertSame('Pelatihan, Workshop', $sheet3->getCell('E15')->getValue());

        // Sheet 4: Form 4 Evaluasi (Gap = 85 - 80 = +5, Tercapai)
        $sheet4 = $spreadsheet->getSheet(3);
        $this->assertEquals(5, $sheet4->getCell('F10')->getValue());
        $this->assertSame('Tercapai', $sheet4->getCell('G10')->getValue());

        $spreadsheet->disconnectWorksheets();

        // Admin juga 200 OK
        $this->actingAs($data->admin)
            ->get(route('export.mpn', $data->konteks))
            ->assertOk();
    }

    public function test_operator_opd_lain_ditolak_403_saat_export_mpn(): void
    {
        $data = $this->siapkanDataMpn();
        $roleOperator = Role::firstOrCreate(['name' => 'operator'], ['label' => 'Operator']);
        $operatorLain = User::factory()->create(['role_id' => $roleOperator->id]);

        $this->actingAs($operatorLain)
            ->get(route('export.mpn', $data->konteks))
            ->assertForbidden();
    }
}
