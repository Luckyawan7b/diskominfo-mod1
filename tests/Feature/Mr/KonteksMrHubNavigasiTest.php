<?php

namespace Tests\Feature\Mr;

use App\Livewire\Konteks\KonteksIndex;
use App\Livewire\Konteks\KonteksMrHub;
use App\Models\Layanan;
use App\Models\MrIndikatorKinerja;
use App\Models\MrKonteks;
use App\Models\MrPemantauanRisiko;
use App\Models\MrRisiko;
use App\Models\MrSasaranUpr;
use App\Models\MrStrukturPelaksana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KonteksMrHubNavigasiTest extends TestCase
{
    use RefreshDatabase;

    private function buatDataMr(): array
    {
        $operator = User::factory()->operator()->create(['nama_dinas' => 'Dinas Komunikasi dan Informatika']);
        $admin    = User::factory()->admin()->create();
        $layanan  = Layanan::factory()->ownedBy($operator)->create([
            'nama_layanan'   => 'Layanan Portal Pemerintahan',
            'status_layanan' => 'berjalan',
        ]);
        $konteks  = MrKonteks::create([
            'layanan_id'        => $layanan->id,
            'nama_instansi'     => 'Dinas Komunikasi dan Informatika',
            'nama_upr'          => 'UPR Portal Pemerintahan',
            'tugas_upr'         => 'Melaksanakan layanan portal informasi publik',
            'fungsi_upr'        => 'Pengelolaan infrastruktur dan aplikasi portal',
            'tahun_penilaian'   => 2026,
            'tahun_pelaksanaan' => 2026,
            'selera_risiko'     => 9,
            'created_by'        => $operator->id,
        ]);

        return compact('operator', 'admin', 'layanan', 'konteks');
    }

    public function test_route_utama_konteks_mr_menampilkan_halaman_hub_dan_bukan_menghilangkan_navigasi_modul_lain(): void
    {
        ['operator' => $operator, 'konteks' => $konteks] = $this->buatDataMr();

        $response = $this->actingAs($operator)
            ->get(route('konteks.form', $konteks));

        $response->assertOk()
            ->assertSee('Peta Proses Manajemen Risiko Pemerintah Digital')
            ->assertSee('TAHAP 1: PENETAPAN KONTEKS (FORMULIR 0.0)')
            ->assertSee('TAHAP 2: PENILAIAN & PENANGANAN RISIKO (FORMULIR 1.0 & 2.0)')
            ->assertSee('TAHAP 3: VISUALISASI & PEMANTAUAN (FORMULIR 3.0 & 3.1)')
            // Sidebar tetap menampilkan 5 menu Daftar Konteks modul utama
            ->assertSee('Daftar Konteks MR')
            ->assertSee('Daftar Konteks MPN')
            ->assertSee('Daftar Konteks MPR')
            ->assertSee('Daftar Konteks MKB')
            ->assertSee('Daftar Konteks MRP')
            // Sidebar menampilkan menu rata Modul Risiko
            ->assertSee('Peta Alur MR (Hub)')
            ->assertSee('1. Penetapan Konteks (F0.0)')
            ->assertSee('2. Daftar Risiko (F1.0)')
            ->assertSee('3. Layanan Digital (F2.0)')
            ->assertSee('4. Peta Risiko (F3.0)')
            ->assertSee('5. Pemantauan (F3.1)');
    }

    public function test_halaman_penetapan_konteks_sasaran_dan_struktur_menampilkan_horizontal_step_tabs(): void
    {
        ['operator' => $operator, 'konteks' => $konteks] = $this->buatDataMr();

        foreach ([
            route('mr.penetapan-konteks.form', $konteks),
            route('sasaran.form', $konteks),
            route('struktur.form', $konteks),
        ] as $url) {
            $this->actingAs($operator)
                ->get($url)
                ->assertOk()
                ->assertSee('Ringkasan Konteks MR (2026 / 2026)')
                ->assertSee('Identitas & Selera Risiko')
                ->assertSee('Sasaran UPR')
                ->assertSee('Struktur Pelaksana')
                ->assertSee('Daftar Konteks MPN')
                ->assertSee('Daftar Konteks MKB');
        }
    }

    public function test_hub_menghitung_progres_7_langkah_dan_distribusi_risiko(): void
    {
        ['operator' => $operator, 'konteks' => $konteks] = $this->buatDataMr();

        $sasaran = MrSasaranUpr::create([
            'mr_konteks_id' => $konteks->id,
            'sasaran_upr'   => 'Meningkatnya ketersediaan layanan portal',
            'urutan'        => 1,
        ]);

        MrIndikatorKinerja::create([
            'mr_sasaran_upr_id' => $sasaran->id,
            'indikator_kinerja' => 'Uptime layanan portal',
            'target_kinerja'    => '99.5%',
            'urutan'            => 1,
        ]);

        MrStrukturPelaksana::create([
            'mr_konteks_id'      => $konteks->id,
            'pemilik_risiko'     => 'Kepala Dinas Kominfo',
            'koordinator_risiko' => 'Sekretaris Dinas Kominfo',
            'pengelola_risiko'   => 'Kabid Aptika',
        ]);

        $risikoTinggi = MrRisiko::create([
            'mr_konteks_id'     => $konteks->id,
            'mr_sasaran_upr_id' => $sasaran->id,
            'kode_risiko'       => 'R-01',
            'peristiwa_risiko'  => 'Gangguan server utama portal',
            'level_kemungkinan' => 4,
            'level_dampak'      => 4,
            'besaran_risiko'    => 16,
            'prioritas_risiko'  => 1,
            'created_by'        => $operator->id,
        ]);

        MrPemantauanRisiko::create([
            'mr_risiko_id'      => $risikoTinggi->id,
            'periode'           => 'semester_1',
            'tahun'             => 2026,
            'hasil_pelaksanaan' => 'Implementasi load balancer selesai',
            'created_by'        => $operator->id,
        ]);

        Livewire::actingAs($operator)
            ->test(KonteksMrHub::class, ['konteks' => $konteks])
            ->assertViewHas('completedCount', 7)
            ->assertViewHas('totalSteps', 7)
            ->assertViewHas('totalRisiko', 1)
            ->assertViewHas('risikoWajibMitigasi', 1)
            ->assertViewHas('totalPemantauan', 1);
    }

    public function test_delete_konteks_mr_oleh_operator_memindahkan_ke_tempat_sampah(): void
    {
        ['operator' => $operator, 'layanan' => $layanan, 'konteks' => $konteks] = $this->buatDataMr();
        session(['active_layanan_id' => $layanan->id]);

        Livewire::actingAs($operator)
            ->test(KonteksIndex::class)
            ->call('deleteKonteks', $konteks->id)
            ->assertDispatched('notify');

        $this->assertSoftDeleted('mr_konteks', [
            'id'         => $konteks->id,
            'deleted_by' => $operator->id,
        ]);
    }
}
