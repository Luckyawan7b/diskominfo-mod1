<?php

namespace App\Livewire\Mkb\Strategi;

use App\Models\MkbAnalisisDampak;
use App\Models\MkbKonteks;
use App\Models\MkbStrategiPemulihan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class StrategiPemulihanForm extends Component
{
    public MkbKonteks $konteks;

    /**
     * Array of strategy cards, each tied to one MkbAnalisisDampak record.
     */
    public array $cards = [];

    public function mount(MkbKonteks $konteks): void
    {
        $this->konteks = $konteks;
        $this->loadCards();
    }

    private function ensureEditable(): void
    {
        $user = auth()->user();
        if (! $user || $user->isAdmin() || ! $this->konteks->isEditableByOperator()) {
            abort(403, 'Dokumen dalam mode read-only.');
        }
    }

    public function loadCards(): void
    {
        $dampaks = $this->konteks->analisisDampak()
            ->with('strategiPemulihan')
            ->orderByRaw('CASE WHEN prioritas_pemulihan IS NULL THEN 1 ELSE 0 END')
            ->orderBy('prioritas_pemulihan')
            ->orderBy('urutan')
            ->get();

        $this->cards = $dampaks->map(function (MkbAnalisisDampak $d, int $idx) {
            $strat = $d->strategiPemulihan;

            return [
                'uid' => 'strat-'.$d->id.'-'.($strat?->id ?? 'new'),
                'dampak_id' => $d->id,
                'strategi_id' => $strat?->id,
                'urutan' => $strat?->urutan ?? ($idx + 1),
                'prioritas_pemulihan' => $d->prioritas_pemulihan ?? ($idx + 1),
                'potensi_insiden' => $d->potensi_insiden,
                'modul_terkait' => $d->modul_terkait,
                'mtpd' => $d->mtpd,
                'rto' => $d->rto,
                'rpo' => $d->rpo,
                'mbco' => $d->mbco,
                'kategori_dampak' => $d->kategori_dampak,
                'kategori_bia' => $d->kategori_keberlangsungan ?: 'BCP',
                'skenario_1' => $d->skenario_1,
                'skenario_2' => $d->skenario_2,
                'skenario_3' => $d->skenario_3,
                // Editable fields for Formulir 11:
                'jenis_kejadian' => $strat?->jenis_kejadian ?? $this->guessJenisKejadian($d),
                'kategori_pemulihan' => $strat?->kategori_pemulihan ?: ($d->kategori_keberlangsungan ?: 'BCP'),
                'metode_pemulihan' => $strat?->metode_pemulihan ?? '',
                'langkah_pemulihan' => $strat?->langkah_pemulihan ?? '',
            ];
        })->all();
    }

    private function guessJenisKejadian(MkbAnalisisDampak $d): string
    {
        $text = strtolower($d->potensi_insiden ?? '');
        if (str_contains($text, 'pusat data') || str_contains($text, 'data center')) {
            return 'Gangguan Total Pusat Data (Data Center Utama)';
        }
        if (str_contains($text, 'basis data') || str_contains($text, 'database')) {
            return 'Kegagalan / Kerusakan Basis Data (Database)';
        }
        if (str_contains($text, 'siber') || str_contains($text, 'ransomware') || str_contains($text, 'malware')) {
            return 'Insiden Keamanan Siber (Malware / Ransomware)';
        }
        if (str_contains($text, 'penyimpanan') || str_contains($text, 'storage')) {
            return 'Gangguan Media Penyimpanan Dokumen (Storage)';
        }
        if (str_contains($text, 'server')) {
            return 'Kegagalan Server Aplikasi Utama';
        }
        if (str_contains($text, 'integrasi') || str_contains($text, 'tte') || str_contains($text, 'eksternal')) {
            return 'Gangguan Layanan Integrasi Pihak Ketiga';
        }
        if (str_contains($text, 'internet') || str_contains($text, 'jaringan')) {
            return 'Gangguan Koneksi Jaringan / Internet Operasional';
        }
        if (str_contains($text, 'komputer') || str_contains($text, 'listrik') || str_contains($text, 'loket')) {
            return 'Gangguan Perangkat Kerja / Fasilitas Ruang Pelayanan';
        }

        return 'Gangguan Operasional & Teknis Layanan';
    }

    public function copyFromSkenario(int $index): void
    {
        $this->ensureEditable();
        if (! isset($this->cards[$index])) {
            return;
        }

        $card = $this->cards[$index];
        $kat = $card['kategori_pemulihan'] ?: ($card['kategori_bia'] ?: 'BCP');

        if (empty(trim($card['metode_pemulihan']))) {
            $this->cards[$index]['metode_pemulihan'] = match ($kat) {
                'DRP' => 'Pemulihan teknis pada server/database cadangan (restore backup / failover ke DRC) sesuai target RTO ('.($card['rto'] ?: '2 jam').') dan RPO ('.($card['rpo'] ?: '1 jam').'), disertai pengamanan antrean layanan.',
                'Hybrid' => 'Kombinasi isolasi/perbaikan teknis sistem (DRP) secara paralel dengan pengalihan pelayanan masyarakat ke prosedur alternatif/manual sementara (BCP).',
                default => 'Pengalihan proses penerimaan dan pemeriksaan layanan ke prosedur alternatif/manual (workaround) agar kapasitas minimum (MBCO) tetap terpenuhi selama gangguan diperbaiki.',
            };
        }

        $s1 = trim($card['skenario_1'] ?? '') ?: 'Melakukan pemeriksaan awal sumber gangguan dan menerapkan penanganan cepat pada fasilitas/sistem utama.';
        $s2 = trim($card['skenario_2'] ?? '') ?: 'Mengaktifkan mekanisme cadangan (layanan alternatif manual atau server/database cadangan) apabila gangguan belum pulih.';
        $s3 = trim($card['skenario_3'] ?? '') ?: 'Memvalidasi fungsi layanan utama setelah perbaikan selesai dan merekonsiliasi data sementara ke dalam aplikasi.';

        $this->cards[$index]['langkah_pemulihan'] = implode("\n", [
            '1. Deteksi & Pelaporan Awal: Petugas melaporkan gangguan kepada Tim Tanggap Insiden dan memverifikasi dampak pada '.($card['modul_terkait'] ?: 'layanan').'.',
            '2. Tahap Respons Cepat (Skenario 1): '.$s1,
            '3. Tahap Pengalihan / Pemulihan Cadangan (Skenario 2): '.$s2,
            '4. Pemantauan Target Waktu: Memastikan pemulihan berjalan dalam batas RTO ('.($card['rto'] ?: '-').') sebelum melewati MTPD ('.($card['mtpd'] ?: '-').').',
            '5. Tahap Normalisasi & Rekonsiliasi (Skenario 3): '.$s3,
        ]);

        $this->persistCardQuietly($index);

        $this->dispatch('notify', message: 'Kerangka metode dan langkah pemulihan berhasil disusun otomatis dari Skenario 1, 2, dan 3 (Formulir 10) dan disimpan.', title: 'Kerangka Disalin & Disimpan');
    }

    public function autoFillAllFromBia(): void
    {
        $this->ensureEditable();
        foreach (array_keys($this->cards) as $index) {
            $this->copyFromSkenario($index);
        }
        $this->dispatch('notify', message: 'Seluruh kartu strategi telah diisi otomatis dari Skenario BIA 1.1 dan disimpan.', title: 'Otomatisasi Selesai');
    }

    public function saveAndNext(): void
    {
        $user = auth()->user();
        if ($user && ! $user->isAdmin() && $this->konteks->isEditableByOperator()) {
            foreach (array_keys($this->cards) as $index) {
                $this->persistCardQuietly($index);
            }
        }

        $this->redirect(route('mkb.uji-coba.index', $this->konteks), navigate: false);
    }

    private function persistCardQuietly(int $index): void
    {
        if (! isset($this->cards[$index])) {
            return;
        }

        $card = $this->cards[$index];
        if (empty(trim($card['jenis_kejadian'] ?? '')) || empty(trim($card['metode_pemulihan'] ?? '')) || empty(trim($card['langkah_pemulihan'] ?? ''))) {
            return;
        }

        $dampak = MkbAnalisisDampak::where('mkb_konteks_id', $this->konteks->id)
            ->find($card['dampak_id']);

        if (! $dampak) {
            return;
        }

        $strategi = MkbStrategiPemulihan::updateOrCreate(
            ['mkb_analisis_dampak_id' => $dampak->id],
            [
                'urutan' => $index + 1,
                'jenis_kejadian' => trim($card['jenis_kejadian']),
                'kategori_pemulihan' => in_array($card['kategori_pemulihan'] ?? '', MkbStrategiPemulihan::KATEGORI_PEMULIHAN_OPTIONS, true)
                    ? $card['kategori_pemulihan']
                    : 'BCP',
                'metode_pemulihan' => trim($card['metode_pemulihan']),
                'langkah_pemulihan' => trim($card['langkah_pemulihan']),
            ]
        );

        $this->cards[$index]['strategi_id'] = $strategi->id;
    }

    public function saveStrategi(int $index): void
    {
        $this->ensureEditable();
        if (! isset($this->cards[$index])) {
            return;
        }

        $this->validate([
            "cards.$index.jenis_kejadian" => ['required', 'string', 'max:191'],
            "cards.$index.kategori_pemulihan" => ['required', Rule::in(MkbStrategiPemulihan::KATEGORI_PEMULIHAN_OPTIONS)],
            "cards.$index.metode_pemulihan" => ['required', 'string', 'max:4000'],
            "cards.$index.langkah_pemulihan" => ['required', 'string', 'max:15000'],
        ], [
            "cards.$index.jenis_kejadian.required" => 'Jenis kejadian wajib diisi.',
            "cards.$index.metode_pemulihan.required" => 'Metode pemulihan wajib diisi.',
            "cards.$index.langkah_pemulihan.required" => 'Langkah pemulihan wajib diisi.',
        ]);

        $card = $this->cards[$index];
        $dampak = MkbAnalisisDampak::where('mkb_konteks_id', $this->konteks->id)
            ->findOrFail($card['dampak_id']);

        $strategi = MkbStrategiPemulihan::updateOrCreate(
            ['mkb_analisis_dampak_id' => $dampak->id],
            [
                'urutan' => $index + 1,
                'jenis_kejadian' => trim($card['jenis_kejadian']),
                'kategori_pemulihan' => $card['kategori_pemulihan'],
                'metode_pemulihan' => trim($card['metode_pemulihan']),
                'langkah_pemulihan' => trim($card['langkah_pemulihan']),
            ]
        );

        $this->cards[$index]['strategi_id'] = $strategi->id;
        $this->dispatch('notify', message: 'Strategi pemulihan untuk Prioritas #'.$card['prioritas_pemulihan'].' berhasil disimpan.', title: 'Berhasil Disimpan');
    }

    public function deleteStrategi(int $index): void
    {
        $this->ensureEditable();
        if (! isset($this->cards[$index])) {
            return;
        }

        $card = $this->cards[$index];
        MkbStrategiPemulihan::where('mkb_analisis_dampak_id', $card['dampak_id'])
            ->whereHas('analisisDampak', fn ($q) => $q->where('mkb_konteks_id', $this->konteks->id))
            ->delete();

        $this->cards[$index]['strategi_id'] = null;
        $this->cards[$index]['metode_pemulihan'] = '';
        $this->cards[$index]['langkah_pemulihan'] = '';
        $this->cards[$index]['uid'] = (string) Str::ulid();

        $this->resetErrorBag();
        $this->dispatch('notify', message: 'Strategi pemulihan untuk Prioritas #'.$card['prioritas_pemulihan'].' berhasil dihapus.', title: 'Berhasil Dihapus');
    }

    public function saveAll(): void
    {
        $this->ensureEditable();

        if (empty($this->cards)) {
            return;
        }

        $this->validate([
            'cards.*.jenis_kejadian' => ['required', 'string', 'max:191'],
            'cards.*.kategori_pemulihan' => ['required', Rule::in(MkbStrategiPemulihan::KATEGORI_PEMULIHAN_OPTIONS)],
            'cards.*.metode_pemulihan' => ['required', 'string', 'max:4000'],
            'cards.*.langkah_pemulihan' => ['required', 'string', 'max:15000'],
        ], [
            'cards.*.jenis_kejadian.required' => 'Jenis kejadian wajib diisi pada seluruh kartu.',
            'cards.*.metode_pemulihan.required' => 'Metode pemulihan wajib diisi pada seluruh kartu.',
            'cards.*.langkah_pemulihan.required' => 'Langkah pemulihan wajib diisi pada seluruh kartu.',
        ]);

        DB::transaction(function () {
            foreach ($this->cards as $index => $card) {
                $dampak = MkbAnalisisDampak::where('mkb_konteks_id', $this->konteks->id)
                    ->findOrFail($card['dampak_id']);

                $strategi = MkbStrategiPemulihan::updateOrCreate(
                    ['mkb_analisis_dampak_id' => $dampak->id],
                    [
                        'urutan' => $index + 1,
                        'jenis_kejadian' => trim($card['jenis_kejadian']),
                        'kategori_pemulihan' => $card['kategori_pemulihan'],
                        'metode_pemulihan' => trim($card['metode_pemulihan']),
                        'langkah_pemulihan' => trim($card['langkah_pemulihan']),
                    ]
                );

                $this->cards[$index]['strategi_id'] = $strategi->id;
            }
        });

        $this->dispatch('notify', message: 'Seluruh Strategi & Langkah Pemulihan (Formulir 11) berhasil disimpan.', title: 'Berhasil Disimpan');
    }

    public function render()
    {
        $user = auth()->user();
        $availableKonteks = MkbKonteks::where('layanan_id', $this->konteks->layanan_id)
            ->orderByDesc('tahun_penilaian')
            ->get();

        return view('livewire.mkb.strategi.form', [
            'isEditable' => $this->konteks->isEditableByOperator() && ! $user->isAdmin(),
            'kategoriOpts' => MkbStrategiPemulihan::KATEGORI_PEMULIHAN_OPTIONS,
            'breadcrumb' => [
                'Manajemen Keberlangsungan' => $user->isAdmin()
                    ? route('admin.review.mkb.konteks', $this->konteks->layanan_id)
                    : route('konteks-mkb.index'),
                'Konteks '.$this->konteks->tahun_penilaian => route('konteks-mkb.form', $this->konteks),
                'Aspek 3: Strategi Pemulihan (Form 11)' => null,
            ],
        ])->layout('components.layouts.app', [
            'mkbKonteks' => $this->konteks,
            'availableKonteks' => $availableKonteks,
        ]);
    }
}
