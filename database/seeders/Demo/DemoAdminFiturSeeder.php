<?php

namespace Database\Seeders\Demo;

use App\Models\Layanan;
use App\Models\MpnKonteks;
use App\Models\MpnPengetahuan;
use App\Models\MrKonteks;
use App\Models\MrRisiko;
use App\Models\RefAspekPemdi;
use App\Models\User;
use App\Notifications\PengingatKelengkapanModul;
use App\Services\LayananProgresService;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoAdminFiturSeeder extends Seeder
{
    public function run(): void
    {
        $tahun = DemoDataSeeder::TAHUN_DEMO;

        $admin = User::where('email', DemoDataSeeder::EMAIL_ADMIN)->firstOrFail();
        $opDiskominfo = User::where('email', DemoDataSeeder::EMAIL_DISKOMINFO)->firstOrFail();
        $opDinkes = User::where('email', DemoDataSeeder::EMAIL_DINKES)->firstOrFail();

        $l2 = Layanan::where('nama_layanan', DemoDataSeeder::LAYANAN_DISKOMINFO_EOFFICE)->firstOrFail();
        $l5 = Layanan::where('nama_layanan', DemoDataSeeder::LAYANAN_DINKES_SIMPUS)->firstOrFail();

        $progresService = app(LayananProgresService::class);

        // 1. Notifikasi Pengingat Admin (Idempoten)
        $targets = [
            [
                'operator' => $opDiskominfo,
                'layanan'  => $l2,
                'catatan'  => 'Mohon melengkapi modul MKB, tahap Pengumpulan MPN, dan penyelesaian tiket MRP tahun 2025 sebelum batas akhir evaluasi.',
            ],
            [
                'operator' => $opDinkes,
                'layanan'  => $l5,
                'catatan'  => 'Mohon melengkapi Struktur & Pemantauan MR, formulir BIA/Uji Coba MKB, serta memulai modul MPR tahun 2025.',
            ],
        ];

        foreach ($targets as $item) {
            /** @var User $operator */
            $operator = $item['operator'];
            /** @var Layanan $layanan */
            $layanan = $item['layanan'];

            if (! $this->sudahAdaNotifikasi($operator, $layanan->id, $tahun)) {
                $progres = $progresService->untukLayanan($layanan, $tahun);
                $operator->notify(new PengingatKelengkapanModul(
                    layanan: $layanan,
                    tahun: $tahun,
                    progres: $progres,
                    pengirim: $admin,
                    catatan: $item['catatan'],
                ));
            }
        }

        // 2. Sampel Tempat Sampah Admin (2 item soft-deleted ringan pada L2, Idempoten)
        $mrKonteksL2 = MrKonteks::where('layanan_id', $l2->id)->where('tahun_penilaian', $tahun)->first();
        if ($mrKonteksL2) {
            $risikoTrash = MrRisiko::withTrashed()
                ->where('mr_konteks_id', $mrKonteksL2->id)
                ->where('kode_risiko', 'RSK-EO-DRAFT-DEL')
                ->first();

            if (! $risikoTrash) {
                $risikoTrash = MrRisiko::create([
                    'mr_konteks_id'     => $mrKonteksL2->id,
                    'kategori_risiko'   => 'Risiko Operasional',
                    'kode_risiko'       => 'RSK-EO-DRAFT-DEL',
                    'peristiwa_risiko'  => 'Draf usang risiko migrasi server mail relay (dihapus untuk sampel Tempat Sampah)',
                    'penyebab'          => 'Duplikasi entri saat penyusunan awal register risiko 2025',
                    'dampak'            => 'Tidak berdampak pada register aktif',
                    'area_dampak'       => 'Penurunan Kinerja',
                    'level_kemungkinan' => 2,
                    'level_dampak'      => 2,
                    'created_by'        => $opDiskominfo->id,
                ]);
                $risikoTrash->deleted_by = $opDiskominfo->id;
                $risikoTrash->saveQuietly();
                $risikoTrash->delete();
            }
        }

        $mpnKonteksL2 = MpnKonteks::where('layanan_id', $l2->id)->where('tahun_penilaian', $tahun)->first();
        if ($mpnKonteksL2) {
            $subFiturTrash = 'Arsip Draf Lama — Persuratan';
            $pengetahuanTrash = MpnPengetahuan::withTrashed()
                ->where('mpn_konteks_id', $mpnKonteksL2->id)
                ->where('nama_sub_fitur', $subFiturTrash)
                ->first();

            if (! $pengetahuanTrash) {
                $aspek = RefAspekPemdi::first();
                $pengetahuanTrash = MpnPengetahuan::create([
                    'mpn_konteks_id'        => $mpnKonteksL2->id,
                    'nama_sub_fitur'        => $subFiturTrash,
                    'layanan_prioritas'     => false,
                    'nama_pengetahuan'      => 'Draf SOP Tata Naskah Lama Sebelum Integrasi TTE (sampel Tempat Sampah)',
                    'sudah_terdokumentasi'  => 'Sudah',
                    'ref_aspek_pemdi_id'    => $aspek?->id,
                    'apakah_terdokumentasi' => true,
                    'created_by'            => $opDiskominfo->id,
                ]);
                $pengetahuanTrash->deleted_by = $opDiskominfo->id;
                $pengetahuanTrash->saveQuietly();
                $pengetahuanTrash->delete();
            }
        }

        $this->command?->info('DemoAdminFiturSeeder: 2 notifikasi pengingat & 2 sampel Tempat Sampah selesai disiapkan.');
    }

    private function sudahAdaNotifikasi(User $operator, int $layananId, int $tahun): bool
    {
        $rows = DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $operator->id)
            ->where('type', PengingatKelengkapanModul::class)
            ->get(['data']);

        foreach ($rows as $row) {
            $decoded = json_decode((string) $row->data, true);
            if (
                is_array($decoded)
                && (int) ($decoded['layanan_id'] ?? 0) === $layananId
                && (int) ($decoded['tahun'] ?? 0) === $tahun
            ) {
                return true;
            }
        }

        return false;
    }
}
