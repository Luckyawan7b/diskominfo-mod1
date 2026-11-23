<?php

namespace Tests\Feature\Mrp;

use App\Models\Layanan;
use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrpKueri;
use App\Models\MrpMasalah;
use App\Models\MrpPermintaanLayanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatSkafoldMrp;
use Tests\TestCase;

class MrpModelTest extends TestCase
{
    use MembuatSkafoldMrp, RefreshDatabase;

    public function test_untuk_layanan_tahun_idempoten_dan_mengisi_created_by_default(): void
    {
        $data = $this->siapkanDataMrp();

        // Panggilan untuk tahun yang sudah ada (2026) mengembalikan baris yang sama
        $sama = MrpKonteks::untukLayananTahun($data->layanan, 2026);
        $this->assertSame($data->konteks->id, $sama->id);

        // Panggilan dengan ID integer untuk tahun baru (2027) membuat baris baru
        $baru = MrpKonteks::untukLayananTahun($data->layanan->id, 2027);
        $this->assertSame(2027, $baru->tahun_penilaian);
        $this->assertSame($data->operator->id, $baru->created_by);
    }

    public function test_is_editable_by_memvalidasi_guest_operator_pemilik_operator_lain_dan_admin(): void
    {
        $data = $this->siapkanDataMrp();
        $lain = $this->buatOperatorLainMrp();

        $this->assertTrue($data->konteks->isEditableByOperator());
        $this->assertFalse($data->konteks->isEditableBy(null));
        $this->assertTrue($data->konteks->isEditableBy($data->operator));
        $this->assertTrue($data->konteks->isEditableBy($data->admin));
        $this->assertFalse($data->konteks->isEditableBy($lain->operator));
    }

    public function test_accessor_identitas_pelapor_pada_mrp_kueri_dengan_dan_tanpa_email(): void
    {
        $data = $this->siapkanDataMrp();

        $this->assertSame('3517xxxxxxxx0001 (budi@email.com)', $data->kueri->identitas_pelapor);

        $kueriTanpaEmail = MrpKueri::factory()->create([
            'mrp_konteks_id' => $data->konteks->id,
            'id_pengguna' => 'NIP-19900101',
            'email' => null,
        ]);
        $this->assertSame('NIP-19900101', $kueriTanpaEmail->identitas_pelapor);
    }

    public function test_lifecycle_hooks_pembersihan_kondisional_dan_audit_trail_semua_model(): void
    {
        $data = $this->siapkanDataMrp();

        $this->actingAs($data->admin);

        // Update Permintaan Layanan -> mencatat updated_by = admin
        $data->permintaan->update(['status' => MrpPermintaanLayanan::STATUS_DITUTUP]);
        $this->assertSame($data->admin->id, $data->permintaan->fresh()->updated_by);
        $this->assertTrue($data->permintaan->fresh()->updater->is($data->admin));
        $this->assertTrue($data->permintaan->fresh()->creator->is($data->operator));

        // Update Kueri apakah_insiden = false -> mrp_insiden_id otomatis null
        $data->kueri->update(['apakah_insiden' => false]);
        $this->assertNull($data->kueri->fresh()->mrp_insiden_id);
        $this->assertSame($data->admin->id, $data->kueri->fresh()->updated_by);

        // Buat Masalah dengan apakah_memerlukan_perubahan = false -> deskripsi_perubahan otomatis null
        $prbTanpaPerubahan = MrpMasalah::factory()->create([
            'mrp_konteks_id' => $data->konteks->id,
            'apakah_memerlukan_perubahan' => false,
            'deskripsi_perubahan' => 'Harus dikosongkan otomatis',
        ]);
        $this->assertNull($prbTanpaPerubahan->deskripsi_perubahan);

        // Update Insiden waktu_selesai -> realisasi_penyelesaian otomatis terhitung ulang & updated_by tercatat
        $data->insiden->update(['waktu_selesai' => '2026-05-09 10:52:00']);
        $this->assertSame('3 Jam 00 Menit', $data->insiden->fresh()->realisasi_penyelesaian);
        $this->assertSame($data->admin->id, $data->insiden->fresh()->updated_by);
    }

    public function test_relasi_eloquent_dari_layanan_dan_mrp_konteks_berfungsi_lengkap(): void
    {
        $data = $this->siapkanDataMrp();

        $this->assertTrue($data->layanan->mrpKonteks->is($data->konteks));
        $this->assertCount(1, $data->layanan->mrpKonteksHistory);
        $this->assertTrue($data->konteks->creator->is($data->operator));
        $this->assertCount(1, $data->konteks->permintaanLayanan);
        $this->assertCount(1, $data->konteks->kueri);
        $this->assertCount(1, $data->konteks->insiden);
        $this->assertCount(1, $data->konteks->masalah);
    }
}
