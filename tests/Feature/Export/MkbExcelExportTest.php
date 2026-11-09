<?php

namespace Tests\Feature\Export;

use App\Models\Layanan;
use App\Models\MkbAksesTik;
use App\Models\MkbAnalisisDampak;
use App\Models\MkbEvaluasi;
use App\Models\MkbKontak;
use App\Models\MkbKonteks;
use App\Models\MkbKritikalitas;
use App\Models\MkbKritikalitasDetail;
use App\Models\MkbRencanaKomunikasi;
use App\Models\MkbStrategiPemulihan;
use App\Models\MkbSumberDaya;
use App\Models\MkbTim;
use App\Models\MkbUjiCoba;
use App\Models\MkbUjiCobaLangkah;
use App\Models\RefKriteriaBia;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class MkbExcelExportTest extends TestCase
{
    use RefreshDatabase;

    private function siapkanDataMkb(): object
    {
        $roleAdmin = Role::firstOrCreate(['name' => 'admin'], ['label' => 'Admin']);
        $roleOperator = Role::firstOrCreate(['name' => 'operator'], ['label' => 'Operator']);

        $admin = User::factory()->create(['role_id' => $roleAdmin->id]);
        $operator = User::factory()->create([
            'role_id' => $roleOperator->id,
            'nama_dinas' => 'Dinas Kependudukan dan Pencatatan Sipil',
            'alias' => 'DISDUKCAPIL',
        ]);
        $operatorLain = User::factory()->create(['role_id' => $roleOperator->id]);

        $layanan = Layanan::factory()->create([
            'nama_layanan' => 'Layanan Administrasi Kependudukan Online',
            'created_by' => $operator->id,
        ]);

        $konteks = MkbKonteks::create([
            'layanan_id' => $layanan->id,
            'tahun_penilaian' => 2026,
            'nama_instansi' => 'Dinas Kependudukan dan Pencatatan Sipil',
            'id_layanan_prioritas' => 'LP-DUKCAPIL-01',
            'nama_layanan_prioritas' => 'Layanan Administrasi Kependudukan Online',
            'deskripsi_layanan' => 'Pelayanan KK, KTP, dan Akta Kelahiran daring',
            'ruang_lingkup_layanan' => 'Seluruh penduduk kabupaten',
            'jenis_layanan' => 'Publik',
            'kategori_layanan' => 'Sangat Kritis',
            'pengguna_utama' => 'Masyarakat Umum',
            'jumlah_pengguna' => '50.000 warga/bulan',
            'target_ola' => '99.9% uptime',
            'keterkaitan_ekosistem_pemdi' => 'Ya',
            'ekosistem_pemdi' => 'Portal Pelayanan Publik Nasional',
            'deskripsi_ekosistem_pemdi' => 'Terintegrasi dengan SIAK Terpusat',
            'created_by' => $operator->id,
        ]);

        // Form 2-5 Tim MKB
        MkbTim::create([
            'mkb_konteks_id' => $konteks->id,
            'jenis_tim' => MkbTim::JENIS_TIM_MKB,
            'urutan' => 1,
            'nama' => 'Drs. Hendra Kusuma',
            'jabatan_tanggung_jawab' => 'Ketua Tim MKB',
            'wewenang' => 'Fungsi Pemilik Layanan',
            'uraian_tugas' => 'Mengambil keputusan aktivasi DRP',
        ]);

        // Form 6 Komunikasi & Form 7 Kontak
        MkbRencanaKomunikasi::create([
            'mkb_konteks_id' => $konteks->id,
            'urutan' => 1,
            'informasi_disampaikan' => 'Pemberitahuan gangguan layanan adminduk',
            'kategori_komunikasi' => 'Publik',
            'pengirim' => 'Humas Disdukcapil',
            'penerima' => 'Masyarakat',
            'media_komunikasi' => 'Website & Media Sosial Resmi',
            'waktu_frekuensi' => 'Maksimal 30 menit pasca insiden',
            'aktivitas' => 'Publikasi pengumuman darurat',
            'tujuan' => 'Menjaga transparansi dan mengarahkan ke layanan loket darurat',
        ]);

        MkbKontak::create([
            'mkb_konteks_id' => $konteks->id,
            'jenis_kontak' => MkbKontak::JENIS_INTERNAL,
            'urutan' => 1,
            'nama' => 'Rina Marlina',
            'jabatan' => 'Koordinator Server',
            'organisasi' => 'Disdukcapil',
            'alamat' => 'Jl. Pemuda No. 10',
            'telepon' => '081234567890',
            'email' => 'rina@pemda.go.id',
        ]);

        // Form 8 Sumber Daya & Akses TIK
        MkbSumberDaya::create([
            'mkb_konteks_id' => $konteks->id,
            'kategori' => MkbSumberDaya::KATEGORI_TIK,
            'urutan' => 1,
            'nama_sumber_daya' => 'Database Server Cluster',
            'kuantitas' => '2 Unit',
            'sumber_penyedia' => 'Pusat Data Daerah',
            'strategi_mitigasi' => 'Failover otomatis ke DRC',
        ]);

        MkbAksesTik::create([
            'mkb_konteks_id' => $konteks->id,
            'urutan' => 1,
            'sistem_tik' => 'VPN Gateway SIAK',
            'tipe_akses' => 'Administrator',
            'komentar' => 'Wajib menggunakan 2FA token',
        ]);

        // Form 9 Kritikalitas BIA 1.0
        $kriteriaRef = RefKriteriaBia::create([
            'kategori' => RefKriteriaBia::KATEGORI_DAMPAK_OPERASIONAL,
            'no_urut' => 1,
            'urutan_global' => 1,
            'kriteria' => 'Gangguan < 2 jam menghentikan layanan publik kritis',
            'bobot' => 10,
            'opsi_pilihan' => [['label' => 'Sangat Tinggi', 'skor' => 100]],
        ]);

        $kritikalitas = MkbKritikalitas::create([
            'mkb_konteks_id' => $konteks->id,
            'nama_layanan_tik' => $layanan->nama_layanan,
            'instansi' => $konteks->nama_instansi,
            'skor_dampak_operasional' => 48.0,
            'skor_ketergantungan_pengguna' => 35.0,
            'skor_solusi_alternatif' => 20.0,
            'skor_ketergantungan_sistem' => 20.0,
            'total_nilai' => 123.0,
            'persentase_nilai' => 85.42,
            'kesimpulan' => MkbKritikalitas::KESIMPULAN_DRP,
        ]);

        MkbKritikalitasDetail::create([
            'mkb_kritikalitas_id' => $kritikalitas->id,
            'ref_kriteria_bia_id' => $kriteriaRef->id,
            'pilihan' => 'Sangat Tinggi',
            'skor_pilihan' => 100,
            'bobot' => 10,
            'nilai_tertimbang' => 10.0,
            'keterangan' => 'Layanan kritis harian',
        ]);

        // Form 10 Analisis Dampak & Form 11 Strategi Pemulihan
        $dampak = MkbAnalisisDampak::create([
            'mkb_konteks_id' => $konteks->id,
            'urutan' => 1,
            'potensi_insiden' => 'Kerusakan storage utama pada jam pelayanan',
            'modul_terkait' => 'Modul Pengajuan KTP/KK',
            'mtpd' => '4 Jam',
            'rto' => '2 Jam',
            'rpo' => '15 Menit',
            'mbco' => '80% kapasitas transaksi normal',
            'kategori_dampak' => 'Sangat Tinggi',
            'prioritas_pemulihan' => 1,
            'dep_manusia' => '2 DBA & 1 Engineer Jaringan',
            'dep_sistem_tik' => 'SAN Storage & Database Replica',
            'kategori_keberlangsungan' => 'DRP',
            'skenario_1' => 'Switch ke storage replica di DRC',
        ]);

        $strategi = MkbStrategiPemulihan::create([
            'mkb_analisis_dampak_id' => $dampak->id,
            'urutan' => 1,
            'jenis_kejadian' => 'Kegagalan Perangkat Keras Storage',
            'kategori_pemulihan' => 'DRP',
            'metode_pemulihan' => 'Warm Standby Failover',
            'langkah_pemulihan' => "1. Verifikasi status replikasi\n2. Promosikan node DRC menjadi primary",
        ]);

        // Form 12 Uji Coba & Form 13 Evaluasi
        $uji = MkbUjiCoba::create([
            'mkb_konteks_id' => $konteks->id,
            'mkb_strategi_pemulihan_id' => $strategi->id,
            'kode_referensi' => 'UJI-DRP-2026-01',
            'judul_skenario' => 'Simulasi Failover Database Adminduk',
            'daftar_insiden' => 'Kerusakan storage utama pada jam pelayanan',
            'jenis_kejadian' => 'Bencana Teknis',
            'tujuan_uji' => 'Menguji RTO <= 2 Jam',
            'jenis_uji' => 'Simulasi Teknis (Failover Test)',
            'tanggal_uji' => '2026-06-20',
            'target_rto' => '2 Jam',
            'kriteria_keberhasilan' => 'Aplikasi kembali online dalam 90 menit',
        ]);

        MkbUjiCobaLangkah::create([
            'mkb_uji_coba_id' => $uji->id,
            'urutan' => 1,
            'tujuan_langkah' => 'Mengalihkan trafik DNS ke DRC',
            'waktu_target' => '15 Menit',
            'aktivitas' => 'Update routing DNS internal & publik',
            'aksi_detail' => 'Menjalankan skrip failover DNS',
            'pic' => 'Tim Jaringan',
            'output_diharapkan' => 'Trafik mengarah ke IP DRC',
            'waktu_aktual' => '12 Menit',
            'kondisi_aktual' => 'Berhasil tanpa kendala',
        ]);

        MkbEvaluasi::create([
            'mkb_uji_coba_id' => $uji->id,
            'urutan' => 1,
            'kode_referensi_uji' => 'UJI-DRP-2026-01',
            'hasil_uji_ringkasan' => 'Total waktu pemulihan 75 menit (memenuhi RTO 2 jam)',
            'pembelajaran' => 'Otomasi DNS mempercepat waktu switchover',
            'kendala_hambatan' => 'Dokumentasi IP cadangan perlu diperbarui',
            'rekomendasi_perbaikan' => 'Perbarui runbook jaringan',
            'jenis_perbaikan' => 'Prosedur / SOP',
            'penanggung_jawab' => 'Koordinator Infrastruktur',
            'target_waktu' => 'Juli 2026',
            'status_tindak_lanjut' => 'Selesai',
            'catatan' => 'Runbook versi 2.1 telah disahkan',
        ]);

        return (object) compact('admin', 'operator', 'operatorLain', 'layanan', 'konteks');
    }

    public function test_operator_pemilik_dan_admin_dapat_export_excel_mkb_dengan_6_sheet_lengkap(): void
    {
        $data = $this->siapkanDataMkb();

        $response = $this->actingAs($data->operator)
            ->get(route('export.mkb', $data->konteks));

        $response->assertOk();
        $binary = $response->streamedContent();
        $this->assertNotEmpty($binary);

        $tempFile = tempnam(sys_get_temp_dir(), 'mkb_test_').'.xlsx';
        file_put_contents($tempFile, $binary);

        $spreadsheet = IOFactory::load($tempFile);
        @unlink($tempFile);

        $this->assertSame(6, $spreadsheet->getSheetCount());
        $this->assertSame([
            '1. Form 1-5 Konteks & Tim',
            '2. Form 6-7 Kom & Kontak',
            '3. Form 8 Sumber Daya & TIK',
            '4. Form 9 Kritikalitas BIA 1.0',
            '5. Form 10-11 BIA & Strategi',
            '6. Form 12-13 Uji & Evaluasi',
        ], $spreadsheet->getSheetNames());

        // Sheet 1: Form 1-5 Konteks & Tim
        $sheet1 = $spreadsheet->getSheet(0);
        $this->assertSame('LP-DUKCAPIL-01', $sheet1->getCell('B6')->getValue());
        $this->assertSame('Drs. Hendra Kusuma', $sheet1->getCell('C21')->getValue());

        // Sheet 4: Form 9 Kritikalitas BIA 1.0 (Kesimpulan DRP)
        $sheet4 = $spreadsheet->getSheet(3);
        $this->assertSame('DRP', $sheet4->getCell('B14')->getValue());
        $this->assertSame('Sangat Tinggi', $sheet4->getCell('E17')->getValue());

        // Sheet 5: Form 10 & 11
        $sheet5 = $spreadsheet->getSheet(4);
        $this->assertSame('Kerusakan storage utama pada jam pelayanan', $sheet5->getCell('B11')->getValue());
        $this->assertSame('Warm Standby Failover', $sheet5->getCell('E15')->getValue());

        // Sheet 6: Form 12 & 13
        $sheet6 = $spreadsheet->getSheet(5);
        $this->assertSame('UJI-DRP-2026-01', $sheet6->getCell('B11')->getValue());
        $this->assertSame('12 Menit', $sheet6->getCell('J15')->getValue());
        $this->assertSame('Selesai', $sheet6->getCell('J19')->getValue());

        $spreadsheet->disconnectWorksheets();

        // Admin juga 200 OK
        $this->actingAs($data->admin)
            ->get(route('export.mkb', $data->konteks))
            ->assertOk();
    }

    public function test_operator_opd_lain_ditolak_403_saat_export_mkb(): void
    {
        $data = $this->siapkanDataMkb();

        $this->actingAs($data->operatorLain)
            ->get(route('export.mkb', $data->konteks))
            ->assertForbidden();
    }

    public function test_export_mkb_tetap_lengkap_dengan_fallback_konteks_sebelumnya_dan_derivasi_strategi_otomatis(): void
    {
        $data = $this->siapkanDataMkb();

        // Buat konteks tahun berikutnya (2027) yang baru memiliki Formulir 10 (Analisis Dampak) tanpa menyimpan eksplisit Form 11
        $konteksBaru = MkbKonteks::create([
            'layanan_id' => $data->layanan->id,
            'tahun_penilaian' => 2027,
            'nama_instansi' => 'Dinas Kependudukan dan Pencatatan Sipil',
            'id_layanan_prioritas' => 'LP-DUKCAPIL-01',
            'nama_layanan_prioritas' => 'Layanan Administrasi Kependudukan Online',
            'created_by' => $data->operator->id,
        ]);

        MkbAnalisisDampak::create([
            'mkb_konteks_id' => $konteksBaru->id,
            'urutan' => 1,
            'potensi_insiden' => 'Pusat data utama tidak tersedia akibat gangguan listrik skala besar',
            'modul_terkait' => 'Seluruh Modul Layanan',
            'mtpd' => '4 Jam',
            'rto' => '2 Jam',
            'rpo' => '1 Jam',
            'mbco' => '50% layanan prioritas',
            'kategori_dampak' => 'Sangat Tinggi',
            'prioritas_pemulihan' => 1,
            'kategori_keberlangsungan' => 'DRP',
            'skenario_1' => 'Menetapkan status bencana pusat data dan mengaktifkan tim DRP.',
            'skenario_2' => 'Mengaktifkan server dan aplikasi cadangan pada lokasi DRC.',
            'skenario_3' => 'Sinkronisasi balik data dari DRC ke pusat data utama.',
        ]);

        $response = $this->actingAs($data->operator)
            ->get(route('export.mkb', $konteksBaru));

        $response->assertOk();
        $tempFile = tempnam(sys_get_temp_dir(), 'mkb_fallback_').'.xlsx';
        file_put_contents($tempFile, $response->streamedContent());

        $spreadsheet = IOFactory::load($tempFile);
        @unlink($tempFile);

        // Sheet 1: Fallback ruang lingkup & Tim dari konteks baseline layanan yang sama
        $sheet1 = $spreadsheet->getSheet(0);
        $this->assertSame('Seluruh penduduk kabupaten', $sheet1->getCell('B9')->getValue());
        $this->assertSame('Drs. Hendra Kusuma', $sheet1->getCell('C21')->getValue());

        // Sheet 4: Fallback Kritikalitas BIA 1.0
        $sheet4 = $spreadsheet->getSheet(3);
        $this->assertSame('DRP', $sheet4->getCell('B14')->getValue());

        // Sheet 5: Form 10 dari konteks 2027 & Form 11 otomatis diturunkan dari Skenario 1, 2, 3
        $sheet5 = $spreadsheet->getSheet(4);
        $this->assertSame('Pusat data utama tidak tersedia akibat gangguan listrik skala besar', $sheet5->getCell('B11')->getValue());
        $this->assertSame('Gangguan Total Pusat Data (Data Center Utama)', $sheet5->getCell('C15')->getValue());
        $this->assertSame('DRP', $sheet5->getCell('D15')->getValue());
        $this->assertStringContainsString('Mengaktifkan server dan aplikasi cadangan pada lokasi DRC.', (string) $sheet5->getCell('F15')->getValue());

        $spreadsheet->disconnectWorksheets();
    }
}
