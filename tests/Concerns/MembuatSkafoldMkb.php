<?php

namespace Tests\Concerns;

use App\Models\Layanan;
use App\Models\MkbAnalisisDampak;
use App\Models\MkbKonteks;
use App\Models\MkbStrategiPemulihan;
use App\Models\MkbUjiCoba;
use App\Models\Role;
use App\Models\User;

trait MembuatSkafoldMkb
{
    protected function siapkanDataMkb(): object
    {
        $roleAdmin = Role::firstOrCreate(['name' => 'admin'], ['label' => 'Admin']);
        $roleOperator = Role::firstOrCreate(['name' => 'operator'], ['label' => 'Operator']);

        $admin = User::factory()->create(['role_id' => $roleAdmin->id]);
        $operator = User::factory()->create([
            'role_id' => $roleOperator->id,
            'nama_dinas' => 'Dinas Komunikasi dan Informatika',
            'alias' => 'DISKOMINFO',
        ]);

        $layanan = Layanan::factory()->create([
            'created_by' => $operator->id,
            'nama_layanan' => 'Sistem Layanan Perizinan Digital',
            'unit_pelaksana' => 'Dinas Komunikasi dan Informatika',
            'deskripsi_layanan' => 'Layanan pengajuan izin elektronik.',
            'interoperabilitas' => true,
            'tujuan_integrasi' => 'Integrasi NIK Dukcapil dan TTE BSrE.',
        ]);

        $konteks = MkbKonteks::factory()->ownedBy($operator, $layanan)->create([
            'tahun_penilaian' => 2026,
            'nama_instansi' => 'Dinas Komunikasi dan Informatika',
            'id_layanan_prioritas' => 'LDP-DISKOMINFO-001',
            'nama_layanan_prioritas' => 'Sistem Layanan Perizinan Digital',
        ]);

        $dampak = MkbAnalisisDampak::factory()->drp()->create([
            'mkb_konteks_id' => $konteks->id,
            'urutan' => 1,
            'prioritas_pemulihan' => 1,
        ]);

        $strategi = MkbStrategiPemulihan::factory()->create([
            'mkb_analisis_dampak_id' => $dampak->id,
            'urutan' => 1,
            'kategori_pemulihan' => 'DRP',
        ]);

        $ujiCoba = MkbUjiCoba::factory()->forStrategi($strategi)->create([
            'mkb_konteks_id' => $konteks->id,
            'kode_referensi' => 'UCB-DRP-01',
        ]);

        return (object) [
            'admin' => $admin,
            'operator' => $operator,
            'layanan' => $layanan,
            'konteks' => $konteks,
            'dampak' => $dampak,
            'strategi' => $strategi,
            'ujiCoba' => $ujiCoba,
        ];
    }

    /**
     * Operator perangkat daerah lain beserta layanan dan konteksnya (untuk uji isolasi 403 / 404).
     */
    protected function buatOperatorLainMkb(): object
    {
        $roleOperator = Role::firstOrCreate(['name' => 'operator'], ['label' => 'Operator']);
        $operator = User::factory()->create([
            'role_id' => $roleOperator->id,
            'nama_dinas' => 'Dinas Lain',
            'alias' => 'DINASLAIN',
        ]);
        $layanan = Layanan::factory()->create(['created_by' => $operator->id]);
        $konteks = MkbKonteks::factory()->ownedBy($operator, $layanan)->create([
            'tahun_penilaian' => 2026,
            'nama_instansi' => 'Dinas Lain',
        ]);

        return (object) compact('operator', 'layanan', 'konteks');
    }
}
