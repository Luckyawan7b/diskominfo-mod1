<?php

namespace Tests\Concerns;

use App\Models\Layanan;
use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrpKueri;
use App\Models\MrpMasalah;
use App\Models\MrpPermintaanLayanan;
use App\Models\Role;
use App\Models\User;

trait MembuatSkafoldMrp
{
    protected function siapkanDataMrp(): object
    {
        $roleAdmin = Role::firstOrCreate(['name' => 'admin'], ['label' => 'Admin']);
        $roleOperator = Role::firstOrCreate(['name' => 'operator'], ['label' => 'Operator']);

        $admin = User::factory()->create([
            'role_id' => $roleAdmin->id,
            'nama_penanggung_jawab' => 'Admin Utama Diskominfo',
            'nama_dinas' => 'Dinas Komunikasi dan Informatika',
        ]);

        $operator = User::factory()->create([
            'role_id' => $roleOperator->id,
            'nama_penanggung_jawab' => 'Andi Pratama',
            'nama_dinas' => 'Dinas Kependudukan dan Pencatatan Sipil',
            'alias' => 'DISDUKCAPIL',
        ]);

        $layanan = Layanan::factory()->create([
            'created_by' => $operator->id,
            'nama_layanan' => 'Layanan Kependudukan Online',
            'unit_pelaksana' => 'Dinas Kependudukan dan Pencatatan Sipil',
            'deskripsi_layanan' => 'Layanan pengajuan dokumen kependudukan daring.',
        ]);

        $konteks = MrpKonteks::factory()->ownedBy($operator, $layanan)->create([
            'tahun_penilaian' => 2026,
        ]);

        $permintaan = MrpPermintaanLayanan::factory()->selesai()->create([
            'mrp_konteks_id' => $konteks->id,
            'id_request' => 'SR-2026-001',
            'cakupan_layanan' => 'Pengajuan Kartu Keluarga (KK)',
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);

        $masalah = MrpMasalah::factory()->create([
            'mrp_konteks_id' => $konteks->id,
            'id_masalah' => 'PRB-2026-001',
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);

        $insiden = MrpInsiden::factory()->create([
            'mrp_konteks_id' => $konteks->id,
            'mrp_masalah_id' => $masalah->id,
            'id_insiden' => 'INC-2026-001',
            'waktu_terdeteksi' => '2026-05-09 07:52:00',
            'waktu_selesai' => '2026-05-09 11:30:00',
            'realisasi_penyelesaian' => null,
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);

        $kueri = MrpKueri::factory()->sebagaiInsiden()->create([
            'mrp_konteks_id' => $konteks->id,
            'mrp_insiden_id' => $insiden->id,
            'id_kueri' => 'Q-2026-001',
            'judul' => 'Gagal unggah dokumen KK',
            'id_pengguna' => '3517xxxxxxxx0001',
            'email' => 'budi@email.com',
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);

        return (object) [
            'admin'      => $admin,
            'operator'   => $operator,
            'layanan'    => $layanan,
            'konteks'    => $konteks,
            'permintaan' => $permintaan,
            'masalah'    => $masalah,
            'insiden'    => $insiden,
            'kueri'      => $kueri,
        ];
    }

    /**
     * Operator perangkat daerah lain beserta layanan dan konteks MRP-nya (untuk uji isolasi 403 / 404 / Anti-IDOR).
     */
    protected function buatOperatorLainMrp(): object
    {
        $roleOperator = Role::firstOrCreate(['name' => 'operator'], ['label' => 'Operator']);
        $operator = User::factory()->create([
            'role_id' => $roleOperator->id,
            'nama_dinas' => 'Badan Kepegawaian Daerah',
            'alias' => 'BKD',
        ]);
        $layanan = Layanan::factory()->create([
            'created_by' => $operator->id,
            'nama_layanan' => 'Presensi Online ASN',
        ]);
        $konteks = MrpKonteks::factory()->ownedBy($operator, $layanan)->create([
            'tahun_penilaian' => 2026,
        ]);

        $permintaan = MrpPermintaanLayanan::factory()->create([
            'mrp_konteks_id' => $konteks->id,
            'created_by' => $operator->id,
        ]);
        $masalah = MrpMasalah::factory()->create([
            'mrp_konteks_id' => $konteks->id,
            'created_by' => $operator->id,
        ]);
        $insiden = MrpInsiden::factory()->create([
            'mrp_konteks_id' => $konteks->id,
            'mrp_masalah_id' => $masalah->id,
            'created_by' => $operator->id,
        ]);
        $kueri = MrpKueri::factory()->create([
            'mrp_konteks_id' => $konteks->id,
            'mrp_insiden_id' => $insiden->id,
            'apakah_insiden' => true,
            'created_by' => $operator->id,
        ]);

        return (object) compact('operator', 'layanan', 'konteks', 'permintaan', 'masalah', 'insiden', 'kueri');
    }
}
