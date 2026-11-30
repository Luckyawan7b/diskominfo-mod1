<?php

namespace App\Services;

use App\Models\Layanan;
use App\Models\MkbKonteks;
use App\Models\MpnKonteks;
use App\Models\MpnPengumpulan;
use App\Models\MprKonteks;
use App\Models\MrKonteks;
use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrpKueri;
use App\Models\MrpMasalah;
use App\Models\MrpPermintaanLayanan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LayananProgresService
{
    public const STATUS_BELUM = 'belum';
    public const STATUS_SEBAGIAN = 'sebagian';
    public const STATUS_LENGKAP = 'lengkap';

    /**
     * Metadata resmi 5 modul manajemen layanan SPBE.
     *
     * @var array<string, array{kode: string, nama: string, singkat: string}>
     */
    public const MODUL_META = [
        'mr' => [
            'kode' => 'MR',
            'nama' => 'Manajemen Risiko',
            'singkat' => 'Risiko',
        ],
        'mpn' => [
            'kode' => 'MPN',
            'nama' => 'Manajemen Pengetahuan',
            'singkat' => 'Pengetahuan',
        ],
        'mpr' => [
            'kode' => 'MPR',
            'nama' => 'Manajemen Perubahan',
            'singkat' => 'Perubahan',
        ],
        'mkb' => [
            'kode' => 'MKB',
            'nama' => 'Manajemen Keberlangsungan',
            'singkat' => 'Keberlangsungan',
        ],
        'mrp' => [
            'kode' => 'MRP',
            'nama' => 'Manajemen Relasi Pengguna',
            'singkat' => 'Relasi',
        ],
    ];

    public static function resolveTahunAktif(?int $requestedTahun = null): int
    {
        if ($requestedTahun !== null && $requestedTahun >= 2020 && $requestedTahun <= 2099) {
            return $requestedTahun;
        }

        $sessionTahun = (int) session('active_tahun_penilaian', 0);
        if ($sessionTahun >= 2020 && $sessionTahun <= 2099) {
            return $sessionTahun;
        }

        return (int) date('Y');
    }

    /**
     * Evaluasi progres 5 modul untuk satu layanan pada tahun penilaian tertentu.
     */
    public function untukLayanan(Layanan $layanan, int $tahun): array
    {
        $hasil = $this->untukBanyakLayanan(collect([$layanan]), $tahun);

        return $hasil[$layanan->id];
    }

    /**
     * Evaluasi progres 5 modul secara batch untuk menghindari N+1 query.
     *
     * @param  Collection<int, Layanan>  $layanans
     * @return array<int, array<string, mixed>>
     */
    public function untukBanyakLayanan(Collection $layanans, int $tahun): array
    {
        if ($layanans->isEmpty()) {
            return [];
        }

        $layananIds = $layanans->pluck('id')->map(fn ($id) => (int) $id)->unique()->values()->all();

        $mrMap = $this->muatDataMr($layananIds, $tahun);
        $mpnMap = $this->muatDataMpn($layananIds, $tahun);
        $mprMap = $this->muatDataMpr($layananIds, $tahun);
        $mkbMap = $this->muatDataMkb($layananIds, $tahun);
        $mrpMap = $this->muatDataMrp($layananIds, $tahun);

        $hasil = [];

        foreach ($layanans as $layanan) {
            $id = (int) $layanan->id;

            $modul = [
                'mr' => $this->evaluasiMr($mrMap['konteks'][$id] ?? null, $mrMap['indikator'], $tahun),
                'mpn' => $this->evaluasiMpn($mpnMap['konteks'][$id] ?? null, $mpnMap, $tahun),
                'mpr' => $this->evaluasiMpr($mprMap[$id] ?? null, $tahun),
                'mkb' => $this->evaluasiMkb($mkbMap[$id] ?? null, $tahun),
                'mrp' => $this->evaluasiMrp($mrpMap[$id] ?? null, $tahun),
            ];

            $modulLengkap = collect($modul)->where('status', self::STATUS_LENGKAP)->count();
            $modulSebagian = collect($modul)->where('status', self::STATUS_SEBAGIAN)->count();
            $modulBelum = collect($modul)->where('status', self::STATUS_BELUM)->count();
            $persenKeseluruhan = (int) round(collect($modul)->sum('persen') / count($modul));

            $hasil[$id] = [
                'tahun' => $tahun,
                'total_modul' => count($modul),
                'modul_lengkap' => $modulLengkap,
                'modul_sebagian' => $modulSebagian,
                'modul_belum' => $modulBelum,
                'modul_dimulai' => $modulLengkap + $modulSebagian,
                'persen_keseluruhan' => $persenKeseluruhan,
                'wajib_notifikasi' => $layanan->status_layanan === 'berjalan',
                'lengkap_semua' => $modulLengkap === count($modul),
                'modul' => $modul,
            ];
        }

        return $hasil;
    }

    /**
     * Daftar seluruh tahun penilaian yang tersedia lintas 5 modul + tahun berjalan.
     *
     * @param  Collection<int, Layanan>|Layanan|null  $scope
     * @return list<int>
     */
    public function daftarTahunTersedia(Collection|Layanan|null $scope = null): array
    {
        $tahunSet = collect([(int) date('Y')]);

        $layananIds = null;
        if ($scope instanceof Layanan) {
            $layananIds = [(int) $scope->id];
        } elseif ($scope instanceof Collection) {
            if ($scope->isEmpty()) {
                return $tahunSet->values()->all();
            }
            $layananIds = $scope->pluck('id')->map(fn ($id) => (int) $id)->unique()->values()->all();
        }

        foreach (['mr_konteks', 'mpn_konteks', 'mpr_konteks', 'mkb_konteks', 'mrp_konteks'] as $table) {
            $query = DB::table($table)->whereNull('deleted_at');
            if ($layananIds !== null) {
                $query->whereIn('layanan_id', $layananIds);
            }
            $tahunSet = $tahunSet->merge($query->distinct()->pluck('tahun_penilaian'));
        }

        return $tahunSet
            ->map(fn ($t) => (int) $t)
            ->filter(fn ($t) => $t >= 2020 && $t <= 2099)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    // ─── Batch Loaders ───────────────────────────────────────────────────────

    /**
     * @param  list<int>  $layananIds
     * @return array{konteks: array<int, MrKonteks>, indikator: array<int, int>}
     */
    private function muatDataMr(array $layananIds, int $tahun): array
    {
        $konteksList = MrKonteks::whereIn('layanan_id', $layananIds)
            ->where('tahun_penilaian', $tahun)
            ->with([
                'strukturPelaksana',
                'sasaranUpr' => fn ($q) => $q->whereNotNull('sasaran_upr')->where('sasaran_upr', '!=', ''),
                'risiko' => fn ($q) => $q->with(['kolomTambahan', 'layananDigital'])->withCount('pemantauan'),
            ])
            ->get()
            ->keyBy('layanan_id');

        $konteksIds = $konteksList->pluck('id')->all();
        $indikatorCounts = $konteksIds === []
            ? []
            : DB::table('mr_indikator_kinerja as ik')
                ->join('mr_sasaran_upr as su', 'su.id', '=', 'ik.mr_sasaran_upr_id')
                ->whereIn('su.mr_konteks_id', $konteksIds)
                ->whereNull('ik.deleted_at')
                ->whereNull('su.deleted_at')
                ->whereNotNull('ik.indikator_kinerja')
                ->where('ik.indikator_kinerja', '!=', '')
                ->selectRaw('su.mr_konteks_id as konteks_id, COUNT(*) as jml')
                ->groupBy('su.mr_konteks_id')
                ->pluck('jml', 'konteks_id')
                ->map(fn ($v) => (int) $v)
                ->all();

        return [
            'konteks' => $konteksList->all(),
            'indikator' => $indikatorCounts,
        ];
    }

    /**
     * @param  list<int>  $layananIds
     * @return array{
     *     konteks: array<int, MpnKonteks>,
     *     pengumpulan: array<int, int>,
     *     evaluasi: array<int, int>,
     *     pemanfaatan: array<int, int>,
     *     alih: array<int, int>
     * }
     */
    private function muatDataMpn(array $layananIds, int $tahun): array
    {
        $konteksList = MpnKonteks::whereIn('layanan_id', $layananIds)
            ->where('tahun_penilaian', $tahun)
            ->withCount(['indikatorCapaian', 'pengetahuan'])
            ->get()
            ->keyBy('layanan_id');

        $konteksIds = $konteksList->pluck('id')->all();
        if ($konteksIds === []) {
            return [
                'konteks' => [],
                'pengumpulan' => [],
                'evaluasi' => [],
                'pemanfaatan' => [],
                'alih' => [],
            ];
        }

        $pengumpulan = MpnPengumpulan::query()
            ->join('mpn_pengetahuan as mp', 'mp.id', '=', 'mpn_pengumpulan.mpn_pengetahuan_id')
            ->whereIn('mp.mpn_konteks_id', $konteksIds)
            ->whereNull('mp.deleted_at')
            ->selectRaw('mp.mpn_konteks_id as konteks_id, COUNT(*) as jml')
            ->groupBy('mp.mpn_konteks_id')
            ->pluck('jml', 'konteks_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $evaluasi = DB::table('mpn_evaluasi_indikator as mei')
            ->join('mpn_indikator_capaian as mic', 'mic.id', '=', 'mei.mpn_indikator_capaian_id')
            ->whereIn('mic.mpn_konteks_id', $konteksIds)
            ->selectRaw('mic.mpn_konteks_id as konteks_id, COUNT(*) as jml')
            ->groupBy('mic.mpn_konteks_id')
            ->pluck('jml', 'konteks_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $pemanfaatan = DB::table('mpn_pemanfaatan as pm')
            ->join('mpn_pengumpulan as pg', 'pg.id', '=', 'pm.mpn_pengumpulan_id')
            ->join('mpn_pengetahuan as mp', 'mp.id', '=', 'pg.mpn_pengetahuan_id')
            ->whereIn('mp.mpn_konteks_id', $konteksIds)
            ->whereNull('pg.deleted_at')
            ->whereNull('mp.deleted_at')
            ->selectRaw('mp.mpn_konteks_id as konteks_id, COUNT(*) as jml')
            ->groupBy('mp.mpn_konteks_id')
            ->pluck('jml', 'konteks_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $alih = DB::table('mpn_alih_pengetahuan as ap')
            ->join('mpn_pengumpulan as pg', 'pg.id', '=', 'ap.mpn_pengumpulan_id')
            ->join('mpn_pengetahuan as mp', 'mp.id', '=', 'pg.mpn_pengetahuan_id')
            ->whereIn('mp.mpn_konteks_id', $konteksIds)
            ->whereNull('pg.deleted_at')
            ->whereNull('mp.deleted_at')
            ->selectRaw('mp.mpn_konteks_id as konteks_id, COUNT(*) as jml')
            ->groupBy('mp.mpn_konteks_id')
            ->pluck('jml', 'konteks_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        return [
            'konteks' => $konteksList->all(),
            'pengumpulan' => $pengumpulan,
            'evaluasi' => $evaluasi,
            'pemanfaatan' => $pemanfaatan,
            'alih' => $alih,
        ];
    }

    /**
     * @param  list<int>  $layananIds
     * @return array<int, MprKonteks>
     */
    private function muatDataMpr(array $layananIds, int $tahun): array
    {
        $relasiPerubahan = collect(MprAlurResolver::FORMULIR)->pluck('relasi')->values()->all();

        return MprKonteks::whereIn('layanan_id', $layananIds)
            ->where('tahun_penilaian', $tahun)
            ->withCount('analisisPrioritas')
            ->with([
                'perubahan' => fn ($q) => $q->with(['klasifikasi', 'lingkup'])->withCount($relasiPerubahan),
            ])
            ->get()
            ->keyBy('layanan_id')
            ->all();
    }

    /**
     * @param  list<int>  $layananIds
     * @return array<int, MkbKonteks>
     */
    private function muatDataMkb(array $layananIds, int $tahun): array
    {
        return MkbKonteks::whereIn('layanan_id', $layananIds)
            ->where('tahun_penilaian', $tahun)
            ->withCount([
                'tim',
                'rencanaKomunikasi',
                'kontak',
                'sumberDaya',
                'aksesTik',
                'analisisDampak',
                'strategiPemulihan',
                'ujiCoba',
                'evaluasi',
            ])
            ->with(['kritikalitas' => fn ($q) => $q->withCount('details')])
            ->get()
            ->keyBy('layanan_id')
            ->all();
    }

    /**
     * @param  list<int>  $layananIds
     * @return array<int, MrpKonteks>
     */
    private function muatDataMrp(array $layananIds, int $tahun): array
    {
        return MrpKonteks::whereIn('layanan_id', $layananIds)
            ->where('tahun_penilaian', $tahun)
            ->withCount([
                'permintaanLayanan',
                'permintaanLayanan as permintaan_selesai_count' => fn ($q) => $q->whereIn('status', [
                    MrpPermintaanLayanan::STATUS_SELESAI,
                    MrpPermintaanLayanan::STATUS_DITUTUP,
                ]),
                'kueri',
                'kueri as kueri_selesai_count' => fn ($q) => $q->whereIn('status', [
                    MrpKueri::STATUS_SELESAI,
                    MrpKueri::STATUS_DITUTUP,
                ]),
                'insiden',
                'insiden as insiden_selesai_count' => fn ($q) => $q->where('status', MrpInsiden::STATUS_SELESAI),
                'masalah',
                'masalah as masalah_selesai_count' => fn ($q) => $q->where('status', MrpMasalah::STATUS_SELESAI_DITUTUP),
            ])
            ->get()
            ->keyBy('layanan_id')
            ->all();
    }

    // ─── Evaluators per Modul ────────────────────────────────────────────────

    private function evaluasiMr(?MrKonteks $konteks, array $indikatorCounts, int $tahun): array
    {
        $totalTahap = 7;

        if (! $konteks) {
            return $this->formatBelum('mr', $totalTahap, $tahun);
        }

        $step1a = filled($konteks->nama_instansi)
            && filled($konteks->nama_upr)
            && filled($konteks->tugas_upr)
            && filled($konteks->fungsi_upr);

        $jmlSasaran = $konteks->sasaranUpr->count();
        $jmlIndikator = $indikatorCounts[$konteks->id] ?? 0;
        $step1b = $jmlSasaran > 0 && $jmlIndikator > 0;

        $struktur = $konteks->strukturPelaksana;
        $step1c = $struktur !== null
            && filled($struktur->pemilik_risiko)
            && filled($struktur->koordinator_risiko)
            && filled($struktur->pengelola_risiko);

        $risikos = $konteks->risiko;
        $totalRisiko = $risikos->count();
        $risikoDinilai = $risikos->filter(fn ($r) => $r->besaran_risiko !== null)->count();
        $step2 = $totalRisiko > 0 && $risikoDinilai === $totalRisiko;

        $risikoPrioritas = $risikos->filter(fn ($r) => $r->kolomTambahan?->layanan_prioritas === 'Prioritas');
        $jmlPrioritas = $risikoPrioritas->count();
        $jmlPrioritasDiisi = $risikoPrioritas->filter(
            fn ($r) => $r->layananDigital !== null
                && (filled($r->layananDigital->pic) || filled($r->layananDigital->target_waktu_penyusunan))
        )->count();
        $step3 = $totalRisiko > 0 && ($jmlPrioritas === 0 || $jmlPrioritasDiisi > 0);

        $step4 = $risikoDinilai > 0;
        $step5 = (int) $risikos->sum('pemantauan_count') > 0;

        $tahapan = [
            ['judul' => 'Identitas UPR & Selera Risiko (F0.0)', 'selesai' => $step1a],
            ['judul' => 'Sasaran UPR & Indikator Kinerja (F0.0)', 'selesai' => $step1b],
            ['judul' => 'Struktur Pelaksana MR (F0.0)', 'selesai' => $step1c],
            ['judul' => 'Daftar & Analisis Risiko (F1.0)', 'selesai' => $step2],
            ['judul' => 'Layanan Digital Prioritas (F2.0)', 'selesai' => $step3],
            ['judul' => 'Peta Risiko 5×5 (F3.0)', 'selesai' => $step4],
            ['judul' => 'Pemantauan Realisasi & Bukti Dukung (F3.1)', 'selesai' => $step5],
        ];

        return $this->formatHasil('mr', $konteks->id, $tahapan);
    }

    private function evaluasiMpn(?MpnKonteks $konteks, array $mpnMap, int $tahun): array
    {
        $totalTahap = 4;

        if (! $konteks) {
            return $this->formatBelum('mpn', $totalTahap, $tahun);
        }

        $cid = $konteks->id;
        $step1 = ($konteks->indikator_capaian_count ?? 0) > 0;
        $step2 = ($konteks->pengetahuan_count ?? 0) > 0;
        $step3 = ($mpnMap['pengumpulan'][$cid] ?? 0) > 0;
        $step4 = ($mpnMap['evaluasi'][$cid] ?? 0) > 0
            || ($mpnMap['pemanfaatan'][$cid] ?? 0) > 0
            || ($mpnMap['alih'][$cid] ?? 0) > 0;

        $tahapan = [
            ['judul' => 'Indikator Capaian (Formulir 1a)', 'selesai' => $step1],
            ['judul' => 'Inventarisasi Pengetahuan (Formulir 1b)', 'selesai' => $step2],
            ['judul' => 'Pengumpulan & Dokumentasi (Formulir 2/3)', 'selesai' => $step3],
            ['judul' => 'Evaluasi / Pemanfaatan / Alih Pengetahuan (Formulir 4)', 'selesai' => $step4],
        ];

        return $this->formatHasil('mpn', $cid, $tahapan);
    }

    private function evaluasiMpr(?MprKonteks $konteks, int $tahun): array
    {
        $totalTahap = 3;

        if (! $konteks) {
            return $this->formatBelum('mpr', $totalTahap, $tahun);
        }

        $step1 = ($konteks->analisis_prioritas_count ?? 0) > 0;
        $perubahanList = $konteks->perubahan;
        $step2 = $perubahanList->isNotEmpty();

        $step3 = $step2 && $perubahanList->every(function ($p) {
            if (! $p->klasifikasi || ! $p->lingkup) {
                return false;
            }
            $kelengkapan = MprAlurResolver::untuk($p)->kelengkapan();

            return $kelengkapan['wajib'] > 0 && $kelengkapan['terisi'] >= $kelengkapan['wajib'];
        });

        $tahapan = [
            ['judul' => 'Analisis Prioritas Perubahan (F0)', 'selesai' => $step1],
            ['judul' => 'Daftar Permohonan Perubahan (F1)', 'selesai' => $step2],
            ['judul' => 'Kelengkapan Formulir Wajib Perubahan', 'selesai' => $step3],
        ];

        return $this->formatHasil('mpr', $konteks->id, $tahapan);
    }

    private function evaluasiMkb(?MkbKonteks $konteks, int $tahun): array
    {
        $totalTahap = 8;

        if (! $konteks) {
            return $this->formatBelum('mkb', $totalTahap, $tahun);
        }

        $step1 = filled($konteks->nama_layanan_prioritas)
            && filled($konteks->ruang_lingkup_layanan)
            && filled($konteks->target_ola);
        $step2 = ($konteks->tim_count ?? 0) > 0;
        $step3 = ($konteks->rencana_komunikasi_count ?? 0) > 0 && ($konteks->kontak_count ?? 0) > 0;
        $step4 = ($konteks->sumber_daya_count ?? 0) > 0 || ($konteks->akses_tik_count ?? 0) > 0;

        $jmlKriteria = $konteks->kritikalitas?->details_count ?? 0;
        $step5a = $konteks->kritikalitas !== null && $jmlKriteria >= 30;

        $jmlDampak = $konteks->analisis_dampak_count ?? 0;
        $step5b = $jmlDampak > 0;
        $step6 = $jmlDampak > 0 && ($konteks->strategi_pemulihan_count ?? 0) >= $jmlDampak;
        $step78 = ($konteks->uji_coba_count ?? 0) > 0 && ($konteks->evaluasi_count ?? 0) > 0;

        $tahapan = [
            ['judul' => 'Penetapan Ruang Lingkup MKB (F1)', 'selesai' => $step1],
            ['judul' => 'Struktur Organisasi & Tim MKB (F2–F5)', 'selesai' => $step2],
            ['judul' => 'Komunikasi Krisis & Kontak Darurat (F6–F7)', 'selesai' => $step3],
            ['judul' => 'Kebutuhan Sumber Daya & Akses TIK (F8)', 'selesai' => $step4],
            ['judul' => 'Kritikalitas Layanan BIA 1.0 (F9)', 'selesai' => $step5a],
            ['judul' => 'Analisis Dampak Bisnis BIA 1.1 (F10)', 'selesai' => $step5b],
            ['judul' => 'Strategi Pemulihan BCS (F11)', 'selesai' => $step6],
            ['judul' => 'Simulasi Uji Coba & Evaluasi (F12–F13)', 'selesai' => $step78],
        ];

        return $this->formatHasil('mkb', $konteks->id, $tahapan);
    }

    private function evaluasiMrp(?MrpKonteks $konteks, int $tahun): array
    {
        $totalTahap = 2;

        if (! $konteks) {
            return $this->formatBelum('mrp', $totalTahap, $tahun);
        }

        $totalCatatan = ($konteks->permintaan_layanan_count ?? 0)
            + ($konteks->kueri_count ?? 0)
            + ($konteks->insiden_count ?? 0)
            + ($konteks->masalah_count ?? 0);

        $totalSelesai = ($konteks->permintaan_selesai_count ?? 0)
            + ($konteks->kueri_selesai_count ?? 0)
            + ($konteks->insiden_selesai_count ?? 0)
            + ($konteks->masalah_selesai_count ?? 0);

        $tahapan = [
            ['judul' => 'Pencatatan Aktivitas Layanan (F2 / F3a–3c)', 'selesai' => $totalCatatan > 0],
            ['judul' => 'Penyelesaian / Tindak Lanjut Catatan Layanan', 'selesai' => $totalCatatan > 0 && $totalSelesai > 0],
        ];

        return $this->formatHasil('mrp', $konteks->id, $tahapan);
    }

    // ─── Formatters ──────────────────────────────────────────────────────────

    private function formatBelum(string $key, int $totalTahap, int $tahun): array
    {
        $meta = self::MODUL_META[$key];

        return [
            'key' => $key,
            'kode' => $meta['kode'],
            'nama' => $meta['nama'],
            'singkat' => $meta['singkat'],
            'status' => self::STATUS_BELUM,
            'status_label' => 'Belum Diisi',
            'tahap_selesai' => 0,
            'total_tahap' => $totalTahap,
            'persen' => 0,
            'konteks_id' => null,
            'tahap_berikutnya' => 'Buat konteks tahun ' . $tahun,
            'rincian_tahap' => [],
        ];
    }

    /**
     * @param  list<array{judul: string, selesai: bool}>  $tahapan
     */
    private function formatHasil(string $key, int $konteksId, array $tahapan): array
    {
        $meta = self::MODUL_META[$key];
        $totalTahap = count($tahapan);
        $tahapSelesai = collect($tahapan)->where('selesai', true)->count();
        $lengkap = $tahapSelesai === $totalTahap;
        $berikutnya = collect($tahapan)->firstWhere('selesai', false);

        return [
            'key' => $key,
            'kode' => $meta['kode'],
            'nama' => $meta['nama'],
            'singkat' => $meta['singkat'],
            'status' => $lengkap ? self::STATUS_LENGKAP : self::STATUS_SEBAGIAN,
            'status_label' => $lengkap ? 'Lengkap' : 'Sedang Diisi',
            'tahap_selesai' => $tahapSelesai,
            'total_tahap' => $totalTahap,
            'persen' => (int) round(($tahapSelesai / $totalTahap) * 100),
            'konteks_id' => $konteksId,
            'tahap_berikutnya' => $berikutnya['judul'] ?? null,
            'rincian_tahap' => $tahapan,
        ];
    }
}
