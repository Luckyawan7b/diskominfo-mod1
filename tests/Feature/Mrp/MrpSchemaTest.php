<?php

namespace Tests\Feature\Mrp;

use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrpKueri;
use App\Models\MrpMasalah;
use App\Models\MrpPermintaanLayanan;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MembuatSkafoldMrp;
use Tests\TestCase;

class MrpSchemaTest extends TestCase
{
    use MembuatSkafoldMrp, RefreshDatabase;

    public function test_unique_konteks_mrp_per_layanan_dan_tahun_penilaian(): void
    {
        $data = $this->siapkanDataMrp();

        $this->expectException(QueryException::class);
        MrpKonteks::factory()->create([
            'layanan_id' => $data->layanan->id,
            'tahun_penilaian' => 2026,
        ]);
    }

    public function test_unique_kode_id_request_id_kueri_id_insiden_dan_id_masalah(): void
    {
        $data = $this->siapkanDataMrp();

        $this->expectException(QueryException::class);
        MrpPermintaanLayanan::factory()->create([
            'mrp_konteks_id' => $data->konteks->id,
            'id_request' => 'SR-2026-001',
        ]);
    }

    public function test_on_delete_set_null_antara_masalah_insiden_dan_kueri(): void
    {
        $data = $this->siapkanDataMrp();

        // Force delete Masalah -> mrp_masalah_id pada Insiden menjadi null, Insiden tidak ikut terhapus
        $data->masalah->forceDelete();
        $this->assertNotNull($data->insiden->fresh());
        $this->assertNull($data->insiden->fresh()->mrp_masalah_id);

        // Force delete Insiden -> mrp_insiden_id pada Kueri menjadi null, Kueri tidak ikut terhapus
        $data->insiden->forceDelete();
        $this->assertNotNull($data->kueri->fresh());
        $this->assertNull($data->kueri->fresh()->mrp_insiden_id);
    }

    public function test_force_delete_konteks_menghapus_seluruh_tabel_anak_cascade(): void
    {
        $data = $this->siapkanDataMrp();

        $data->konteks->forceDelete();

        foreach ([
            'mrp_konteks',
            'mrp_permintaan_layanan',
            'mrp_kueri',
            'mrp_insiden',
            'mrp_masalah',
        ] as $tabel) {
            $this->assertSame(0, DB::table($tabel)->count(), "{$tabel} harus kosong setelah forceDelete konteks");
        }
    }

    public function test_soft_delete_mengisi_deleted_by_dan_restore_mengembalikan_data_utuh(): void
    {
        $data = $this->siapkanDataMrp();

        $this->actingAs($data->operator);
        $data->permintaan->delete();
        $data->kueri->delete();
        $data->insiden->delete();
        $data->masalah->delete();
        $data->konteks->delete();

        $this->assertSoftDeleted('mrp_permintaan_layanan', ['id' => $data->permintaan->id, 'deleted_by' => $data->operator->id]);
        $this->assertSoftDeleted('mrp_kueri', ['id' => $data->kueri->id, 'deleted_by' => $data->operator->id]);
        $this->assertSoftDeleted('mrp_insiden', ['id' => $data->insiden->id, 'deleted_by' => $data->operator->id]);
        $this->assertSoftDeleted('mrp_masalah', ['id' => $data->masalah->id, 'deleted_by' => $data->operator->id]);
        $this->assertSoftDeleted('mrp_konteks', ['id' => $data->konteks->id, 'deleted_by' => $data->operator->id]);

        $data->konteks->restore();
        $data->masalah->restore();
        $data->insiden->restore();
        $data->kueri->restore();
        $data->permintaan->restore();

        $this->assertSame($data->insiden->id, $data->kueri->fresh()->mrp_insiden_id);
        $this->assertSame($data->masalah->id, $data->insiden->fresh()->mrp_masalah_id);
    }
}
