<?php

namespace App\Livewire\Mkb\UjiCoba;

use App\Models\MkbEvaluasi;
use App\Models\MkbKonteks;
use App\Models\MkbStrategiPemulihan;
use App\Models\MkbUjiCoba;
use App\Models\MkbUjiCobaLangkah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class UjiCobaForm extends Component
{
    public MkbKonteks $konteks;

    public ?MkbUjiCoba $ujiCoba = null;

    // ─── Section A: Formulir 12 Header ───────────────────────────────────────
    public ?int $mkb_strategi_pemulihan_id = null;

    public string $kode_referensi = '';

    public string $judul_skenario = '';

    public string $daftar_insiden = '';

    public string $jenis_kejadian = '';

    public string $tujuan_uji = '';

    public string $jenis_uji = '';

    public string $tanggal_uji = '';

    public string $target_rto = '';

    public string $kriteria_keberhasilan = '';

    // ─── Section B: Formulir 12 Detail Langkah ───────────────────────────────
    public array $langkahRows = [];

    // ─── Section C: Formulir 13 Evaluasi & Pembelajaran ──────────────────────
    public array $evaluasiRows = [];

    public function mount(MkbKonteks $konteks, ?MkbUjiCoba $ujiCoba = null): void
    {
        $this->konteks = $konteks;

        if ($ujiCoba && $ujiCoba->exists) {
            if ((int) $ujiCoba->mkb_konteks_id !== (int) $konteks->id) {
                abort(404);
            }
            $this->ujiCoba = $ujiCoba;
            $this->loadFromModel($ujiCoba);
        } else {
            $nextNum = $konteks->ujiCoba()->withTrashed()->count() + 1;
            $this->kode_referensi = sprintf('UCB-MKB-%02d', $nextNum);
            $this->tanggal_uji = now()->toDateString();
            $this->jenis_uji = 'Tabletop Exercise (Diskusi Simulasi) & Simulasi Operasional';
        }
    }

    private function loadFromModel(MkbUjiCoba $u): void
    {
        $this->mkb_strategi_pemulihan_id = $u->mkb_strategi_pemulihan_id;
        $this->kode_referensi = $u->kode_referensi ?? '';
        $this->judul_skenario = $u->judul_skenario ?? '';
        $this->daftar_insiden = $u->daftar_insiden ?? '';
        $this->jenis_kejadian = $u->jenis_kejadian ?? '';
        $this->tujuan_uji = $u->tujuan_uji ?? '';
        $this->jenis_uji = $u->jenis_uji ?? '';
        $this->tanggal_uji = $u->tanggal_uji ? $u->tanggal_uji->format('Y-m-d') : '';
        $this->target_rto = $u->target_rto ?? '';
        $this->kriteria_keberhasilan = $u->kriteria_keberhasilan ?? '';

        $this->langkahRows = $u->langkah()
            ->get()
            ->map(fn (MkbUjiCobaLangkah $l) => [
                'id' => $l->id,
                'uid' => 'langkah-'.$l->id,
                'tujuan_langkah' => $l->tujuan_langkah,
                'waktu_target' => $l->waktu_target ?? '',
                'aktivitas' => $l->aktivitas,
                'aksi_detail' => $l->aksi_detail,
                'pic' => $l->pic ?? '',
                'output_diharapkan' => $l->output_diharapkan,
                'waktu_aktual' => $l->waktu_aktual ?? '',
                'kondisi_aktual' => $l->kondisi_aktual ?? '',
            ])->all();

        $this->evaluasiRows = $u->evaluasi()
            ->get()
            ->map(fn (MkbEvaluasi $e) => [
                'id' => $e->id,
                'uid' => 'eval-'.$e->id,
                'hasil_uji_ringkasan' => $e->hasil_uji_ringkasan,
                'pembelajaran' => $e->pembelajaran,
                'kendala_hambatan' => $e->kendala_hambatan ?? '',
                'rekomendasi_perbaikan' => $e->rekomendasi_perbaikan,
                'jenis_perbaikan' => $e->jenis_perbaikan,
                'penanggung_jawab' => $e->penanggung_jawab,
                'target_waktu' => $e->target_waktu,
                'status_tindak_lanjut' => $e->status_tindak_lanjut ?: 'Direncanakan',
                'catatan' => $e->catatan ?? '',
            ])->all();
    }

    private function ensureEditable(): void
    {
        $user = auth()->user();
        if (! $user || $user->isAdmin() || ! $this->konteks->isEditableByOperator()) {
            abort(403, 'Dokumen dalam mode read-only.');
        }
    }

    public function updatedMkbStrategiPemulihanId($value): void
    {
        $this->ensureEditable();
        if (empty($value)) {
            return;
        }

        $strategi = MkbStrategiPemulihan::with('analisisDampak')
            ->whereHas('analisisDampak', fn ($q) => $q->where('mkb_konteks_id', $this->konteks->id))
            ->find($value);

        if (! $strategi) {
            return;
        }

        $dampak = $strategi->analisisDampak;
        $kat = $strategi->kategori_pemulihan ?: ($dampak?->kategori_keberlangsungan ?: 'BCP');
        $nextNum = $this->konteks->ujiCoba()->withTrashed()->count() + 1;

        if (! $this->ujiCoba?->exists) {
            $this->kode_referensi = sprintf('UCB-%s-%02d', strtoupper($kat), $nextNum);
        }

        $this->judul_skenario = 'Skenario Uji Coba '.$kat.': '.($strategi->jenis_kejadian ?: 'Pemulihan Layanan');
        $this->daftar_insiden = $dampak?->potensi_insiden ?: $strategi->jenis_kejadian;
        $this->jenis_kejadian = $strategi->jenis_kejadian ?? '';
        $this->target_rto = $dampak?->rto ?: '4 jam';
        $this->tujuan_uji = 'Menguji kesiapan tim, prosedur operasional darurat, dan ketepatan waktu pemulihan agar memenuhi target RTO ('.$this->target_rto.').';
        $this->jenis_uji = $kat === 'BCP'
            ? 'Tabletop Exercise (Diskusi Simulasi) & Simulasi Operasional'
            : 'Simulasi Pemulihan Teknis (Failover / Restore Backup)';
        $this->kriteria_keberhasilan = 'Seluruh tahapan pemulihan berhasil dijalankan dalam batas waktu RTO ('.$this->target_rto.'), kapasitas pelayanan minimum ('.($dampak?->mbco ?: 'MBCO').') terpenuhi, dan data tervalidasi.';

        if (empty($this->langkahRows)) {
            $this->loadStandardLangkah();
        }

        $this->dispatch('notify', message: 'Data skenario otomatis diisi dari Strategi Pemulihan (Formulir 11).', title: 'Tersinkronisasi');
    }

    public static function getDefaultLangkahTemplates(string $kategori = 'BCP', string $rto = '4 jam'): array
    {
        return [
            [
                'tujuan_langkah' => 'Memastikan gangguan terdeteksi cepat dan dilaporkan ke Tim Tanggap Insiden',
                'waktu_target' => '0 – 15 menit',
                'aktivitas' => 'Deteksi & Pelaporan Awal Insiden',
                'aksi_detail' => 'Petugas mengidentifikasi gejala gangguan, mencatat waktu kejadian, dan melaporkan kepada Ketua Tim Tanggap Insiden.',
                'pic' => 'Petugas Pelayanan & Tim Tanggap Insiden',
                'output_diharapkan' => 'Laporan insiden terverifikasi dan keputusan pengaktifan prosedur darurat ditetapkan.',
                'waktu_aktual' => '10 menit',
                'kondisi_aktual' => 'Pelaporan berjalan lancar melalui grup komunikasi darurat.',
            ],
            [
                'tujuan_langkah' => 'Menjaga pelayanan tetap berjalan pada kapasitas minimum (MBCO)',
                'waktu_target' => '15 – 45 menit',
                'aktivitas' => 'Pengaktifan Layanan Alternatif / Respons Cepat (Skenario 1)',
                'aksi_detail' => 'Menjalankan prosedur alternatif sementara (formulir manual / koneksi cadangan) dan menginformasikan status kepada pengguna.',
                'pic' => 'Koordinator Operasional Layanan',
                'output_diharapkan' => 'Permohonan masyarakat tetap dapat diterima tanpa terhenti.',
                'waktu_aktual' => '30 menit',
                'kondisi_aktual' => 'Layanan alternatif aktif dan pengguna terinformasikan.',
            ],
            [
                'tujuan_langkah' => 'Memulihkan sistem aplikasi/database dalam batas waktu RTO ('.$rto.')',
                'waktu_target' => '45 – 120 menit',
                'aktivitas' => 'Pemulihan Teknis / Pengaktifan Sistem Cadangan (Skenario 2)',
                'aksi_detail' => 'Tim teknis memulihkan layanan aplikasi/database dari backup atau mengalihkan trafik ke server cadangan (DRC).',
                'pic' => 'Tim Pemulihan Layanan TIK & Diskominfo',
                'output_diharapkan' => 'Aplikasi dan basis data kembali dapat diakses dengan baik.',
                'waktu_aktual' => '90 menit',
                'kondisi_aktual' => 'Server dan database berhasil dipulihkan sesuai target RTO & RPO.',
            ],
            [
                'tujuan_langkah' => 'Memastikan fungsi utama aplikasi berjalan akurat sebelum dibuka penuh',
                'waktu_target' => '120 – 150 menit',
                'aktivitas' => 'Verifikasi Fungsi Layanan & Validasi Data',
                'aksi_detail' => 'Pemilik layanan dan admin aplikasi menguji login, input permohonan, verifikasi, dan memeriksa keutuhan data terakhir.',
                'pic' => 'Pemilik Layanan & Admin Aplikasi',
                'output_diharapkan' => 'Seluruh modul utama dinyatakan sehat dan siap melayani normal.',
                'waktu_aktual' => '25 menit',
                'kondisi_aktual' => 'Fungsi utama berjalan normal tanpa kehilangan data melebihi RPO.',
            ],
            [
                'tujuan_langkah' => 'Mengembalikan operasional normal dan menyinkronkan data manual',
                'waktu_target' => '150 – 180 menit',
                'aktivitas' => 'Normalisasi Layanan & Rekonsiliasi Data (Skenario 3)',
                'aksi_detail' => 'Mengumumkan layanan online kembali normal dan menginput ulang seluruh transaksi sementara ke dalam aplikasi.',
                'pic' => 'Petugas Administrasi & Pengelola Data',
                'output_diharapkan' => 'Operasional kembali normal 100% dan seluruh data terekonsiliasi.',
                'waktu_aktual' => '30 menit',
                'kondisi_aktual' => 'Seluruh permohonan selama gangguan berhasil diinput ke sistem.',
            ],
        ];
    }

    public function addLangkahRow(): void
    {
        $this->ensureEditable();
        $this->langkahRows[] = [
            'id' => null,
            'uid' => (string) Str::ulid(),
            'tujuan_langkah' => '',
            'waktu_target' => '',
            'aktivitas' => '',
            'aksi_detail' => '',
            'pic' => '',
            'output_diharapkan' => '',
            'waktu_aktual' => '',
            'kondisi_aktual' => '',
        ];
    }

    public function removeLangkahRow(int $index): void
    {
        $this->ensureEditable();
        if (! isset($this->langkahRows[$index])) {
            return;
        }
        $row = $this->langkahRows[$index];
        if (! empty($row['id']) && $this->ujiCoba?->exists) {
            MkbUjiCobaLangkah::where('mkb_uji_coba_id', $this->ujiCoba->id)
                ->where('id', $row['id'])
                ->delete();
        }
        unset($this->langkahRows[$index]);
        $this->langkahRows = array_values($this->langkahRows);
        if ($this->ujiCoba?->exists) {
            foreach ($this->langkahRows as $idx => $r) {
                if (! empty($r['id'])) {
                    MkbUjiCobaLangkah::where('mkb_uji_coba_id', $this->ujiCoba->id)
                        ->where('id', $r['id'])
                        ->update(['urutan' => $idx + 1]);
                }
            }
        }
        $this->resetErrorBag();
        $this->dispatch('notify', message: 'Langkah tahapan uji coba berhasil dihapus.', title: 'Berhasil Dihapus');
    }

    public function loadStandardLangkah(): void
    {
        $this->ensureEditable();
        $templates = self::getDefaultLangkahTemplates('BCP', $this->target_rto ?: '4 jam');
        foreach ($templates as $tpl) {
            if ($this->ujiCoba && $this->ujiCoba->exists) {
                $model = MkbUjiCobaLangkah::create(array_merge($tpl, [
                    'mkb_uji_coba_id' => $this->ujiCoba->id,
                    'urutan' => count($this->langkahRows) + 1,
                ]));
                $this->langkahRows[] = array_merge(['id' => $model->id, 'uid' => 'langkah-'.$model->id], $tpl);
            } else {
                $this->langkahRows[] = array_merge(['id' => null, 'uid' => (string) Str::ulid()], $tpl);
            }
        }
        $this->dispatch('notify', message: '5 tahapan uji coba standar berhasil dimuat.', title: 'Tahapan Dimuat');
    }

    public function addEvaluasiRow(): void
    {
        $this->ensureEditable();
        $this->evaluasiRows[] = [
            'id' => null,
            'uid' => (string) Str::ulid(),
            'hasil_uji_ringkasan' => '',
            'pembelajaran' => '',
            'kendala_hambatan' => '',
            'rekomendasi_perbaikan' => '',
            'jenis_perbaikan' => 'SOP & Prosedur Operasional',
            'penanggung_jawab' => '',
            'target_waktu' => '',
            'status_tindak_lanjut' => 'Direncanakan',
            'catatan' => '',
        ];
    }

    public function removeEvaluasiRow(int $index): void
    {
        $this->ensureEditable();
        if (! isset($this->evaluasiRows[$index])) {
            return;
        }
        $row = $this->evaluasiRows[$index];
        if (! empty($row['id']) && $this->ujiCoba?->exists) {
            MkbEvaluasi::where('mkb_uji_coba_id', $this->ujiCoba->id)
                ->where('id', $row['id'])
                ->delete();
        }
        unset($this->evaluasiRows[$index]);
        $this->evaluasiRows = array_values($this->evaluasiRows);
        if ($this->ujiCoba?->exists) {
            foreach ($this->evaluasiRows as $idx => $r) {
                if (! empty($r['id'])) {
                    MkbEvaluasi::where('mkb_uji_coba_id', $this->ujiCoba->id)
                        ->where('id', $r['id'])
                        ->update(['urutan' => $idx + 1]);
                }
            }
        }
        $this->resetErrorBag();
        $this->dispatch('notify', message: 'Catatan evaluasi & pembelajaran berhasil dihapus.', title: 'Berhasil Dihapus');
    }

    public function loadSampleEvaluasi(): void
    {
        $this->ensureEditable();
        $tpl = [
            'hasil_uji_ringkasan' => 'Pemulihan layanan berhasil diselesaikan dalam batas waktu target RTO ('.($this->target_rto ?: '4 jam').') dan pelayanan alternatif berjalan sesuai MBCO.',
            'pembelajaran' => 'Koordinasi cepat antara petugas pelayanan dan tim teknis sangat menentukan kecepatan pengalihan layanan serta ketepatan pemulihan data.',
            'kendala_hambatan' => 'Sebagian petugas baru masih memerlukan panduan singkat saat mengisi formulir penerimaan sementara dan rekonsiliasi data.',
            'rekomendasi_perbaikan' => 'Menyusun lembar panduan ringkas (1 halaman) di meja pelayanan serta menjadwalkan simulasi rutin setiap semester.',
            'jenis_perbaikan' => 'SOP, Panduan Kerja & Pelatihan Personel',
            'penanggung_jawab' => 'Koordinator Operasional & Pengelola Aplikasi '.($this->konteks->nama_instansi ?: 'OPD'),
            'target_waktu' => 'Triwulan Berikutnya',
            'status_tindak_lanjut' => 'Direncanakan',
            'catatan' => 'Hasil evaluasi dilaporkan kepada Kepala Perangkat Daerah untuk pemutakhiran dokumen MKB.',
        ];

        if ($this->ujiCoba && $this->ujiCoba->exists) {
            $existing = $this->ujiCoba->evaluasi()->where('hasil_uji_ringkasan', $tpl['hasil_uji_ringkasan'])->first();
            if ($existing) {
                $this->dispatch('notify', message: 'Kerangka Evaluasi & Pembelajaran (Formulir 13) berhasil dimuat.', title: 'Template Evaluasi Dimuat');

                return;
            }

            $model = MkbEvaluasi::create(array_merge($tpl, [
                'mkb_uji_coba_id' => $this->ujiCoba->id,
                'urutan' => count($this->evaluasiRows) + 1,
                'kode_referensi_uji' => trim($this->kode_referensi) ?: ($this->ujiCoba->kode_referensi ?? 'UCB-01'),
            ]));
            $this->evaluasiRows[] = array_merge(['id' => $model->id, 'uid' => 'eval-'.$model->id], $tpl);
        } else {
            $this->evaluasiRows[] = array_merge(['id' => null, 'uid' => (string) Str::ulid()], $tpl);
        }

        $this->dispatch('notify', message: 'Kerangka Evaluasi & Pembelajaran (Formulir 13) berhasil dimuat.', title: 'Template Evaluasi Dimuat');
    }

    public function save(): void
    {
        $this->ensureEditable();

        $this->validate([
            'kode_referensi' => ['required', 'string', 'max:100'],
            'judul_skenario' => ['required', 'string', 'max:191'],
            'daftar_insiden' => ['required', 'string', 'max:4000'],
            'jenis_kejadian' => ['nullable', 'string', 'max:191'],
            'tujuan_uji' => ['nullable', 'string', 'max:4000'],
            'jenis_uji' => ['nullable', 'string', 'max:191'],
            'tanggal_uji' => ['nullable', 'date'],
            'target_rto' => ['nullable', 'string', 'max:100'],
            'kriteria_keberhasilan' => ['nullable', 'string', 'max:4000'],
            'langkahRows.*.tujuan_langkah' => ['required', 'string', 'max:4000'],
            'langkahRows.*.aktivitas' => ['required', 'string', 'max:191'],
            'langkahRows.*.aksi_detail' => ['required', 'string', 'max:4000'],
            'langkahRows.*.output_diharapkan' => ['required', 'string', 'max:4000'],
            'evaluasiRows.*.hasil_uji_ringkasan' => ['required', 'string', 'max:4000'],
            'evaluasiRows.*.pembelajaran' => ['required', 'string', 'max:4000'],
            'evaluasiRows.*.rekomendasi_perbaikan' => ['required', 'string', 'max:4000'],
            'evaluasiRows.*.jenis_perbaikan' => ['required', 'string', 'max:191'],
            'evaluasiRows.*.penanggung_jawab' => ['required', 'string', 'max:191'],
            'evaluasiRows.*.target_waktu' => ['required', 'string', 'max:191'],
            'evaluasiRows.*.status_tindak_lanjut' => ['required', Rule::in(MkbEvaluasi::STATUS_OPTIONS)],
        ], [
            'kode_referensi.required' => 'Kode referensi uji coba wajib diisi.',
            'judul_skenario.required' => 'Judul skenario uji coba wajib diisi.',
            'daftar_insiden.required' => 'Daftar insiden yang diuji wajib diisi.',
            'langkahRows.*.tujuan_langkah.required' => 'Tujuan langkah wajib diisi.',
            'langkahRows.*.aktivitas.required' => 'Nama aktivitas wajib diisi.',
            'langkahRows.*.aksi_detail.required' => 'Rincian aksi wajib diisi.',
            'langkahRows.*.output_diharapkan.required' => 'Output yang diharapkan wajib diisi.',
            'evaluasiRows.*.hasil_uji_ringkasan.required' => 'Ringkasan hasil uji coba wajib diisi.',
            'evaluasiRows.*.pembelajaran.required' => 'Pembelajaran (lessons learned) wajib diisi.',
            'evaluasiRows.*.rekomendasi_perbaikan.required' => 'Rekomendasi perbaikan wajib diisi.',
            'evaluasiRows.*.jenis_perbaikan.required' => 'Jenis perbaikan wajib diisi.',
            'evaluasiRows.*.penanggung_jawab.required' => 'Penanggung jawab wajib diisi.',
            'evaluasiRows.*.target_waktu.required' => 'Target waktu tindak lanjut wajib diisi.',
        ]);

        $wasCreating = ! ($this->ujiCoba && $this->ujiCoba->exists);

        $validStrategiId = null;
        if ($this->mkb_strategi_pemulihan_id) {
            $validStrategiId = MkbStrategiPemulihan::whereHas(
                'analisisDampak',
                fn ($q) => $q->where('mkb_konteks_id', $this->konteks->id)
            )->whereKey($this->mkb_strategi_pemulihan_id)->value('id');
        }

        DB::transaction(function () use ($validStrategiId) {
            $headerPayload = [
                'mkb_konteks_id' => $this->konteks->id,
                'mkb_strategi_pemulihan_id' => $validStrategiId,
                'kode_referensi' => trim($this->kode_referensi),
                'judul_skenario' => trim($this->judul_skenario),
                'daftar_insiden' => trim($this->daftar_insiden),
                'jenis_kejadian' => filled($this->jenis_kejadian) ? trim($this->jenis_kejadian) : null,
                'tujuan_uji' => filled($this->tujuan_uji) ? trim($this->tujuan_uji) : null,
                'jenis_uji' => filled($this->jenis_uji) ? trim($this->jenis_uji) : null,
                'tanggal_uji' => filled($this->tanggal_uji) ? $this->tanggal_uji : null,
                'target_rto' => filled($this->target_rto) ? trim($this->target_rto) : null,
                'kriteria_keberhasilan' => filled($this->kriteria_keberhasilan) ? trim($this->kriteria_keberhasilan) : null,
            ];

            if ($this->ujiCoba && $this->ujiCoba->exists) {
                $this->ujiCoba->update($headerPayload);
            } else {
                $this->ujiCoba = MkbUjiCoba::create($headerPayload);
            }

            // Sync Langkah (Formulir 12 Detail)
            $keptLangkahIds = [];
            foreach ($this->langkahRows as $idx => $row) {
                $lPayload = [
                    'mkb_uji_coba_id' => $this->ujiCoba->id,
                    'urutan' => $idx + 1,
                    'tujuan_langkah' => trim($row['tujuan_langkah']),
                    'waktu_target' => filled($row['waktu_target'] ?? null) ? trim($row['waktu_target']) : null,
                    'aktivitas' => trim($row['aktivitas']),
                    'aksi_detail' => trim($row['aksi_detail']),
                    'pic' => filled($row['pic'] ?? null) ? trim($row['pic']) : null,
                    'output_diharapkan' => trim($row['output_diharapkan']),
                    'waktu_aktual' => filled($row['waktu_aktual'] ?? null) ? trim($row['waktu_aktual']) : null,
                    'kondisi_aktual' => filled($row['kondisi_aktual'] ?? null) ? trim($row['kondisi_aktual']) : null,
                ];

                if (! empty($row['id'])) {
                    $lModel = MkbUjiCobaLangkah::where('mkb_uji_coba_id', $this->ujiCoba->id)
                        ->findOrFail($row['id']);
                    $lModel->update($lPayload);
                } else {
                    $lModel = MkbUjiCobaLangkah::create($lPayload);
                    $this->langkahRows[$idx]['id'] = $lModel->id;
                }
                $keptLangkahIds[] = $lModel->id;
            }

            MkbUjiCobaLangkah::where('mkb_uji_coba_id', $this->ujiCoba->id)
                ->whereNotIn('id', $keptLangkahIds)
                ->delete();

            // Sync Evaluasi (Formulir 13)
            $keptEvaluasiIds = [];
            foreach ($this->evaluasiRows as $idx => $eRow) {
                $ePayload = [
                    'mkb_uji_coba_id' => $this->ujiCoba->id,
                    'urutan' => $idx + 1,
                    'kode_referensi_uji' => trim($this->kode_referensi),
                    'hasil_uji_ringkasan' => trim($eRow['hasil_uji_ringkasan']),
                    'pembelajaran' => trim($eRow['pembelajaran']),
                    'kendala_hambatan' => filled($eRow['kendala_hambatan'] ?? null) ? trim($eRow['kendala_hambatan']) : null,
                    'rekomendasi_perbaikan' => trim($eRow['rekomendasi_perbaikan']),
                    'jenis_perbaikan' => trim($eRow['jenis_perbaikan']),
                    'penanggung_jawab' => trim($eRow['penanggung_jawab']),
                    'target_waktu' => trim($eRow['target_waktu']),
                    'status_tindak_lanjut' => $eRow['status_tindak_lanjut'],
                    'catatan' => filled($eRow['catatan'] ?? null) ? trim($eRow['catatan']) : null,
                ];

                if (! empty($eRow['id'])) {
                    $eModel = MkbEvaluasi::where('mkb_uji_coba_id', $this->ujiCoba->id)
                        ->findOrFail($eRow['id']);
                    $eModel->update($ePayload);
                } else {
                    $eModel = MkbEvaluasi::create($ePayload);
                    $this->evaluasiRows[$idx]['id'] = $eModel->id;
                }
                $keptEvaluasiIds[] = $eModel->id;
            }

            MkbEvaluasi::where('mkb_uji_coba_id', $this->ujiCoba->id)
                ->whereNotIn('id', $keptEvaluasiIds)
                ->delete();
        });

        if ($wasCreating) {
            session()->flash('notify', 'Formulir 12 (Uji Coba) & Formulir 13 (Evaluasi Pembelajaran) berhasil dibuat.');
            $this->redirect(route('mkb.uji-coba.form', [$this->konteks, $this->ujiCoba]), navigate: false);

            return;
        }

        $this->dispatch('notify', message: 'Formulir 12 (Uji Coba) & Formulir 13 (Evaluasi Pembelajaran) berhasil disimpan.', title: 'Berhasil Disimpan');
    }

    public function deleteUjiCoba(): void
    {
        $this->ensureEditable();
        if (! $this->ujiCoba || ! $this->ujiCoba->exists) {
            return;
        }

        $this->ujiCoba->delete();
        session()->flash('notify', 'Skenario uji coba berhasil dihapus.');

        $this->redirect(route('mkb.uji-coba.index', $this->konteks), navigate: false);
    }

    public function render()
    {
        $user = auth()->user();
        $availableKonteks = MkbKonteks::where('layanan_id', $this->konteks->layanan_id)
            ->orderByDesc('tahun_penilaian')
            ->get();

        $strategis = MkbStrategiPemulihan::with('analisisDampak')
            ->whereHas('analisisDampak', fn ($q) => $q->where('mkb_konteks_id', $this->konteks->id))
            ->orderBy('urutan')
            ->get();

        $selectedStrategi = $this->mkb_strategi_pemulihan_id
            ? $strategis->firstWhere('id', (int) $this->mkb_strategi_pemulihan_id)
            : null;

        return view('livewire.mkb.uji-coba.form', [
            'isEditable' => $this->konteks->isEditableByOperator() && ! $user->isAdmin(),
            'strategis' => $strategis,
            'selectedStrategi' => $selectedStrategi,
            'statusOpts' => MkbEvaluasi::STATUS_OPTIONS,
            'breadcrumb' => [
                'Manajemen Keberlangsungan' => $user->isAdmin()
                    ? route('admin.review.mkb.konteks', $this->konteks->layanan_id)
                    : route('konteks-mkb.index'),
                'Konteks '.$this->konteks->tahun_penilaian => route('konteks-mkb.form', $this->konteks),
                'Uji Coba & Evaluasi' => route('mkb.uji-coba.index', $this->konteks),
                $this->ujiCoba?->exists ? $this->kode_referensi : 'Buat Skenario Uji Coba' => null,
            ],
        ])->layout('components.layouts.app', [
            'mkbKonteks' => $this->konteks,
            'availableKonteks' => $availableKonteks,
        ]);
    }
}
