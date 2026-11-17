<?php

namespace App\Services;

use App\Models\Layanan;
use App\Models\MkbAnalisisDampak;
use App\Models\MkbKonteks;
use App\Models\MkbKritikalitas;
use App\Models\MkbStrategiPemulihan;
use App\Models\MkbUjiCoba;
use App\Models\MpnKonteks;
use App\Models\MpnPengetahuan;
use App\Models\MpnPengumpulan;
use App\Models\MprAnalisisPrioritas;
use App\Models\MprAnalisisRisiko;
use App\Models\MprKonteks;
use App\Models\MprLogbook;
use App\Models\MprPerubahan;
use App\Models\MrKonteks;
use App\Models\MrLampiran;
use App\Models\MrPemantauanRisiko;
use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrpKueri;
use App\Models\MrpMasalah;
use App\Models\MrpPermintaanLayanan;
use App\Models\MrRisiko;

class LayananRingkasanData
{
    /**
     * Hitung ringkasan jumlah data pada kelima modul untuk satu Layanan.
     *
     * @param  Layanan  $layanan
     * @param  bool     $denganTerhapus  Sertakan baris yang sudah soft-deleted (untuk tampilan Hapus Permanen Admin)
     * @return array{
     *     modul: array<string, array{
     *         kode: string,
     *         nama: string,
     *         aktif: bool,
     *         terisi: bool,
     *         total: int,
     *         rincian: array<string, int>,
     *         label_rincian: array<string, string>
     *     }>,
     *     mr: array<string, int>,
     *     mpn: array<string, int>,
     *     mpr: array<string, int>,
     *     mk: array<string, int>,
     *     mrl: array<string, int>,
     *     total_item: int,
     *     jumlah_modul_terisi: int,
     *     total_modul: int,
     *     kosong: bool
     * }
     */
    public function untuk(Layanan $layanan, bool $denganTerhapus = false): array
    {
        $mr = $this->hitungMr($layanan->id, $denganTerhapus);
        $mpn = $this->hitungMpn($layanan->id, $denganTerhapus);
        $mpr = $this->hitungMpr($layanan->id, $denganTerhapus);
        $mk = $this->hitungMkb($layanan->id, $denganTerhapus);
        $mrl = $this->hitungMrp($layanan->id, $denganTerhapus);

        $totalMr = array_sum($mr);
        $totalMpn = array_sum($mpn);
        $totalMpr = array_sum($mpr);
        $totalMk = array_sum($mk);
        $totalMrl = array_sum($mrl);

        $modul = [
            'mr' => [
                'kode' => 'MR',
                'nama' => 'Manajemen Risiko',
                'aktif' => true,
                'terisi' => $totalMr > 0,
                'total' => $totalMr,
                'rincian' => $mr,
                'label_rincian' => [
                    'konteks' => 'Konteks Risiko',
                    'risiko' => 'Identifikasi Risiko',
                    'pemantauan' => 'Pemantauan Berkala',
                    'lampiran' => 'Berkas Lampiran',
                ],
            ],
            'mpn' => [
                'kode' => 'MPN',
                'nama' => 'Manajemen Pengetahuan',
                'aktif' => true,
                'terisi' => $totalMpn > 0,
                'total' => $totalMpn,
                'rincian' => $mpn,
                'label_rincian' => [
                    'konteks' => 'Konteks Pengetahuan',
                    'pengetahuan' => 'Daftar Pengetahuan',
                    'pengumpulan' => 'Pengumpulan Pengetahuan',
                ],
            ],
            'mpr' => [
                'kode' => 'MPR',
                'nama' => 'Manajemen Perubahan',
                'aktif' => true,
                'terisi' => $totalMpr > 0,
                'total' => $totalMpr,
                'rincian' => $mpr,
                'label_rincian' => [
                    'konteks' => 'Konteks Perubahan',
                    'analisis_prioritas' => 'Analisis Prioritas',
                    'perubahan' => 'Dokumen Perubahan',
                    'analisis_risiko' => 'Analisis Risiko (2A)',
                    'lampiran_logbook' => 'Lampiran Logbook',
                ],
            ],
            'mk' => [
                'kode' => 'MKB',
                'nama' => 'Manajemen Keberlangsungan',
                'aktif' => true,
                'terisi' => $totalMk > 0,
                'total' => $totalMk,
                'rincian' => $mk,
                'label_rincian' => [
                    'konteks' => 'Konteks Keberlangsungan',
                    'kritikalitas' => 'Penilaian Kritikalitas (BIA 1.0)',
                    'analisis_dampak' => 'Analisis Dampak Bisnis (BIA 1.1)',
                    'strategi' => 'Strategi Pemulihan (BCS)',
                    'uji_coba' => 'Skenario Uji Coba',
                ],
            ],
            'mrl' => [
                'kode' => 'MRP',
                'nama' => 'Manajemen Relasi Pengguna',
                'aktif' => true,
                'terisi' => $totalMrl > 0,
                'total' => $totalMrl,
                'rincian' => $mrl,
                'label_rincian' => [
                    'konteks' => 'Konteks Relasi Pengguna',
                    'permintaan_layanan' => 'Permintaan Layanan (Form 2)',
                    'kueri' => 'Kueri & Keluhan (Form 3a)',
                    'insiden' => 'Manajemen Insiden (Form 3b)',
                    'masalah' => 'Manajemen Masalah (Form 3c)',
                ],
            ],
        ];

        $totalItem = $totalMr + $totalMpn + $totalMpr + $totalMk + $totalMrl;
        $jumlahModulTerisi = collect($modul)->where('terisi', true)->count();

        return [
            'modul' => $modul,
            'mr' => $mr,
            'mpn' => $mpn,
            'mpr' => $mpr,
            'mk' => $mk,
            'mrl' => $mrl,
            'total_item' => $totalItem,
            'jumlah_modul_terisi' => $jumlahModulTerisi,
            'total_modul' => count($modul),
            'kosong' => $totalItem === 0,
        ];
    }

    /**
     * @return array{konteks: int, risiko: int, pemantauan: int, lampiran: int}
     */
    private function hitungMr(int $layananId, bool $denganTerhapus): array
    {
        $konteksQuery = $denganTerhapus ? MrKonteks::withTrashed() : MrKonteks::query();
        $konteksIds = $konteksQuery->where('layanan_id', $layananId)->pluck('id');

        if ($konteksIds->isEmpty()) {
            return [
                'konteks' => 0,
                'risiko' => 0,
                'pemantauan' => 0,
                'lampiran' => 0,
            ];
        }

        $risikoQuery = $denganTerhapus ? MrRisiko::withTrashed() : MrRisiko::query();
        $risikoIds = $risikoQuery->whereIn('mr_konteks_id', $konteksIds)->pluck('id');

        $pemantauanIds = collect();
        if ($risikoIds->isNotEmpty()) {
            $pemantauanQuery = $denganTerhapus ? MrPemantauanRisiko::withTrashed() : MrPemantauanRisiko::query();
            $pemantauanIds = $pemantauanQuery->whereIn('mr_risiko_id', $risikoIds)->pluck('id');
        }

        $jumlahLampiran = 0;
        if ($risikoIds->isNotEmpty() || $pemantauanIds->isNotEmpty()) {
            $lampiranQuery = $denganTerhapus ? MrLampiran::withTrashed() : MrLampiran::query();
            $jumlahLampiran = $lampiranQuery->where(function ($q) use ($risikoIds, $pemantauanIds) {
                if ($risikoIds->isNotEmpty()) {
                    $q->where(function ($sub) use ($risikoIds) {
                        $sub->where('lampirable_type', MrRisiko::class)
                            ->whereIn('lampirable_id', $risikoIds);
                    });
                }
                if ($pemantauanIds->isNotEmpty()) {
                    $q->orWhere(function ($sub) use ($pemantauanIds) {
                        $sub->where('lampirable_type', MrPemantauanRisiko::class)
                            ->whereIn('lampirable_id', $pemantauanIds);
                    });
                }
            })->count();
        }

        return [
            'konteks' => $konteksIds->count(),
            'risiko' => $risikoIds->count(),
            'pemantauan' => $pemantauanIds->count(),
            'lampiran' => $jumlahLampiran,
        ];
    }

    /**
     * @return array{konteks: int, pengetahuan: int, pengumpulan: int}
     */
    private function hitungMpn(int $layananId, bool $denganTerhapus): array
    {
        $konteksQuery = $denganTerhapus ? MpnKonteks::withTrashed() : MpnKonteks::query();
        $konteksIds = $konteksQuery->where('layanan_id', $layananId)->pluck('id');

        if ($konteksIds->isEmpty()) {
            return [
                'konteks' => 0,
                'pengetahuan' => 0,
                'pengumpulan' => 0,
            ];
        }

        $pengetahuanQuery = $denganTerhapus ? MpnPengetahuan::withTrashed() : MpnPengetahuan::query();
        $pengetahuanIds = $pengetahuanQuery->whereIn('mpn_konteks_id', $konteksIds)->pluck('id');

        $jumlahPengumpulan = 0;
        if ($pengetahuanIds->isNotEmpty()) {
            $pengumpulanQuery = $denganTerhapus ? MpnPengumpulan::withTrashed() : MpnPengumpulan::query();
            $jumlahPengumpulan = $pengumpulanQuery->whereIn('mpn_pengetahuan_id', $pengetahuanIds)->count();
        }

        return [
            'konteks' => $konteksIds->count(),
            'pengetahuan' => $pengetahuanIds->count(),
            'pengumpulan' => $jumlahPengumpulan,
        ];
    }

    /**
     * @return array{konteks: int, analisis_prioritas: int, perubahan: int, analisis_risiko: int, lampiran_logbook: int}
     */
    private function hitungMpr(int $layananId, bool $denganTerhapus): array
    {
        $konteksQuery = $denganTerhapus ? MprKonteks::withTrashed() : MprKonteks::query();
        $konteksIds = $konteksQuery->where('layanan_id', $layananId)->pluck('id');

        if ($konteksIds->isEmpty()) {
            return [
                'konteks' => 0,
                'analisis_prioritas' => 0,
                'perubahan' => 0,
                'analisis_risiko' => 0,
                'lampiran_logbook' => 0,
            ];
        }

        $jumlahPrioritas = MprAnalisisPrioritas::whereIn('mpr_konteks_id', $konteksIds)->count();

        $perubahanQuery = $denganTerhapus ? MprPerubahan::withTrashed() : MprPerubahan::query();
        $perubahanIds = $perubahanQuery->whereIn('mpr_konteks_id', $konteksIds)->pluck('id');

        $jumlahAnalisisRisiko = 0;
        $jumlahLampiranLogbook = 0;

        if ($perubahanIds->isNotEmpty()) {
            $analisisRisikoQuery = $denganTerhapus ? MprAnalisisRisiko::withTrashed() : MprAnalisisRisiko::query();
            $jumlahAnalisisRisiko = $analisisRisikoQuery->whereIn('mpr_perubahan_id', $perubahanIds)->count();

            $logbookIds = MprLogbook::whereIn('mpr_perubahan_id', $perubahanIds)->pluck('id');
            if ($logbookIds->isNotEmpty()) {
                $lampiranQuery = $denganTerhapus ? MrLampiran::withTrashed() : MrLampiran::query();
                $jumlahLampiranLogbook = $lampiranQuery
                    ->where('lampirable_type', MprLogbook::class)
                    ->whereIn('lampirable_id', $logbookIds)
                    ->count();
            }
        }

        return [
            'konteks' => $konteksIds->count(),
            'analisis_prioritas' => $jumlahPrioritas,
            'perubahan' => $perubahanIds->count(),
            'analisis_risiko' => $jumlahAnalisisRisiko,
            'lampiran_logbook' => $jumlahLampiranLogbook,
        ];
    }

    /**
     * @return array{konteks: int, kritikalitas: int, analisis_dampak: int, strategi: int, uji_coba: int}
     */
    private function hitungMkb(int $layananId, bool $denganTerhapus): array
    {
        $konteksQuery = $denganTerhapus ? MkbKonteks::withTrashed() : MkbKonteks::query();
        $konteksIds = $konteksQuery->where('layanan_id', $layananId)->pluck('id');

        if ($konteksIds->isEmpty()) {
            return [
                'konteks' => 0,
                'kritikalitas' => 0,
                'analisis_dampak' => 0,
                'strategi' => 0,
                'uji_coba' => 0,
            ];
        }

        $jumlahKritikalitas = MkbKritikalitas::whereIn('mkb_konteks_id', $konteksIds)->count();

        $dampakQuery = $denganTerhapus ? MkbAnalisisDampak::withTrashed() : MkbAnalisisDampak::query();
        $dampakIds = $dampakQuery->whereIn('mkb_konteks_id', $konteksIds)->pluck('id');

        $jumlahStrategi = 0;
        if ($dampakIds->isNotEmpty()) {
            $jumlahStrategi = MkbStrategiPemulihan::whereIn('mkb_analisis_dampak_id', $dampakIds)->count();
        }

        $ujiCobaQuery = $denganTerhapus ? MkbUjiCoba::withTrashed() : MkbUjiCoba::query();
        $jumlahUjiCoba = $ujiCobaQuery->whereIn('mkb_konteks_id', $konteksIds)->count();

        return [
            'konteks' => $konteksIds->count(),
            'kritikalitas' => $jumlahKritikalitas,
            'analisis_dampak' => $dampakIds->count(),
            'strategi' => $jumlahStrategi,
            'uji_coba' => $jumlahUjiCoba,
        ];
    }

    /**
     * @return array{konteks: int, permintaan_layanan: int, kueri: int, insiden: int, masalah: int}
     */
    private function hitungMrp(int $layananId, bool $denganTerhapus): array
    {
        $konteksQuery = $denganTerhapus ? MrpKonteks::withTrashed() : MrpKonteks::query();
        $konteksIds = $konteksQuery->where('layanan_id', $layananId)->pluck('id');

        if ($konteksIds->isEmpty()) {
            return [
                'konteks' => 0,
                'permintaan_layanan' => 0,
                'kueri' => 0,
                'insiden' => 0,
                'masalah' => 0,
            ];
        }

        $permintaanQuery = $denganTerhapus ? MrpPermintaanLayanan::withTrashed() : MrpPermintaanLayanan::query();
        $kueriQuery = $denganTerhapus ? MrpKueri::withTrashed() : MrpKueri::query();
        $insidenQuery = $denganTerhapus ? MrpInsiden::withTrashed() : MrpInsiden::query();
        $masalahQuery = $denganTerhapus ? MrpMasalah::withTrashed() : MrpMasalah::query();

        return [
            'konteks' => $konteksIds->count(),
            'permintaan_layanan' => $permintaanQuery->whereIn('mrp_konteks_id', $konteksIds)->count(),
            'kueri' => $kueriQuery->whereIn('mrp_konteks_id', $konteksIds)->count(),
            'insiden' => $insidenQuery->whereIn('mrp_konteks_id', $konteksIds)->count(),
            'masalah' => $masalahQuery->whereIn('mrp_konteks_id', $konteksIds)->count(),
        ];
    }
}
