<?php

namespace Tests\Feature\Mkb;

use App\Models\MkbAnalisisDampak;
use App\Models\MkbKonteks;
use App\Models\MkbKritikalitas;
use App\Models\MkbKritikalitasDetail;
use App\Models\MkbStrategiPemulihan;
use App\Models\MkbUjiCoba;
use App\Models\RefKriteriaBia;
use Database\Seeders\RefKriteriaBiaSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MkbSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_unique_konteks_per_layanan_dan_tahun_penilaian(): void
    {
        $konteks = MkbKonteks::factory()->create(['tahun_penilaian' => 2026]);

        $this->expectException(QueryException::class);
        MkbKonteks::factory()->create([
            'layanan_id' => $konteks->layanan_id,
            'tahun_penilaian' => 2026,
        ]);
    }

    public function test_relasi_satu_ke_satu_kritikalitas_unik_per_konteks(): void
    {
        $konteks = MkbKonteks::factory()->create();
        MkbKritikalitas::factory()->create(['mkb_konteks_id' => $konteks->id]);

        $this->expectException(QueryException::class);
        MkbKritikalitas::factory()->create(['mkb_konteks_id' => $konteks->id]);
    }

    public function test_relasi_satu_ke_satu_strategi_pemulihan_unik_per_analisis_dampak(): void
    {
        $dampak = MkbAnalisisDampak::factory()->create();
        MkbStrategiPemulihan::factory()->create(['mkb_analisis_dampak_id' => $dampak->id]);

        $this->expectException(QueryException::class);
        MkbStrategiPemulihan::factory()->create(['mkb_analisis_dampak_id' => $dampak->id]);
    }

    public function test_unique_kritikalitas_detail_per_kritikalitas_dan_kriteria_bia(): void
    {
        $this->seed(RefKriteriaBiaSeeder::class);
        $kritikalitas = MkbKritikalitas::factory()->create();
        $ref = RefKriteriaBia::firstOrFail();

        MkbKritikalitasDetail::factory()->create([
            'mkb_kritikalitas_id' => $kritikalitas->id,
            'ref_kriteria_bia_id' => $ref->id,
        ]);

        $this->expectException(QueryException::class);
        MkbKritikalitasDetail::factory()->create([
            'mkb_kritikalitas_id' => $kritikalitas->id,
            'ref_kriteria_bia_id' => $ref->id,
        ]);
    }

    public function test_hapus_konteks_secara_permanen_menghapus_seluruh_tabel_anak_cascade(): void
    {
        $this->seed(RefKriteriaBiaSeeder::class);
        $konteks = MkbKonteks::factory()->create();
        $konteks->tim()->create([
            'jenis_tim' => 'tim_mkb',
            'urutan' => 1,
            'nama' => 'Ketua Tim',
            'jabatan_tanggung_jawab' => 'Pengarah',
            'wewenang' => 'Sekretaris Daerah',
        ]);
        $dampak = MkbAnalisisDampak::factory()->create(['mkb_konteks_id' => $konteks->id]);
        $strategi = MkbStrategiPemulihan::factory()->create(['mkb_analisis_dampak_id' => $dampak->id]);
        $uji = MkbUjiCoba::factory()->forStrategi($strategi)->create(['mkb_konteks_id' => $konteks->id]);
        $uji->langkah()->create([
            'urutan' => 1,
            'tujuan_langkah' => 'Tujuan',
            'aktivitas' => 'Aktivitas',
            'aksi_detail' => 'Aksi',
            'output_diharapkan' => 'Output',
        ]);
        $uji->evaluasi()->create([
            'urutan' => 1,
            'kode_referensi_uji' => 'UCB-01',
            'hasil_uji_ringkasan' => 'Hasil',
            'pembelajaran' => 'Pembelajaran',
            'rekomendasi_perbaikan' => 'Rekomendasi',
            'jenis_perbaikan' => 'SOP',
            'penanggung_jawab' => 'PIC',
            'target_waktu' => 'Q3',
            'status_tindak_lanjut' => 'Direncanakan',
        ]);

        $konteks->forceDelete();

        foreach ([
            'mkb_konteks',
            'mkb_tim',
            'mkb_analisis_dampak',
            'mkb_strategi_pemulihan',
            'mkb_uji_coba',
            'mkb_uji_coba_langkah',
            'mkb_evaluasi',
        ] as $tabel) {
            $this->assertSame(0, DB::table($tabel)->count(), "$tabel harus kosong setelah forceDelete konteks");
        }
    }

    public function test_soft_delete_mengisi_deleted_by_pada_tiga_tabel_utama(): void
    {
        $konteks = MkbKonteks::factory()->create();
        $dampak = MkbAnalisisDampak::factory()->create(['mkb_konteks_id' => $konteks->id]);
        $uji = MkbUjiCoba::factory()->create(['mkb_konteks_id' => $konteks->id]);
        $user = $konteks->creator;

        $this->actingAs($user);
        $uji->delete();
        $dampak->delete();
        $konteks->delete();

        $this->assertSoftDeleted('mkb_uji_coba', ['id' => $uji->id, 'deleted_by' => $user->id]);
        $this->assertSoftDeleted('mkb_analisis_dampak', ['id' => $dampak->id, 'deleted_by' => $user->id]);
        $this->assertSoftDeleted('mkb_konteks', ['id' => $konteks->id, 'deleted_by' => $user->id]);
    }

    public function test_soft_delete_induk_tidak_menghapus_anak_dan_restore_mengembalikan_data_utuh(): void
    {
        $konteks = MkbKonteks::factory()->create();
        $dampak = MkbAnalisisDampak::factory()->create(['mkb_konteks_id' => $konteks->id]);
        $strategi = MkbStrategiPemulihan::factory()->create([
            'mkb_analisis_dampak_id' => $dampak->id,
            'metode_pemulihan' => 'Failover ke DRC',
        ]);
        $uji = MkbUjiCoba::factory()->forStrategi($strategi)->create(['mkb_konteks_id' => $konteks->id]);
        $uji->evaluasi()->create([
            'urutan' => 1,
            'kode_referensi_uji' => 'UCB-01',
            'hasil_uji_ringkasan' => 'Pulih dalam 45 menit',
            'pembelajaran' => 'SOP berjalan efektif',
            'rekomendasi_perbaikan' => 'Pertahankan jadwal latihan',
            'jenis_perbaikan' => 'SOP',
            'penanggung_jawab' => 'Kabid Aptika',
            'target_waktu' => 'Semester 2',
            'status_tindak_lanjut' => 'Selesai',
        ]);

        $uji->delete();
        $dampak->delete();
        $konteks->delete();

        $this->assertSame(1, DB::table('mkb_strategi_pemulihan')->count());
        $this->assertSame(1, DB::table('mkb_evaluasi')->count());

        $konteks->restore();
        $dampak->restore();
        $uji->restore();

        $this->assertSame('Failover ke DRC', MkbAnalisisDampak::find($dampak->id)->strategiPemulihan->metode_pemulihan);
        $this->assertSame('Pulih dalam 45 menit', MkbUjiCoba::find($uji->id)->evaluasi()->first()->hasil_uji_ringkasan);
    }
}
