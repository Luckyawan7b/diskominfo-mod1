<?php

namespace App\Services;

use App\Models\Layanan;
use App\Models\User;
use App\Notifications\PengingatKelengkapanModul;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class NotifikasiKelengkapanService
{
    private const BULAN_INDONESIA = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function __construct(
        private readonly LayananProgresService $progresService,
    ) {}

    /**
     * Hitung tingkat urgensi tenggat tahunan.
     *
     * @return array{
     *     level: string,
     *     label: string,
     *     token: string,
     *     sisa_hari: int,
     *     tenggat_label: string,
     *     pesan_waktu: string
     * }
     */
    public function hitungUrgensi(int $tahun, ?Carbon $sekarang = null): array
    {
        $now = ($sekarang ?? Carbon::now())->copy();
        $tenggatBulan = (int) config('progres.tenggat_bulan', 12);
        $tenggatHari = (int) config('progres.tenggat_hari', 31);
        $peringatanBulan = (int) config('progres.fase_peringatan_bulan', 10);
        $mendesakBulan = (int) config('progres.fase_mendesak_bulan', 12);

        $tenggat = Carbon::create($tahun, $tenggatBulan, $tenggatHari, 23, 59, 59, $now->getTimezone());
        $sisaHari = (int) $now->copy()->startOfDay()->diffInDays($tenggat->copy()->startOfDay(), false);
        $namaBulan = self::BULAN_INDONESIA[$tenggatBulan] ?? (string) $tenggatBulan;
        $tenggatLabel = "{$tenggatHari} {$namaBulan} {$tahun}";

        if ($now->greaterThan($tenggat) || ($now->year === $tahun && $now->month >= $mendesakBulan)) {
            $level = 'mendesak';
            $token = 'danger';
            $label = $sisaHari < 0 ? 'Melewati Tenggat' : 'Mendesak · Batas Akhir';
        } elseif ($now->year === $tahun && $now->month >= $peringatanBulan) {
            $level = 'peringatan';
            $token = 'warning';
            $label = 'Mendekati Tenggat';
        } else {
            $level = 'info';
            $token = 'info';
            $label = 'Pengisian Tahun ' . $tahun;
        }

        if ($sisaHari < 0) {
            $pesanWaktu = 'Terlambat ' . abs($sisaHari) . ' hari (batas ' . $tenggatLabel . ')';
        } elseif ($sisaHari === 0) {
            $pesanWaktu = 'Batas akhir hari ini (' . $tenggatLabel . ')';
        } else {
            $pesanWaktu = 'Sisa ' . $sisaHari . ' hari hingga ' . $tenggatLabel;
        }

        return [
            'level' => $level,
            'label' => $label,
            'token' => $token,
            'sisa_hari' => $sisaHari,
            'tenggat_label' => $tenggatLabel,
            'pesan_waktu' => $pesanWaktu,
        ];
    }

    /**
     * Ringkasan notifikasi kelengkapan tahun berjalan + pengingat manual Admin untuk Operator.
     *
     * @return array<string, mixed>
     */
    public function ringkasanUntukOperator(User $operator, ?int $tahun = null, ?Carbon $sekarang = null): array
    {
        $now = $sekarang ?? Carbon::now();
        $tahunAktif = $tahun ?? (int) $now->year;
        $urgensi = $this->hitungUrgensi($tahunAktif, $now);

        $layanans = Layanan::where('created_by', $operator->id)
            ->where('status_layanan', 'berjalan')
            ->orderByDesc('is_prioritas')
            ->orderBy('nama_layanan')
            ->get();

        $progresMap = $this->progresService->untukBanyakLayanan($layanans, $tahunAktif);

        $daftarBelumLengkap = $layanans
            ->filter(fn (Layanan $l) => ! ($progresMap[$l->id]['lengkap_semua'] ?? false))
            ->map(function (Layanan $l) use ($progresMap, $tahunAktif) {
                $p = $progresMap[$l->id];
                $modulKurang = collect($p['modul'])
                    ->filter(fn (array $m) => $m['status'] !== LayananProgresService::STATUS_LENGKAP)
                    ->map(fn (array $m) => [
                        'key' => $m['key'],
                        'kode' => $m['kode'],
                        'nama' => $m['nama'],
                        'status' => $m['status'],
                        'status_label' => $m['status_label'],
                        'persen' => $m['persen'],
                        'tahap_selesai' => $m['tahap_selesai'],
                        'total_tahap' => $m['total_tahap'],
                        'tahap_berikutnya' => $m['tahap_berikutnya'],
                    ])
                    ->values()
                    ->all();

                return [
                    'layanan_id' => $l->id,
                    'nama_layanan' => $l->nama_layanan,
                    'is_prioritas' => (bool) $l->is_prioritas,
                    'persen' => $p['persen_keseluruhan'],
                    'modul_lengkap' => $p['modul_lengkap'],
                    'total_modul' => $p['total_modul'],
                    'modul_kurang' => $modulKurang,
                    'url' => route('layanan.dashboard', ['layanan' => $l->id, 'tahun' => $tahunAktif]),
                ];
            })
            ->sortBy([
                ['is_prioritas', 'desc'],
                ['persen', 'asc'],
                ['nama_layanan', 'asc'],
            ])
            ->values()
            ->all();

        $pengingatAdmin = $operator->notifications()
            ->where('type', PengingatKelengkapanModul::class)
            ->latest()
            ->limit(10)
            ->get();

        $unreadPengingatCount = $operator->unreadNotifications()
            ->where('type', PengingatKelengkapanModul::class)
            ->count();

        $totalWajib = $layanans->count();
        $totalBelumLengkap = count($daftarBelumLengkap);
        $totalLengkap = $totalWajib - $totalBelumLengkap;

        return [
            'tahun' => $tahunAktif,
            'urgensi' => $urgensi,
            'total_layanan_wajib' => $totalWajib,
            'total_lengkap' => $totalLengkap,
            'total_belum_lengkap' => $totalBelumLengkap,
            'daftar_belum_lengkap' => $daftarBelumLengkap,
            'pengingat_admin' => $pengingatAdmin,
            'unread_pengingat_count' => $unreadPengingatCount,
            'badge_count' => $unreadPengingatCount + $totalBelumLengkap,
        ];
    }

    /**
     * Ringkasan kepatuhan kelengkapan seluruh OPD untuk Admin.
     *
     * @return array<string, mixed>
     */
    public function ringkasanUntukAdmin(?int $tahun = null, ?Carbon $sekarang = null): array
    {
        $now = $sekarang ?? Carbon::now();
        $tahunAktif = $tahun ?? (int) $now->year;
        $urgensi = $this->hitungUrgensi($tahunAktif, $now);

        $layanans = Layanan::with('creator')
            ->where('status_layanan', 'berjalan')
            ->orderByDesc('is_prioritas')
            ->orderBy('nama_layanan')
            ->get();

        $progresMap = $this->progresService->untukBanyakLayanan($layanans, $tahunAktif);

        return $this->bangunRingkasanAdminDariKoleksi($layanans, $progresMap, $tahunAktif, $urgensi);
    }

    /**
     * Hitung KPI kepatuhan dari koleksi layanan dan map progres yang sudah ada.
     *
     * @param  Collection<int, Layanan>  $layanans
     * @param  array<int, array<string, mixed>>  $progresMap
     * @return array<string, mixed>
     */
    public function bangunRingkasanAdminDariKoleksi(
        Collection $layanans,
        array $progresMap,
        int $tahun,
        ?array $urgensi = null,
    ): array {
        $urgensi ??= $this->hitungUrgensi($tahun);

        $layananWajib = $layanans->filter(fn (Layanan $l) => $l->status_layanan === 'berjalan');

        $totalWajib = $layananWajib->count();
        $totalLengkap = 0;
        $totalSebagian = 0;
        $totalBelumMulai = 0;
        $opdBelumLengkap = [];
        $belumLengkapList = [];

        foreach ($layananWajib as $layanan) {
            $p = $progresMap[$layanan->id] ?? null;
            if (! $p) {
                continue;
            }

            if ($p['lengkap_semua']) {
                $totalLengkap++;
                continue;
            }

            if ($p['modul_dimulai'] > 0) {
                $totalSebagian++;
            } else {
                $totalBelumMulai++;
            }

            $namaDinas = $layanan->creator?->nama_dinas ?? 'OPD Tidak Diketahui';
            $opdBelumLengkap[$namaDinas] = true;

            $modulKurang = collect($p['modul'])
                ->filter(fn (array $m) => $m['status'] !== LayananProgresService::STATUS_LENGKAP)
                ->pluck('kode')
                ->values()
                ->all();

            $belumLengkapList[] = [
                'layanan_id' => $layanan->id,
                'nama_layanan' => $layanan->nama_layanan,
                'nama_dinas' => $namaDinas,
                'is_prioritas' => (bool) $layanan->is_prioritas,
                'persen' => $p['persen_keseluruhan'],
                'modul_lengkap' => $p['modul_lengkap'],
                'total_modul' => $p['total_modul'],
                'modul_kurang' => $modulKurang,
                'url' => route('layanan.dashboard', ['layanan' => $layanan->id, 'tahun' => $tahun]),
            ];
        }

        usort($belumLengkapList, function (array $a, array $b) {
            return [$b['is_prioritas'], $a['persen'], $a['nama_layanan']]
                <=> [$a['is_prioritas'], $b['persen'], $b['nama_layanan']];
        });

        $totalBelumLengkap = count($belumLengkapList);

        return [
            'tahun' => $tahun,
            'urgensi' => $urgensi,
            'total_layanan_wajib' => $totalWajib,
            'total_lengkap' => $totalLengkap,
            'total_sebagian' => $totalSebagian,
            'total_belum_mulai' => $totalBelumMulai,
            'total_belum_lengkap' => $totalBelumLengkap,
            'opd_belum_lengkap_count' => count($opdBelumLengkap),
            'daftar_belum_lengkap' => array_slice($belumLengkapList, 0, 10),
            'badge_count' => $totalBelumLengkap,
        ];
    }
}
