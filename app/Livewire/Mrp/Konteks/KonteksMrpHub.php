<?php

namespace App\Livewire\Mrp\Konteks;

use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrpKueri;
use App\Models\MrpMasalah;
use App\Models\MrpPermintaanLayanan;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class KonteksMrpHub extends Component
{
    public MrpKonteks $konteks;

    public function mount(MrpKonteks $konteks): void
    {
        $this->konteks = $konteks->loadMissing('layanan.creator');
    }

    public function render()
    {
        $user = auth()->user();
        $k = $this->konteks;

        $availableKonteks = MrpKonteks::where('layanan_id', $k->layanan_id)
            ->orderByDesc('tahun_penilaian')
            ->get();

        // Statistik Form 2: Permintaan Layanan
        $totalPermintaan = $k->permintaanLayanan()->count();
        $permintaanSelesai = $k->permintaanLayanan()
            ->whereIn('status', [MrpPermintaanLayanan::STATUS_SELESAI, MrpPermintaanLayanan::STATUS_DITUTUP])
            ->count();
        $slaResponTercapai = $k->permintaanLayanan()
            ->where('pencapaian_respon', MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI)
            ->count();
        $slaPenyelesaianTercapai = $k->permintaanLayanan()
            ->where('pencapaian_penyelesaian', MrpPermintaanLayanan::PENCAPAIAN_TERCAPAI)
            ->count();

        // Statistik Form 3a: Kueri
        $totalKueri = $k->kueri()->count();
        $kueriSelesai = $k->kueri()
            ->whereIn('status', [MrpKueri::STATUS_SELESAI, MrpKueri::STATUS_DITUTUP])
            ->count();
        $kueriInsidenCount = $k->kueri()->where('apakah_insiden', true)->count();
        $kueriPerJenis = [
            MrpKueri::JENIS_PERTANYAAN => $k->kueri()->where('jenis', MrpKueri::JENIS_PERTANYAAN)->count(),
            MrpKueri::JENIS_KELUHAN    => $k->kueri()->where('jenis', MrpKueri::JENIS_KELUHAN)->count(),
            MrpKueri::JENIS_PELAPORAN  => $k->kueri()->where('jenis', MrpKueri::JENIS_PELAPORAN)->count(),
            MrpKueri::JENIS_MASUKAN    => $k->kueri()->where('jenis', MrpKueri::JENIS_MASUKAN)->count(),
        ];

        // Statistik Form 3b: Insiden
        $totalInsiden = $k->insiden()->count();
        $insidenSelesai = $k->insiden()->where('status', MrpInsiden::STATUS_SELESAI)->count();
        $insidenBerulang = $k->insiden()->where('apakah_berulang', true)->count();

        // Statistik Form 3c: Masalah
        $totalMasalah = $k->masalah()->count();
        $masalahSelesai = $k->masalah()->where('status', MrpMasalah::STATUS_SELESAI_DITUTUP)->count();
        $masalahPerluPerubahan = $k->masalah()->where('apakah_memerlukan_perubahan', true)->count();

        $cards = [
            [
                'kode'        => 'Formulir 2',
                'judul'       => 'Permintaan Layanan & Evaluasi SLA',
                'deskripsi'   => 'Pencatatan pengajuan layanan oleh pengguna (NIK/NIP), tanggapan PIC, serta evaluasi ketercapaian SLA Waktu Respon dan Waktu Penyelesaian.',
                'total'       => $totalPermintaan,
                'satuan'      => 'Permintaan',
                'sub_info'    => "{$permintaanSelesai} selesai · {$slaResponTercapai} SLA respon tercapai",
                'url'         => route('mrp.permintaan.index', $k),
                'create_url'  => route('mrp.permintaan.create', $k),
                'border'      => 'border-blue-500/30',
                'badge_color' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400 border-blue-500/30',
            ],
            [
                'kode'        => 'Formulir 3a',
                'judul'       => 'Kueri (Pertanyaan, Keluhan, Pelaporan, & Masukan)',
                'deskripsi'   => 'Pencatatan pertanyaan, keluhan, pelaporan gangguan, dan masukan pengguna beserta tanggapan penyelesaian dan identifikasi insiden.',
                'total'       => $totalKueri,
                'satuan'      => 'Kueri',
                'sub_info'    => "{$kueriSelesai} selesai · {$kueriInsidenCount} tereskalasi jadi insiden",
                'url'         => route('mrp.kueri.index', $k),
                'create_url'  => route('mrp.kueri.create', $k),
                'border'      => 'border-emerald-500/30',
                'badge_color' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border-emerald-500/30',
            ],
            [
                'kode'        => 'Formulir 3b',
                'judul'       => 'Manajemen Insiden',
                'deskripsi'   => 'Penanganan gangguan layanan yang berdampak pada pengguna, penggabungan beberapa kueri asal, diagnosa awal, tindakan mitigasi, dan eskalasi.',
                'total'       => $totalInsiden,
                'satuan'      => 'Insiden',
                'sub_info'    => "{$insidenSelesai} selesai · {$insidenBerulang} insiden berulang",
                'url'         => route('mrp.insiden.index', $k),
                'create_url'  => route('mrp.insiden.create', $k),
                'border'      => 'border-amber-500/30',
                'badge_color' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400 border-amber-500/30',
            ],
            [
                'kode'        => 'Formulir 3c',
                'judul'       => 'Manajemen Masalah (Root Cause Analysis)',
                'deskripsi'   => 'Analisis akar penyebab dari insiden berulang/kritis, perumusan solusi sementara & solusi permanen, serta identifikasi kebutuhan perubahan.',
                'total'       => $totalMasalah,
                'satuan'      => 'Masalah',
                'sub_info'    => "{$masalahSelesai} selesai/ditutup · {$masalahPerluPerubahan} memerlukan perubahan",
                'url'         => route('mrp.masalah.index', $k),
                'create_url'  => route('mrp.masalah.create', $k),
                'border'      => 'border-purple-500/30',
                'badge_color' => 'bg-purple-500/15 text-purple-600 dark:text-purple-400 border-purple-500/30',
            ],
        ];

        return view('livewire.mrp.konteks.hub', [
            'isEditable'              => $k->isEditableBy($user),
            'availableKonteks'        => $availableKonteks,
            'cards'                   => $cards,
            'totalPermintaan'         => $totalPermintaan,
            'permintaanSelesai'       => $permintaanSelesai,
            'slaResponTercapai'       => $slaResponTercapai,
            'slaPenyelesaianTercapai' => $slaPenyelesaianTercapai,
            'totalKueri'              => $totalKueri,
            'kueriSelesai'            => $kueriSelesai,
            'kueriInsidenCount'       => $kueriInsidenCount,
            'kueriPerJenis'           => $kueriPerJenis,
            'totalInsiden'            => $totalInsiden,
            'insidenSelesai'          => $insidenSelesai,
            'insidenBerulang'         => $insidenBerulang,
            'totalMasalah'            => $totalMasalah,
            'masalahSelesai'          => $masalahSelesai,
            'masalahPerluPerubahan'   => $masalahPerluPerubahan,
            'breadcrumb'              => [
                'Manajemen Relasi Pengguna' => $user->isAdmin()
                    ? route('admin.review.mrp.konteks', $k->layanan_id)
                    : route('konteks-mrp.index'),
                'Konteks ' . $k->tahun_penilaian => null,
            ],
        ])->layout('components.layouts.app', [
            'mrpKonteks'       => $k,
            'availableKonteks' => $availableKonteks,
        ]);
    }
}
