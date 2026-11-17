<?php

namespace App\Livewire\Mkb\PenetapanKonteks;

use App\Models\MkbAksesTik;
use App\Models\MkbKontak;
use App\Models\MkbKonteks;
use App\Models\MkbRencanaKomunikasi;
use App\Models\MkbSumberDaya;
use App\Models\MkbTim;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
class PenetapanKonteksForm extends Component
{
    public MkbKonteks $konteks;

    public const TABS = [
        'ruang_lingkup' => 'Langkah 1: Ruang Lingkup (Form 1)',
        'tim' => 'Langkah 2: Struktur & Tim (Form 2–5)',
        'komunikasi' => 'Langkah 3: Komunikasi & Kontak (Form 6–7)',
        'sumber_daya' => 'Langkah 4: Sumber Daya & Akses (Form 8.1–8.5)',
    ];

    #[Url(as: 'tab')]
    public string $activeTab = 'ruang_lingkup';

    public string $activeTimSubTab = MkbTim::JENIS_TIM_MKB;

    public string $activeSdSubTab = MkbSumberDaya::KATEGORI_SDM;

    // ─── Tab 1: Formulir 1 (Ruang Lingkup) ───────────────────────────────────
    public string $nama_instansi = '';

    public string $id_layanan_prioritas = '';

    public string $nama_layanan_prioritas = '';

    public string $deskripsi_layanan = '';

    public string $ruang_lingkup_layanan = '';

    public string $jenis_layanan = '';

    public string $kategori_layanan = '';

    public string $pengguna_utama = '';

    public string $jumlah_pengguna = '';

    public string $target_ola = '';

    public string $keterkaitan_ekosistem_pemdi = 'Tidak';

    public string $ekosistem_pemdi = '';

    public string $deskripsi_ekosistem_pemdi = '';

    // ─── Tab 2: Formulir 2, 3, 4, 5 (Tim MKB) ────────────────────────────────
    public array $timBlocks = [
        MkbTim::JENIS_TIM_MKB => [],
        MkbTim::JENIS_TANGGAP_INSIDEN => [],
        MkbTim::JENIS_PEMULIHAN_LAYANAN => [],
        MkbTim::JENIS_OPERASIONAL => [],
    ];

    // ─── Tab 3: Formulir 6 & 7 (Komunikasi & Kontak) ─────────────────────────
    public array $komunikasiBlocks = [];

    public array $kontakBlocks = [];

    // ─── Tab 4: Formulir 8.1 s/d 8.5 (Sumber Daya & Akses TIK) ───────────────
    public array $sumberDayaBlocks = [
        MkbSumberDaya::KATEGORI_SDM => [],
        MkbSumberDaya::KATEGORI_FASILITAS_OPERASIONAL => [],
        MkbSumberDaya::KATEGORI_TIK => [],
        MkbSumberDaya::KATEGORI_EKSTERNAL_TI => [],
    ];

    public array $aksesTikBlocks = [];

    public function mount(MkbKonteks $konteks): void
    {
        $this->konteks = $konteks;

        if (! array_key_exists($this->activeTab, self::TABS)) {
            $this->activeTab = 'ruang_lingkup';
        }

        $this->loadAll();
    }

    public function setTab(string $tab): void
    {
        if (array_key_exists($tab, self::TABS)) {
            $this->autoSaveQuietly();
            $this->activeTab = $tab;
        }
    }

    public function setTimSubTab(string $subTab): void
    {
        if (array_key_exists($subTab, MkbTim::JENIS_TIM_LABELS)) {
            $this->autoSaveQuietly();
            $this->activeTimSubTab = $subTab;
        }
    }

    public function setSdSubTab(string $subTab): void
    {
        $valid = array_merge(array_keys(MkbSumberDaya::KATEGORI_LABELS), ['akses_tik']);
        if (in_array($subTab, $valid, true)) {
            $this->autoSaveQuietly();
            $this->activeSdSubTab = $subTab;
        }
    }

    public function saveAndGoToKritikalitas(): void
    {
        $this->autoSaveQuietly();
        $this->redirect(route('mkb.kritikalitas.form', $this->konteks), navigate: false);
    }

    private function autoSaveQuietly(): void
    {
        $user = auth()->user();
        if (! $user || $user->isAdmin() || ! $this->konteks->isEditableByOperator()) {
            return;
        }

        if (filled($this->nama_instansi) && filled($this->nama_layanan_prioritas)) {
            $this->konteks->update([
                'nama_instansi' => trim($this->nama_instansi),
                'id_layanan_prioritas' => filled($this->id_layanan_prioritas) ? trim($this->id_layanan_prioritas) : null,
                'nama_layanan_prioritas' => trim($this->nama_layanan_prioritas),
                'deskripsi_layanan' => filled($this->deskripsi_layanan) ? trim($this->deskripsi_layanan) : null,
                'ruang_lingkup_layanan' => filled($this->ruang_lingkup_layanan) ? trim($this->ruang_lingkup_layanan) : null,
                'jenis_layanan' => in_array($this->jenis_layanan, MkbKonteks::JENIS_LAYANAN_OPTIONS, true) ? $this->jenis_layanan : null,
                'kategori_layanan' => in_array($this->kategori_layanan, MkbKonteks::KATEGORI_LAYANAN_OPTIONS, true) ? $this->kategori_layanan : null,
                'pengguna_utama' => in_array($this->pengguna_utama, MkbKonteks::PENGGUNA_UTAMA_OPTIONS, true) ? $this->pengguna_utama : null,
                'jumlah_pengguna' => filled($this->jumlah_pengguna) ? trim($this->jumlah_pengguna) : null,
                'target_ola' => filled($this->target_ola) ? trim($this->target_ola) : null,
                'keterkaitan_ekosistem_pemdi' => in_array($this->keterkaitan_ekosistem_pemdi, ['Ya', 'Tidak'], true) ? $this->keterkaitan_ekosistem_pemdi : 'Tidak',
                'ekosistem_pemdi' => $this->keterkaitan_ekosistem_pemdi === 'Ya' && filled($this->ekosistem_pemdi) ? trim($this->ekosistem_pemdi) : null,
                'deskripsi_ekosistem_pemdi' => $this->keterkaitan_ekosistem_pemdi === 'Ya' && filled($this->deskripsi_ekosistem_pemdi) ? trim($this->deskripsi_ekosistem_pemdi) : null,
            ]);
        }

        // Persist valid Tim rows across all sub-tabs
        foreach ($this->timBlocks as $jenis => $rows) {
            foreach ($rows as $idx => $row) {
                if (empty(trim($row['nama'] ?? '')) || empty(trim($row['jabatan_tanggung_jawab'] ?? '')) || empty(trim($row['wewenang'] ?? ''))) {
                    continue;
                }
                $payload = [
                    'mkb_konteks_id' => $this->konteks->id,
                    'jenis_tim' => $jenis,
                    'urutan' => $idx + 1,
                    'nama' => trim($row['nama']),
                    'jabatan_tanggung_jawab' => trim($row['jabatan_tanggung_jawab']),
                    'wewenang' => trim($row['wewenang']),
                    'uraian_tugas' => filled($row['uraian_tugas'] ?? null) ? trim($row['uraian_tugas']) : null,
                ];
                if (! empty($row['id'])) {
                    MkbTim::where('mkb_konteks_id', $this->konteks->id)->where('id', $row['id'])->update($payload);
                } else {
                    $model = MkbTim::create($payload);
                    $this->timBlocks[$jenis][$idx]['id'] = $model->id;
                }
            }
        }

        // Persist valid Rencana Komunikasi rows
        foreach ($this->komunikasiBlocks as $idx => $row) {
            if (empty(trim($row['informasi_disampaikan'] ?? '')) || empty(trim($row['pengirim'] ?? '')) || empty(trim($row['penerima'] ?? ''))) {
                continue;
            }
            $payload = [
                'mkb_konteks_id' => $this->konteks->id,
                'urutan' => $idx + 1,
                'informasi_disampaikan' => trim($row['informasi_disampaikan']),
                'kategori_komunikasi' => trim($row['kategori_komunikasi'] ?: 'Internal'),
                'pengirim' => trim($row['pengirim']),
                'penerima' => trim($row['penerima']),
                'media_komunikasi' => trim($row['media_komunikasi'] ?: '-'),
                'waktu_frekuensi' => trim($row['waktu_frekuensi'] ?: '-'),
                'aktivitas' => trim($row['aktivitas'] ?: '-'),
                'tujuan' => trim($row['tujuan'] ?: '-'),
            ];
            if (! empty($row['id'])) {
                MkbRencanaKomunikasi::where('mkb_konteks_id', $this->konteks->id)->where('id', $row['id'])->update($payload);
            } else {
                $model = MkbRencanaKomunikasi::create($payload);
                $this->komunikasiBlocks[$idx]['id'] = $model->id;
            }
        }

        // Persist valid Kontak rows
        foreach ($this->kontakBlocks as $idx => $row) {
            if (empty(trim($row['nama'] ?? '')) || empty(trim($row['jabatan'] ?? '')) || empty(trim($row['organisasi'] ?? ''))) {
                continue;
            }
            $payload = [
                'mkb_konteks_id' => $this->konteks->id,
                'jenis_kontak' => in_array($row['jenis_kontak'] ?? '', ['internal', 'eksternal'], true) ? $row['jenis_kontak'] : 'internal',
                'urutan' => $idx + 1,
                'nama' => trim($row['nama']),
                'jabatan' => trim($row['jabatan']),
                'organisasi' => trim($row['organisasi']),
                'alamat' => filled($row['alamat'] ?? null) ? trim($row['alamat']) : null,
                'telepon' => filled($row['telepon'] ?? null) ? trim($row['telepon']) : null,
                'email' => filled($row['email'] ?? null) ? trim($row['email']) : null,
            ];
            if (! empty($row['id'])) {
                MkbKontak::where('mkb_konteks_id', $this->konteks->id)->where('id', $row['id'])->update($payload);
            } else {
                $model = MkbKontak::create($payload);
                $this->kontakBlocks[$idx]['id'] = $model->id;
            }
        }

        // Persist valid Sumber Daya rows across all categories
        foreach ($this->sumberDayaBlocks as $kategori => $rows) {
            foreach ($rows as $idx => $row) {
                if (empty(trim($row['nama_sumber_daya'] ?? '')) || empty(trim($row['kuantitas'] ?? '')) || empty(trim($row['sumber_penyedia'] ?? ''))) {
                    continue;
                }
                $payload = [
                    'mkb_konteks_id' => $this->konteks->id,
                    'kategori' => $kategori,
                    'urutan' => $idx + 1,
                    'nama_sumber_daya' => trim($row['nama_sumber_daya']),
                    'kuantitas' => trim($row['kuantitas']),
                    'sumber_penyedia' => trim($row['sumber_penyedia']),
                    'strategi_mitigasi' => filled($row['strategi_mitigasi'] ?? null) ? trim($row['strategi_mitigasi']) : null,
                ];
                if (! empty($row['id'])) {
                    MkbSumberDaya::where('mkb_konteks_id', $this->konteks->id)->where('id', $row['id'])->update($payload);
                } else {
                    $model = MkbSumberDaya::create($payload);
                    $this->sumberDayaBlocks[$kategori][$idx]['id'] = $model->id;
                }
            }
        }

        // Persist valid Akses TIK rows
        foreach ($this->aksesTikBlocks as $idx => $row) {
            if (empty(trim($row['sistem_tik'] ?? '')) || empty(trim($row['tipe_akses'] ?? ''))) {
                continue;
            }
            $payload = [
                'mkb_konteks_id' => $this->konteks->id,
                'urutan' => $idx + 1,
                'sistem_tik' => trim($row['sistem_tik']),
                'tipe_akses' => trim($row['tipe_akses']),
                'komentar' => filled($row['komentar'] ?? null) ? trim($row['komentar']) : null,
            ];
            if (! empty($row['id'])) {
                MkbAksesTik::where('mkb_konteks_id', $this->konteks->id)->where('id', $row['id'])->update($payload);
            } else {
                $model = MkbAksesTik::create($payload);
                $this->aksesTikBlocks[$idx]['id'] = $model->id;
            }
        }
    }

    private function ensureEditable(): void
    {
        $user = auth()->user();
        if (! $user || $user->isAdmin() || ! $this->konteks->isEditableByOperator()) {
            abort(403, 'Dokumen dalam mode read-only.');
        }
    }

    public function loadAll(): void
    {
        $k = $this->konteks->fresh();

        $this->nama_instansi = $k->nama_instansi ?? '';
        $this->id_layanan_prioritas = $k->id_layanan_prioritas ?? '';
        $this->nama_layanan_prioritas = $k->nama_layanan_prioritas ?? '';
        $this->deskripsi_layanan = $k->deskripsi_layanan ?? '';
        $this->ruang_lingkup_layanan = $k->ruang_lingkup_layanan ?? '';
        $this->jenis_layanan = $k->jenis_layanan ?? '';
        $this->kategori_layanan = $k->kategori_layanan ?? '';
        $this->pengguna_utama = $k->pengguna_utama ?? '';
        $this->jumlah_pengguna = $k->jumlah_pengguna ?? '';
        $this->target_ola = $k->target_ola ?? '';
        $this->keterkaitan_ekosistem_pemdi = $k->keterkaitan_ekosistem_pemdi ?: 'Tidak';
        $this->ekosistem_pemdi = $k->ekosistem_pemdi ?? '';
        $this->deskripsi_ekosistem_pemdi = $k->deskripsi_ekosistem_pemdi ?? '';

        // Load Tim (Form 2–5)
        foreach (array_keys(MkbTim::JENIS_TIM_LABELS) as $jenis) {
            $this->timBlocks[$jenis] = $k->tim()
                ->where('jenis_tim', $jenis)
                ->get()
                ->map(fn (MkbTim $t) => [
                    'id' => $t->id,
                    'uid' => 'tim-'.$t->id,
                    'nama' => $t->nama,
                    'jabatan_tanggung_jawab' => $t->jabatan_tanggung_jawab,
                    'wewenang' => $t->wewenang,
                    'uraian_tugas' => $t->uraian_tugas ?? '',
                ])->all();
        }

        // Load Rencana Komunikasi (Form 6)
        $this->komunikasiBlocks = $k->rencanaKomunikasi()
            ->get()
            ->map(fn (MkbRencanaKomunikasi $r) => [
                'id' => $r->id,
                'uid' => 'kom-'.$r->id,
                'informasi_disampaikan' => $r->informasi_disampaikan,
                'kategori_komunikasi' => $r->kategori_komunikasi,
                'pengirim' => $r->pengirim,
                'penerima' => $r->penerima,
                'media_komunikasi' => $r->media_komunikasi,
                'waktu_frekuensi' => $r->waktu_frekuensi,
                'aktivitas' => $r->aktivitas,
                'tujuan' => $r->tujuan,
            ])->all();

        // Load Kontak (Form 7)
        $this->kontakBlocks = $k->kontak()
            ->get()
            ->map(fn (MkbKontak $c) => [
                'id' => $c->id,
                'uid' => 'kontak-'.$c->id,
                'jenis_kontak' => $c->jenis_kontak,
                'nama' => $c->nama,
                'jabatan' => $c->jabatan,
                'organisasi' => $c->organisasi,
                'alamat' => $c->alamat ?? '',
                'telepon' => $c->telepon ?? '',
                'email' => $c->email ?? '',
            ])->all();

        // Load Sumber Daya (Form 8.1, 8.2, 8.3, 8.5)
        foreach (array_keys(MkbSumberDaya::KATEGORI_LABELS) as $kat) {
            $this->sumberDayaBlocks[$kat] = $k->sumberDaya()
                ->where('kategori', $kat)
                ->get()
                ->map(fn (MkbSumberDaya $s) => [
                    'id' => $s->id,
                    'uid' => 'sd-'.$s->id,
                    'nama_sumber_daya' => $s->nama_sumber_daya,
                    'kuantitas' => $s->kuantitas,
                    'sumber_penyedia' => $s->sumber_penyedia,
                    'strategi_mitigasi' => $s->strategi_mitigasi ?? '',
                ])->all();
        }

        // Load Akses TIK (Form 8.4)
        $this->aksesTikBlocks = $k->aksesTik()
            ->get()
            ->map(fn (MkbAksesTik $a) => [
                'id' => $a->id,
                'uid' => 'akses-'.$a->id,
                'sistem_tik' => $a->sistem_tik,
                'tipe_akses' => $a->tipe_akses,
                'komentar' => $a->komentar ?? '',
            ])->all();
    }

    // ─── Aksi Tab 1: Ruang Lingkup (Form 1) ──────────────────────────────────

    public function prefillDariLayanan(): void
    {
        $this->ensureEditable();
        $layanan = $this->konteks->layanan;
        if (! $layanan) {
            return;
        }

        $prevKonteks = MkbKonteks::where('layanan_id', $layanan->id)
            ->where('id', '!=', $this->konteks->id)
            ->orderByDesc('tahun_penilaian')
            ->first();

        $this->nama_instansi = $this->nama_instansi ?: ($layanan->creator?->nama_dinas ?: ($layanan->unit_pelaksana ?: ''));
        $this->nama_layanan_prioritas = $layanan->nama_layanan ?? $this->nama_layanan_prioritas;
        $this->deskripsi_layanan = $layanan->deskripsi_layanan ?: $this->deskripsi_layanan;
        $this->ruang_lingkup_layanan = $this->ruang_lingkup_layanan ?: ($prevKonteks?->ruang_lingkup_layanan ?? '');
        $this->jumlah_pengguna = $this->jumlah_pengguna ?: ($prevKonteks?->jumlah_pengguna ?? '');
        $this->target_ola = $this->target_ola ?: ($prevKonteks?->target_ola ?? '');
        $this->keterkaitan_ekosistem_pemdi = $layanan->interoperabilitas ? 'Ya' : ($prevKonteks?->keterkaitan_ekosistem_pemdi ?: 'Tidak');
        if ($this->keterkaitan_ekosistem_pemdi === 'Ya') {
            $this->ekosistem_pemdi = $this->ekosistem_pemdi ?: ($prevKonteks?->ekosistem_pemdi ?? '');
            if (empty($this->deskripsi_ekosistem_pemdi)) {
                $this->deskripsi_ekosistem_pemdi = $layanan->tujuan_integrasi ?: ($prevKonteks?->deskripsi_ekosistem_pemdi ?? '');
            }
        }

        $this->autoSaveQuietly();

        $this->dispatch('notify', message: 'Data berhasil disinkronkan dari profil Layanan utama dan disimpan.', title: 'Sinkronisasi Berhasil');
    }

    public function saveRuangLingkup(): void
    {
        $this->ensureEditable();

        $this->validate([
            'nama_instansi' => ['required', 'string', 'max:191'],
            'id_layanan_prioritas' => ['nullable', 'string', 'max:100'],
            'nama_layanan_prioritas' => ['required', 'string', 'max:191'],
            'deskripsi_layanan' => ['nullable', 'string', 'max:4000'],
            'ruang_lingkup_layanan' => ['nullable', 'string', 'max:4000'],
            'jenis_layanan' => ['nullable', Rule::in(MkbKonteks::JENIS_LAYANAN_OPTIONS)],
            'kategori_layanan' => ['nullable', Rule::in(MkbKonteks::KATEGORI_LAYANAN_OPTIONS)],
            'pengguna_utama' => ['nullable', Rule::in(MkbKonteks::PENGGUNA_UTAMA_OPTIONS)],
            'jumlah_pengguna' => ['nullable', 'string', 'max:191'],
            'target_ola' => ['nullable', 'string', 'max:4000'],
            'keterkaitan_ekosistem_pemdi' => ['required', Rule::in(['Ya', 'Tidak'])],
            'ekosistem_pemdi' => ['nullable', 'string', 'max:191'],
            'deskripsi_ekosistem_pemdi' => ['nullable', 'string', 'max:4000'],
        ], [
            'nama_instansi.required' => 'Nama Perangkat Daerah / Instansi wajib diisi.',
            'nama_layanan_prioritas.required' => 'Nama Layanan Prioritas wajib diisi.',
        ]);

        $this->konteks->update([
            'nama_instansi' => trim($this->nama_instansi),
            'id_layanan_prioritas' => filled($this->id_layanan_prioritas) ? trim($this->id_layanan_prioritas) : null,
            'nama_layanan_prioritas' => trim($this->nama_layanan_prioritas),
            'deskripsi_layanan' => filled($this->deskripsi_layanan) ? trim($this->deskripsi_layanan) : null,
            'ruang_lingkup_layanan' => filled($this->ruang_lingkup_layanan) ? trim($this->ruang_lingkup_layanan) : null,
            'jenis_layanan' => filled($this->jenis_layanan) ? $this->jenis_layanan : null,
            'kategori_layanan' => filled($this->kategori_layanan) ? $this->kategori_layanan : null,
            'pengguna_utama' => filled($this->pengguna_utama) ? $this->pengguna_utama : null,
            'jumlah_pengguna' => filled($this->jumlah_pengguna) ? trim($this->jumlah_pengguna) : null,
            'target_ola' => filled($this->target_ola) ? trim($this->target_ola) : null,
            'keterkaitan_ekosistem_pemdi' => $this->keterkaitan_ekosistem_pemdi,
            'ekosistem_pemdi' => $this->keterkaitan_ekosistem_pemdi === 'Ya' && filled($this->ekosistem_pemdi) ? trim($this->ekosistem_pemdi) : null,
            'deskripsi_ekosistem_pemdi' => $this->keterkaitan_ekosistem_pemdi === 'Ya' && filled($this->deskripsi_ekosistem_pemdi) ? trim($this->deskripsi_ekosistem_pemdi) : null,
        ]);

        $this->dispatch('notify', message: 'Formulir 1 (Penetapan Ruang Lingkup) berhasil disimpan.', title: 'Berhasil Disimpan');
    }

    // ─── Aksi Tab 2: Struktur & Tim (Form 2, 3, 4, 5) ────────────────────────

    public function addTimRow(string $jenis): void
    {
        $this->ensureEditable();
        if (! array_key_exists($jenis, $this->timBlocks)) {
            return;
        }

        $this->timBlocks[$jenis][] = [
            'id' => null,
            'uid' => (string) Str::ulid(),
            'nama' => '',
            'jabatan_tanggung_jawab' => '',
            'wewenang' => $jenis === MkbTim::JENIS_TIM_MKB ? MkbTim::WEWENANG_TIM_MKB_OPTIONS[0] : '',
            'uraian_tugas' => '',
        ];
    }

    public function removeTimRow(string $jenis, int $index): void
    {
        $this->ensureEditable();
        if (! isset($this->timBlocks[$jenis][$index])) {
            return;
        }

        $row = $this->timBlocks[$jenis][$index];
        if (! empty($row['id'])) {
            MkbTim::where('mkb_konteks_id', $this->konteks->id)
                ->where('jenis_tim', $jenis)
                ->where('id', $row['id'])
                ->delete();
        }

        unset($this->timBlocks[$jenis][$index]);
        $this->timBlocks[$jenis] = array_values($this->timBlocks[$jenis]);

        foreach ($this->timBlocks[$jenis] as $idx => $item) {
            if (! empty($item['id'])) {
                MkbTim::where('mkb_konteks_id', $this->konteks->id)
                    ->where('id', $item['id'])
                    ->update(['urutan' => $idx + 1]);
            }
        }

        $this->resetErrorBag();
        $this->dispatch('notify', message: 'Baris anggota tim berhasil dihapus.', title: 'Berhasil Dihapus');
    }

    public function loadTemplateTim(string $jenis): void
    {
        $this->ensureEditable();
        $instansi = $this->nama_instansi ?: 'Perangkat Daerah';
        $layananNama = $this->nama_layanan_prioritas ?: 'Layanan Digital';

        $templates = match ($jenis) {
            MkbTim::JENIS_TIM_MKB => [
                [
                    'nama' => 'Bapak/Ibu [Nama Sekretaris Daerah] — Sekretaris Daerah',
                    'wewenang' => 'Sekretaris Daerah',
                    'jabatan_tanggung_jawab' => 'Pengarah dan Ketua Tim Manajemen Keberlangsungan Pemerintah Daerah',
                    'uraian_tugas' => 'Memberikan arahan strategis dalam penerapan MKB; menyetujui kebijakan, sasaran, dan prioritas pemulihan layanan; serta menetapkan atau menyetujui aktivasi dan penghentian BCP apabila gangguan berdampak lintas perangkat daerah.',
                ],
                [
                    'nama' => 'Bapak/Ibu [Nama Kepala Bappeda] — Kepala Bappeda',
                    'wewenang' => 'Fungsi Perencanaan',
                    'jabatan_tanggung_jawab' => 'Koordinator perencanaan program dan penganggaran keberlangsungan',
                    'uraian_tugas' => 'Memastikan kebutuhan MKB dimasukkan ke dalam dokumen perencanaan daerah (Renstra, Renja, RKPD) dan rencana penganggaran.',
                ],
                [
                    'nama' => 'Bapak/Ibu [Nama Kabag Organisasi] — Kepala Bagian Organisasi Setda',
                    'wewenang' => 'Fungsi Organisasi dan Tata Laksana',
                    'jabatan_tanggung_jawab' => 'Koordinator tata kelola, proses bisnis, dan prosedur keberlangsungan',
                    'uraian_tugas' => 'Memastikan pembagian peran, kewenangan, jalur eskalasi, serta menyusun dan menyelaraskan SOP kondisi normal dan SOP kondisi darurat.',
                ],
                [
                    'nama' => 'Bapak/Ibu [Nama Kepala BKPSDM] — Kepala BKPSDM',
                    'wewenang' => 'Fungsi SDM',
                    'jabatan_tanggung_jawab' => 'Koordinator kesiapan dan keberlangsungan sumber daya manusia',
                    'uraian_tugas' => 'Menetapkan personel utama dan personel pengganti untuk setiap fungsi kritis serta memastikan daftar kontak darurat tersedia.',
                ],
                [
                    'nama' => 'Bapak/Ibu [Nama Kepala Dinas Kominfo] — Kepala Dinas Komunikasi dan Informatika',
                    'wewenang' => 'Fungsi Teknologi, Informasi dan Komunikasi',
                    'jabatan_tanggung_jawab' => 'Penanggung jawab strategis keberlangsungan teknologi informasi dan komunikasi',
                    'uraian_tugas' => 'Menjamin kesiapan infrastruktur TIK, pusat data, jaringan, keamanan informasi, pencadangan data, dan lokasi pemulihan (DRC).',
                ],
                [
                    'nama' => 'Bapak/Ibu [Nama Kabid Aptika / SPBE] — Kepala Bidang Aplikasi Informatika',
                    'wewenang' => 'Fungsi Pengelola Layanan Digital',
                    'jabatan_tanggung_jawab' => 'Koordinator operasional pemulihan sistem dan pelaksana DRP',
                    'uraian_tugas' => 'Melakukan pemantauan ketersediaan aplikasi, menerima laporan insiden, mengaktifkan prosedur DRP, dan memulihkan aplikasi/database sesuai RTO & RPO.',
                ],
                [
                    'nama' => 'Bapak/Ibu [Nama Kepala '.$instansi.'] — Kepala '.$instansi,
                    'wewenang' => 'Fungsi Pemilik Layanan',
                    'jabatan_tanggung_jawab' => 'Pemilik layanan dan penanggung jawab BCP/DRP pada '.$layananNama,
                    'uraian_tugas' => 'Menetapkan kebutuhan keberlangsungan layanan melalui BIA, mengaktifkan mekanisme pelayanan alternatif saat gangguan, dan memvalidasi layanan setelah pulih.',
                ],
                [
                    'nama' => 'Bapak/Ibu [Nama Inspektur Daerah] — Inspektur Daerah',
                    'wewenang' => 'Fungsi Pengawasan Internal',
                    'jabatan_tanggung_jawab' => 'Penanggung jawab pengawasan dan pemberian assurance atas penerapan MKB',
                    'uraian_tugas' => 'Melakukan reviu dan evaluasi terhadap kecukupan tata kelola MKB serta pelaksanaan pengujian dan simulasi BCP/DRP.',
                ],
            ],
            MkbTim::JENIS_TANGGAP_INSIDEN => [
                [
                    'nama' => 'Bapak/Ibu [Nama Kepala '.$instansi.']',
                    'jabatan_tanggung_jawab' => 'Ketua Pelaksana Tanggap Insiden',
                    'wewenang' => 'Menetapkan status insiden, memimpin respons darurat, dan mengaktifkan BCP layanan sesuai kewenangan.',
                    'uraian_tugas' => 'Menerima dan memvalidasi laporan insiden, menilai dampak terhadap pelayanan masyarakat, menetapkan prioritas penanganan, dan mengoordinasikan tim.',
                ],
                [
                    'nama' => 'Bapak/Ibu [Nama Kabid / Koordinator Layanan]',
                    'jabatan_tanggung_jawab' => 'Koordinator Keberlangsungan Pelayanan',
                    'wewenang' => 'Menentukan jenis layanan yang diprioritaskan dan mengaktifkan pelayanan alternatif.',
                    'uraian_tugas' => 'Menjalankan tingkat pelayanan minimum sesuai MBCO, mengaktifkan loket/formulir alternatif, dan memberikan informasi kepada pengguna layanan.',
                ],
                [
                    'nama' => 'Bapak/Ibu [Nama Koordinator TIK / SPBE]',
                    'jabatan_tanggung_jawab' => 'Koordinator Tanggap Insiden TIK',
                    'wewenang' => 'Mengendalikan penanganan teknis aplikasi, server, basis data, jaringan, serta mengisolasi komponen terdampak.',
                    'uraian_tugas' => 'Memverifikasi sumber gangguan TIK, menentukan tingkat keparahan teknis, dan mengoordinasikan administrator sistem.',
                ],
            ],
            MkbTim::JENIS_PEMULIHAN_LAYANAN => [
                [
                    'nama' => 'Bapak/Ibu [Nama Pranata Komputer / Pengelola Aplikasi]',
                    'jabatan_tanggung_jawab' => 'Administrator Aplikasi Layanan Digital',
                    'wewenang' => 'Mengakses konfigurasi aplikasi, menjalankan ulang layanan aplikasi, dan memperbaiki konfigurasi.',
                    'uraian_tugas' => 'Memeriksa log kesalahan, memulihkan konfigurasi aplikasi, serta menguji fungsi utama layanan sebelum dibuka kembali.',
                ],
                [
                    'nama' => 'Bapak/Ibu [Nama Pengelola Basis Data / DBA]',
                    'jabatan_tanggung_jawab' => 'Administrator Basis Data (Database)',
                    'wewenang' => 'Mengakses basis data, melakukan pencadangan (backup), pemulihan (restore), dan validasi data.',
                    'uraian_tugas' => 'Memeriksa integritas basis data, menentukan titik pemulihan berdasarkan RPO, dan memulihkan data dari cadangan.',
                ],
                [
                    'nama' => 'Bapak/Ibu [Nama Administrator Server & Jaringan Diskominfo]',
                    'jabatan_tanggung_jawab' => 'Administrator Server, Infrastruktur & Jaringan',
                    'wewenang' => 'Mengakses server, mesin virtual, firewall, DNS, dan mengaktifkan infrastruktur cadangan (DRC).',
                    'uraian_tugas' => 'Memulihkan server atau mesin virtual, menjalankan failover ke lokasi cadangan, dan memastikan konektivitas jaringan aman.',
                ],
            ],
            MkbTim::JENIS_OPERASIONAL => [
                [
                    'nama' => 'Bapak/Ibu [Nama Koordinator Pelayanan / Front Office]',
                    'jabatan_tanggung_jawab' => 'Koordinator Penerimaan Permohonan & Pelayanan Pengguna',
                    'wewenang' => 'Mengalihkan penerimaan layanan ke loket, formulir sementara, atau kanal alternatif.',
                    'uraian_tugas' => 'Menerima dan mencatat permohonan melalui formulir manual/sementara, memberikan tanda terima, dan mengatur antrean prioritas.',
                ],
                [
                    'nama' => 'Bapak/Ibu [Nama Petugas Verifikator / Back Office]',
                    'jabatan_tanggung_jawab' => 'Pelaksana Verifikasi & Pemrosesan Layanan Sementara',
                    'wewenang' => 'Melaksanakan pemeriksaan berkas secara manual atau melalui sarana alternatif.',
                    'uraian_tugas' => 'Memeriksa kelengkapan dokumen permohonan dan mencatat hasil verifikasi pada lembar kerja sementara selama sistem utama terganggu.',
                ],
                [
                    'nama' => 'Bapak/Ibu [Nama Petugas Administrasi & Pengelola Data]',
                    'jabatan_tanggung_jawab' => 'Pelaksana Pencatatan & Rekonsiliasi Data',
                    'wewenang' => 'Mengelola register sementara dan melakukan pemasukan ulang data setelah aplikasi pulih.',
                    'uraian_tugas' => 'Mencatat seluruh transaksi selama gangguan dan memasukkan kembali (rekonsiliasi) data manual ke aplikasi setelah sistem kembali normal.',
                ],
            ],
            default => [],
        };

        foreach ($templates as $tpl) {
            $this->timBlocks[$jenis][] = array_merge(['id' => null, 'uid' => (string) Str::ulid()], $tpl);
        }

        $this->autoSaveQuietly();

        $this->dispatch('notify', message: 'Contoh struktur tim berhasil dimuat dan disimpan.', title: 'Template Dimuat');
    }

    public function saveTim(string $jenis): void
    {
        $this->ensureEditable();
        if (! array_key_exists($jenis, $this->timBlocks)) {
            return;
        }

        $this->validate([
            "timBlocks.$jenis.*.nama" => ['required', 'string', 'max:191'],
            "timBlocks.$jenis.*.jabatan_tanggung_jawab" => ['required', 'string', 'max:191'],
            "timBlocks.$jenis.*.wewenang" => ['required', 'string', 'max:4000'],
            "timBlocks.$jenis.*.uraian_tugas" => ['nullable', 'string', 'max:4000'],
        ], [
            "timBlocks.$jenis.*.nama.required" => 'Nama pejabat/personel wajib diisi.',
            "timBlocks.$jenis.*.jabatan_tanggung_jawab.required" => 'Jabatan / Tanggung Jawab wajib diisi.',
            "timBlocks.$jenis.*.wewenang.required" => 'Wewenang wajib diisi.',
        ]);

        DB::transaction(function () use ($jenis) {
            $keptIds = [];
            foreach ($this->timBlocks[$jenis] as $idx => $row) {
                $payload = [
                    'mkb_konteks_id' => $this->konteks->id,
                    'jenis_tim' => $jenis,
                    'urutan' => $idx + 1,
                    'nama' => trim($row['nama']),
                    'jabatan_tanggung_jawab' => trim($row['jabatan_tanggung_jawab']),
                    'wewenang' => trim($row['wewenang']),
                    'uraian_tugas' => filled($row['uraian_tugas'] ?? null) ? trim($row['uraian_tugas']) : null,
                ];

                if (! empty($row['id'])) {
                    $model = MkbTim::where('mkb_konteks_id', $this->konteks->id)
                        ->where('jenis_tim', $jenis)
                        ->findOrFail($row['id']);
                    $model->update($payload);
                } else {
                    $model = MkbTim::create($payload);
                    $this->timBlocks[$jenis][$idx]['id'] = $model->id;
                }
                $keptIds[] = $model->id;
            }

            MkbTim::where('mkb_konteks_id', $this->konteks->id)
                ->where('jenis_tim', $jenis)
                ->whereNotIn('id', $keptIds)
                ->delete();
        });

        $label = MkbTim::JENIS_TIM_LABELS[$jenis] ?? 'Tim';
        $this->dispatch('notify', message: $label.' berhasil disimpan.', title: 'Berhasil Disimpan');
    }

    // ─── Aksi Tab 3: Komunikasi & Kontak (Form 6 & 7) ────────────────────────

    public function addKomunikasiRow(): void
    {
        $this->ensureEditable();
        $this->komunikasiBlocks[] = [
            'id' => null,
            'uid' => (string) Str::ulid(),
            'informasi_disampaikan' => '',
            'kategori_komunikasi' => 'Internal',
            'pengirim' => '',
            'penerima' => '',
            'media_komunikasi' => '',
            'waktu_frekuensi' => '',
            'aktivitas' => '',
            'tujuan' => '',
        ];
    }

    public function removeKomunikasiRow(int $index): void
    {
        $this->ensureEditable();
        if (! isset($this->komunikasiBlocks[$index])) {
            return;
        }

        $row = $this->komunikasiBlocks[$index];
        if (! empty($row['id'])) {
            MkbRencanaKomunikasi::where('mkb_konteks_id', $this->konteks->id)
                ->where('id', $row['id'])
                ->delete();
        }

        unset($this->komunikasiBlocks[$index]);
        $this->komunikasiBlocks = array_values($this->komunikasiBlocks);

        foreach ($this->komunikasiBlocks as $idx => $item) {
            if (! empty($item['id'])) {
                MkbRencanaKomunikasi::where('mkb_konteks_id', $this->konteks->id)
                    ->where('id', $item['id'])
                    ->update(['urutan' => $idx + 1]);
            }
        }

        $this->resetErrorBag();
        $this->dispatch('notify', message: 'Baris rencana komunikasi berhasil dihapus.', title: 'Berhasil Dihapus');
    }

    public function loadTemplateKomunikasi(): void
    {
        $this->ensureEditable();
        $templates = [
            [
                'informasi_disampaikan' => 'Informasi awal tentang gangguan dan layanan yang terdampak',
                'kategori_komunikasi' => 'Internal',
                'pengirim' => 'Petugas yang menemukan gangguan',
                'penerima' => 'Kepala Perangkat Daerah dan Tim Tanggap Insiden',
                'media_komunikasi' => 'Telepon atau grup pesan resmi (WhatsApp)',
                'waktu_frekuensi' => 'Segera setelah gangguan ditemukan (maks. 15 menit)',
                'aktivitas' => 'Melaporkan gangguan',
                'tujuan' => 'Agar gangguan segera diperiksa dan ditangani',
            ],
            [
                'informasi_disampaikan' => 'Perintah menjalankan layanan sementara atau manual (BCP)',
                'kategori_komunikasi' => 'Internal',
                'pengirim' => 'Koordinator Operasional',
                'penerima' => 'Petugas pelayanan, verifikator, dan petugas administrasi',
                'media_komunikasi' => 'Briefing singkat atau grup pesan resmi',
                'waktu_frekuensi' => 'Segera setelah BCP diaktifkan',
                'aktivitas' => 'Menjalankan layanan alternatif',
                'tujuan' => 'Agar pelayanan kepada masyarakat tetap berjalan selama sistem diperbaiki',
            ],
            [
                'informasi_disampaikan' => 'Informasi gangguan teknis dan permintaan bantuan pemulihan',
                'kategori_komunikasi' => 'Eksternal',
                'pengirim' => 'Pengelola Aplikasi',
                'penerima' => 'Dinas Kominfo, pengembang aplikasi, atau penyedia layanan cloud/ISP',
                'media_komunikasi' => 'Telepon, tiket pengaduan, atau email resmi',
                'waktu_frekuensi' => 'Segera setelah gangguan teknis diketahui',
                'aktivitas' => 'Meminta bantuan teknis',
                'tujuan' => 'Mempercepat pemulihan sistem dan infrastruktur',
            ],
            [
                'informasi_disampaikan' => 'Pengumuman gangguan, layanan yang terdampak, dan cara mendapatkan layanan sementara',
                'kategori_komunikasi' => 'Publik',
                'pengirim' => 'Kepala Perangkat Daerah / PPID / Petugas Informasi',
                'penerima' => 'Masyarakat dan pengguna layanan',
                'media_komunikasi' => 'Website resmi, media sosial, helpdesk, atau papan pengumuman loket',
                'waktu_frekuensi' => 'Setelah informasi dipastikan benar, diperbarui tiap 2 jam',
                'aktivitas' => 'Mengumumkan gangguan layanan & kanal alternatif',
                'tujuan' => 'Agar masyarakat mengetahui kondisi layanan dan cara mengakses layanan sementara',
            ],
            [
                'informasi_disampaikan' => 'Pemberitahuan bahwa layanan online telah kembali normal',
                'kategori_komunikasi' => 'Publik',
                'pengirim' => 'Kepala Perangkat Daerah / PPID',
                'penerima' => 'Masyarakat, pengguna layanan, dan OPD terkait',
                'media_komunikasi' => 'Website resmi, media sosial, dan helpdesk',
                'waktu_frekuensi' => 'Segera setelah sistem teruji stabil dan dinyatakan normal',
                'aktivitas' => 'Mengumumkan pemulihan penuh',
                'tujuan' => 'Memberikan kepastian bahwa layanan sudah dapat digunakan seperti biasa',
            ],
        ];

        foreach ($templates as $tpl) {
            $this->komunikasiBlocks[] = array_merge(['id' => null, 'uid' => (string) Str::ulid()], $tpl);
        }

        $this->autoSaveQuietly();

        $this->dispatch('notify', message: 'Contoh rencana komunikasi darurat berhasil dimuat dan disimpan.', title: 'Template Dimuat');
    }

    public function saveKomunikasi(): void
    {
        $this->ensureEditable();

        $this->validate([
            'komunikasiBlocks.*.informasi_disampaikan' => ['required', 'string', 'max:4000'],
            'komunikasiBlocks.*.kategori_komunikasi' => ['required', 'string', 'max:50'],
            'komunikasiBlocks.*.pengirim' => ['required', 'string', 'max:191'],
            'komunikasiBlocks.*.penerima' => ['required', 'string', 'max:191'],
            'komunikasiBlocks.*.media_komunikasi' => ['required', 'string', 'max:191'],
            'komunikasiBlocks.*.waktu_frekuensi' => ['required', 'string', 'max:191'],
            'komunikasiBlocks.*.aktivitas' => ['required', 'string', 'max:191'],
            'komunikasiBlocks.*.tujuan' => ['required', 'string', 'max:4000'],
        ], [
            'komunikasiBlocks.*.informasi_disampaikan.required' => 'Informasi yang disampaikan wajib diisi.',
            'komunikasiBlocks.*.pengirim.required' => 'Pihak pengirim wajib diisi.',
            'komunikasiBlocks.*.penerima.required' => 'Pihak penerima wajib diisi.',
            'komunikasiBlocks.*.media_komunikasi.required' => 'Media komunikasi wajib diisi.',
            'komunikasiBlocks.*.waktu_frekuensi.required' => 'Waktu/frekuensi wajib diisi.',
            'komunikasiBlocks.*.aktivitas.required' => 'Aktivitas wajib diisi.',
            'komunikasiBlocks.*.tujuan.required' => 'Tujuan komunikasi wajib diisi.',
        ]);

        DB::transaction(function () {
            $keptIds = [];
            foreach ($this->komunikasiBlocks as $idx => $row) {
                $payload = [
                    'mkb_konteks_id' => $this->konteks->id,
                    'urutan' => $idx + 1,
                    'informasi_disampaikan' => trim($row['informasi_disampaikan']),
                    'kategori_komunikasi' => trim($row['kategori_komunikasi']),
                    'pengirim' => trim($row['pengirim']),
                    'penerima' => trim($row['penerima']),
                    'media_komunikasi' => trim($row['media_komunikasi']),
                    'waktu_frekuensi' => trim($row['waktu_frekuensi']),
                    'aktivitas' => trim($row['aktivitas']),
                    'tujuan' => trim($row['tujuan']),
                ];

                if (! empty($row['id'])) {
                    $model = MkbRencanaKomunikasi::where('mkb_konteks_id', $this->konteks->id)
                        ->findOrFail($row['id']);
                    $model->update($payload);
                } else {
                    $model = MkbRencanaKomunikasi::create($payload);
                    $this->komunikasiBlocks[$idx]['id'] = $model->id;
                }
                $keptIds[] = $model->id;
            }

            MkbRencanaKomunikasi::where('mkb_konteks_id', $this->konteks->id)
                ->whereNotIn('id', $keptIds)
                ->delete();
        });

        $this->dispatch('notify', message: 'Formulir 6 (Rencana Komunikasi) berhasil disimpan.', title: 'Berhasil Disimpan');
    }

    public function addKontakRow(string $jenis = 'internal'): void
    {
        $this->ensureEditable();
        $this->kontakBlocks[] = [
            'id' => null,
            'uid' => (string) Str::ulid(),
            'jenis_kontak' => in_array($jenis, ['internal', 'eksternal'], true) ? $jenis : 'internal',
            'nama' => '',
            'jabatan' => '',
            'organisasi' => $jenis === 'internal' ? ($this->nama_instansi ?: '') : '',
            'alamat' => '',
            'telepon' => '',
            'email' => '',
        ];
    }

    public function removeKontakRow(int $index): void
    {
        $this->ensureEditable();
        if (! isset($this->kontakBlocks[$index])) {
            return;
        }

        $row = $this->kontakBlocks[$index];
        if (! empty($row['id'])) {
            MkbKontak::where('mkb_konteks_id', $this->konteks->id)
                ->where('id', $row['id'])
                ->delete();
        }

        unset($this->kontakBlocks[$index]);
        $this->kontakBlocks = array_values($this->kontakBlocks);

        foreach ($this->kontakBlocks as $idx => $item) {
            if (! empty($item['id'])) {
                MkbKontak::where('mkb_konteks_id', $this->konteks->id)
                    ->where('id', $item['id'])
                    ->update(['urutan' => $idx + 1]);
            }
        }

        $this->resetErrorBag();
        $this->dispatch('notify', message: 'Kontak darurat berhasil dihapus.', title: 'Berhasil Dihapus');
    }

    public function saveKontak(): void
    {
        $this->ensureEditable();

        $this->validate([
            'kontakBlocks.*.jenis_kontak' => ['required', Rule::in(['internal', 'eksternal'])],
            'kontakBlocks.*.nama' => ['required', 'string', 'max:191'],
            'kontakBlocks.*.jabatan' => ['required', 'string', 'max:191'],
            'kontakBlocks.*.organisasi' => ['required', 'string', 'max:191'],
            'kontakBlocks.*.alamat' => ['nullable', 'string', 'max:4000'],
            'kontakBlocks.*.telepon' => ['nullable', 'string', 'max:50'],
            'kontakBlocks.*.email' => ['nullable', 'string', 'max:191'],
        ], [
            'kontakBlocks.*.nama.required' => 'Nama kontak wajib diisi.',
            'kontakBlocks.*.jabatan.required' => 'Jabatan/peran wajib diisi.',
            'kontakBlocks.*.organisasi.required' => 'Nama organisasi/instansi wajib diisi.',
        ]);

        DB::transaction(function () {
            $keptIds = [];
            foreach ($this->kontakBlocks as $idx => $row) {
                $payload = [
                    'mkb_konteks_id' => $this->konteks->id,
                    'jenis_kontak' => $row['jenis_kontak'],
                    'urutan' => $idx + 1,
                    'nama' => trim($row['nama']),
                    'jabatan' => trim($row['jabatan']),
                    'organisasi' => trim($row['organisasi']),
                    'alamat' => filled($row['alamat'] ?? null) ? trim($row['alamat']) : null,
                    'telepon' => filled($row['telepon'] ?? null) ? trim($row['telepon']) : null,
                    'email' => filled($row['email'] ?? null) ? trim($row['email']) : null,
                ];

                if (! empty($row['id'])) {
                    $model = MkbKontak::where('mkb_konteks_id', $this->konteks->id)
                        ->findOrFail($row['id']);
                    $model->update($payload);
                } else {
                    $model = MkbKontak::create($payload);
                    $this->kontakBlocks[$idx]['id'] = $model->id;
                }
                $keptIds[] = $model->id;
            }

            MkbKontak::where('mkb_konteks_id', $this->konteks->id)
                ->whereNotIn('id', $keptIds)
                ->delete();
        });

        $this->dispatch('notify', message: 'Formulir 7 (Daftar Kontak Darurat) berhasil disimpan.', title: 'Berhasil Disimpan');
    }

    // ─── Aksi Tab 4: Sumber Daya & Akses TIK (Form 8.1 s/d 8.5) ──────────────

    public function addSumberDayaRow(string $kategori): void
    {
        $this->ensureEditable();
        if (! array_key_exists($kategori, $this->sumberDayaBlocks)) {
            return;
        }

        $this->sumberDayaBlocks[$kategori][] = [
            'id' => null,
            'uid' => (string) Str::ulid(),
            'nama_sumber_daya' => '',
            'kuantitas' => '',
            'sumber_penyedia' => '',
            'strategi_mitigasi' => '',
        ];
    }

    public function removeSumberDayaRow(string $kategori, int $index): void
    {
        $this->ensureEditable();
        if (! isset($this->sumberDayaBlocks[$kategori][$index])) {
            return;
        }

        $row = $this->sumberDayaBlocks[$kategori][$index];
        if (! empty($row['id'])) {
            MkbSumberDaya::where('mkb_konteks_id', $this->konteks->id)
                ->where('kategori', $kategori)
                ->where('id', $row['id'])
                ->delete();
        }

        unset($this->sumberDayaBlocks[$kategori][$index]);
        $this->sumberDayaBlocks[$kategori] = array_values($this->sumberDayaBlocks[$kategori]);

        foreach ($this->sumberDayaBlocks[$kategori] as $idx => $item) {
            if (! empty($item['id'])) {
                MkbSumberDaya::where('mkb_konteks_id', $this->konteks->id)
                    ->where('id', $item['id'])
                    ->update(['urutan' => $idx + 1]);
            }
        }

        $this->resetErrorBag();
        $this->dispatch('notify', message: 'Baris sumber daya berhasil dihapus.', title: 'Berhasil Dihapus');
    }

    public function loadTemplateSumberDaya(string $kategori): void
    {
        $this->ensureEditable();
        $instansi = $this->nama_instansi ?: 'Perangkat Daerah';

        $templates = match ($kategori) {
            MkbSumberDaya::KATEGORI_SDM => [
                [
                    'nama_sumber_daya' => 'Koordinator Operasional Layanan',
                    'kuantitas' => '1 orang',
                    'sumber_penyedia' => $instansi,
                    'strategi_mitigasi' => 'Menunjuk pejabat pengganti apabila koordinator utama berhalangan.',
                ],
                [
                    'nama_sumber_daya' => 'Petugas Penerimaan & Verifikasi Layanan',
                    'kuantitas' => '2 orang',
                    'sumber_penyedia' => 'Petugas Pelayanan '.$instansi,
                    'strategi_mitigasi' => 'Melakukan pelatihan silang (cross-training) dan menyiapkan petugas cadangan dari bidang lain.',
                ],
                [
                    'nama_sumber_daya' => 'Pengelola Aplikasi & Administrator TIK',
                    'kuantitas' => '2 orang',
                    'sumber_penyedia' => $instansi.' & Dinas Kominfo',
                    'strategi_mitigasi' => 'Menyiapkan dokumentasi prosedur teknis (runbook) dan kontak on-call tim teknis.',
                ],
            ],
            MkbSumberDaya::KATEGORI_FASILITAS_OPERASIONAL => [
                [
                    'nama_sumber_daya' => 'Ruang Pelayanan Alternatif / Posko Layanan Sementara',
                    'kuantitas' => '1 ruang',
                    'sumber_penyedia' => $instansi.' / Mal Pelayanan Publik / Gedung Pemda',
                    'strategi_mitigasi' => 'Menetapkan lokasi kerja alternatif apabila ruang pelayanan utama tidak dapat digunakan.',
                ],
                [
                    'nama_sumber_daya' => 'Laptop Operasional, Printer & Scanner Cadangan',
                    'kuantitas' => '4 unit laptop, 2 unit printer/scanner',
                    'sumber_penyedia' => $instansi,
                    'strategi_mitigasi' => 'Menyediakan perangkat cadangan siap pakai atau peminjaman sementara dari unit kerja lain.',
                ],
                [
                    'nama_sumber_daya' => 'Formulir Permohonan Cetak & Buku Register Sementara',
                    'kuantitas' => '1 paket sesuai kebutuhan harian',
                    'sumber_penyedia' => $instansi,
                    'strategi_mitigasi' => 'Menyimpan stok formulir cetak dan master file PDF yang siap dicetak saat layanan online terganggu.',
                ],
                [
                    'nama_sumber_daya' => 'Sumber Listrik Cadangan (UPS / Genset Gedung)',
                    'kuantitas' => '1 unit genset & UPS perangkat',
                    'sumber_penyedia' => $instansi.' / Bagian Umum',
                    'strategi_mitigasi' => 'Memeriksa ketersediaan BBM genset dan kondisi baterai UPS secara berkala setiap bulan.',
                ],
            ],
            MkbSumberDaya::KATEGORI_TIK => [
                [
                    'nama_sumber_daya' => 'Server Aplikasi & Server Basis Data (Database)',
                    'kuantitas' => '1 server utama & 1 server cadangan',
                    'sumber_penyedia' => 'Pusat Data Dinas Kominfo',
                    'strategi_mitigasi' => 'Menyediakan server cadangan/virtual machine dan replikasi basis data sesuai target RPO.',
                ],
                [
                    'nama_sumber_daya' => 'Sistem Pencadangan Data (Backup Storage)',
                    'kuantitas' => '1 sistem backup otomatis',
                    'sumber_penyedia' => 'Dinas Kominfo',
                    'strategi_mitigasi' => 'Menyimpan salinan backup pada lokasi terpisah (offsite) dan menguji restore secara berkala.',
                ],
                [
                    'nama_sumber_daya' => 'Koneksi Internet Utama & Cadangan',
                    'kuantitas' => '2 jalur koneksi',
                    'sumber_penyedia' => 'Penyedia Internet (ISP) & Modem Seluler Cadangan',
                    'strategi_mitigasi' => 'Mengaktifkan jaringan internet cadangan/tethering operasional apabila jalur fiber utama terputus.',
                ],
            ],
            MkbSumberDaya::KATEGORI_EKSTERNAL_TI => [
                [
                    'nama_sumber_daya' => 'Layanan Pusat Data / Cloud Server & Lokasi Pemulihan (DRC)',
                    'kuantitas' => '1 lingkungan utama & 1 lingkungan DRC',
                    'sumber_penyedia' => 'Dinas Kominfo / Penyedia Cloud',
                    'strategi_mitigasi' => 'Menjamin ketersediaan kapasitas, pencadangan, dan prosedur pengalihan (failover) saat gangguan.',
                ],
                [
                    'nama_sumber_daya' => 'Jaringan Internet Dedicated & DNS Terkelola',
                    'kuantitas' => '2 jalur ISP berbeda',
                    'sumber_penyedia' => 'Penyedia Layanan Internet (ISP)',
                    'strategi_mitigasi' => 'Kontrak SLA dukungan teknis 24/7 dan pengalihan jalur otomatis.',
                ],
                [
                    'nama_sumber_daya' => 'Dukungan Teknis Pengembang Aplikasi & Layanan TTE',
                    'kuantitas' => '1 layanan dukungan',
                    'sumber_penyedia' => 'Tim Pengembang / BSrE BSSN',
                    'strategi_mitigasi' => 'Jalur eskalasi teknis darurat apabila gangguan tidak dapat diselesaikan oleh tim internal.',
                ],
            ],
            default => [],
        };

        foreach ($templates as $tpl) {
            $this->sumberDayaBlocks[$kategori][] = array_merge(['id' => null, 'uid' => (string) Str::ulid()], $tpl);
        }

        $this->autoSaveQuietly();

        $this->dispatch('notify', message: 'Contoh kebutuhan sumber daya berhasil dimuat dan disimpan.', title: 'Template Dimuat');
    }

    public function saveSumberDaya(string $kategori): void
    {
        $this->ensureEditable();
        if (! array_key_exists($kategori, $this->sumberDayaBlocks)) {
            return;
        }

        $this->validate([
            "sumberDayaBlocks.$kategori.*.nama_sumber_daya" => ['required', 'string', 'max:191'],
            "sumberDayaBlocks.$kategori.*.kuantitas" => ['required', 'string', 'max:191'],
            "sumberDayaBlocks.$kategori.*.sumber_penyedia" => ['required', 'string', 'max:191'],
            "sumberDayaBlocks.$kategori.*.strategi_mitigasi" => ['nullable', 'string', 'max:4000'],
        ], [
            "sumberDayaBlocks.$kategori.*.nama_sumber_daya.required" => 'Nama sumber daya wajib diisi.',
            "sumberDayaBlocks.$kategori.*.kuantitas.required" => 'Kuantitas/jumlah minimum wajib diisi.',
            "sumberDayaBlocks.$kategori.*.sumber_penyedia.required" => 'Sumber penyedia wajib diisi.',
        ]);

        DB::transaction(function () use ($kategori) {
            $keptIds = [];
            foreach ($this->sumberDayaBlocks[$kategori] as $idx => $row) {
                $payload = [
                    'mkb_konteks_id' => $this->konteks->id,
                    'kategori' => $kategori,
                    'urutan' => $idx + 1,
                    'nama_sumber_daya' => trim($row['nama_sumber_daya']),
                    'kuantitas' => trim($row['kuantitas']),
                    'sumber_penyedia' => trim($row['sumber_penyedia']),
                    'strategi_mitigasi' => filled($row['strategi_mitigasi'] ?? null) ? trim($row['strategi_mitigasi']) : null,
                ];

                if (! empty($row['id'])) {
                    $model = MkbSumberDaya::where('mkb_konteks_id', $this->konteks->id)
                        ->where('kategori', $kategori)
                        ->findOrFail($row['id']);
                    $model->update($payload);
                } else {
                    $model = MkbSumberDaya::create($payload);
                    $this->sumberDayaBlocks[$kategori][$idx]['id'] = $model->id;
                }
                $keptIds[] = $model->id;
            }

            MkbSumberDaya::where('mkb_konteks_id', $this->konteks->id)
                ->where('kategori', $kategori)
                ->whereNotIn('id', $keptIds)
                ->delete();
        });

        $label = MkbSumberDaya::KATEGORI_LABELS[$kategori] ?? 'Sumber Daya';
        $this->dispatch('notify', message: $label.' berhasil disimpan.', title: 'Berhasil Disimpan');
    }

    public function addAksesTikRow(): void
    {
        $this->ensureEditable();
        $this->aksesTikBlocks[] = [
            'id' => null,
            'uid' => (string) Str::ulid(),
            'sistem_tik' => '',
            'tipe_akses' => '',
            'komentar' => '',
        ];
    }

    public function removeAksesTikRow(int $index): void
    {
        $this->ensureEditable();
        if (! isset($this->aksesTikBlocks[$index])) {
            return;
        }

        $row = $this->aksesTikBlocks[$index];
        if (! empty($row['id'])) {
            MkbAksesTik::where('mkb_konteks_id', $this->konteks->id)
                ->where('id', $row['id'])
                ->delete();
        }

        unset($this->aksesTikBlocks[$index]);
        $this->aksesTikBlocks = array_values($this->aksesTikBlocks);

        foreach ($this->aksesTikBlocks as $idx => $item) {
            if (! empty($item['id'])) {
                MkbAksesTik::where('mkb_konteks_id', $this->konteks->id)
                    ->where('id', $item['id'])
                    ->update(['urutan' => $idx + 1]);
            }
        }

        $this->resetErrorBag();
        $this->dispatch('notify', message: 'Baris keperluan akses TIK berhasil dihapus.', title: 'Berhasil Dihapus');
    }

    public function loadTemplateAksesTik(): void
    {
        $this->ensureEditable();
        $templates = [
            [
                'sistem_tik' => 'Application Server / Panel Pengelola Aplikasi',
                'tipe_akses' => 'Application Administrator',
                'komentar' => 'Digunakan oleh pengelola aplikasi untuk mengatur konfigurasi, menjalankan ulang layanan, dan memeriksa log saat gangguan.',
            ],
            [
                'sistem_tik' => 'Basis Data (Database Server & Sistem Backup)',
                'tipe_akses' => 'Database Administrator (DBA) & Backup Operator',
                'komentar' => 'Digunakan untuk pemeriksaan integritas data, proses restore backup sesuai RPO, dan pengalihan ke database cadangan.',
            ],
            [
                'sistem_tik' => 'DNS, Load Balancer & Firewall Jaringan',
                'tipe_akses' => 'Network & Security Administrator',
                'komentar' => 'Digunakan oleh administrator jaringan Diskominfo untuk mengarahkan alamat domain ke server cadangan (DRC) saat DRP diaktifkan.',
            ],
        ];

        foreach ($templates as $tpl) {
            $this->aksesTikBlocks[] = array_merge(['id' => null, 'uid' => (string) Str::ulid()], $tpl);
        }

        $this->autoSaveQuietly();

        $this->dispatch('notify', message: 'Contoh keperluan akses sistem TIK berhasil dimuat dan disimpan.', title: 'Template Dimuat');
    }

    public function saveAksesTik(): void
    {
        $this->ensureEditable();

        $this->validate([
            'aksesTikBlocks.*.sistem_tik' => ['required', 'string', 'max:191'],
            'aksesTikBlocks.*.tipe_akses' => ['required', 'string', 'max:191'],
            'aksesTikBlocks.*.komentar' => ['nullable', 'string', 'max:4000'],
        ], [
            'aksesTikBlocks.*.sistem_tik.required' => 'Nama Sistem TIK wajib diisi.',
            'aksesTikBlocks.*.tipe_akses.required' => 'Tipe akses yang dibutuhkan wajib diisi.',
        ]);

        DB::transaction(function () {
            $keptIds = [];
            foreach ($this->aksesTikBlocks as $idx => $row) {
                $payload = [
                    'mkb_konteks_id' => $this->konteks->id,
                    'urutan' => $idx + 1,
                    'sistem_tik' => trim($row['sistem_tik']),
                    'tipe_akses' => trim($row['tipe_akses']),
                    'komentar' => filled($row['komentar'] ?? null) ? trim($row['komentar']) : null,
                ];

                if (! empty($row['id'])) {
                    $model = MkbAksesTik::where('mkb_konteks_id', $this->konteks->id)
                        ->findOrFail($row['id']);
                    $model->update($payload);
                } else {
                    $model = MkbAksesTik::create($payload);
                    $this->aksesTikBlocks[$idx]['id'] = $model->id;
                }
                $keptIds[] = $model->id;
            }

            MkbAksesTik::where('mkb_konteks_id', $this->konteks->id)
                ->whereNotIn('id', $keptIds)
                ->delete();
        });

        $this->dispatch('notify', message: 'Formulir 8.4 (Keperluan Akses ke Sistem TIK) berhasil disimpan.', title: 'Berhasil Disimpan');
    }

    public function render()
    {
        $user = auth()->user();
        $availableKonteks = MkbKonteks::where('layanan_id', $this->konteks->layanan_id)
            ->orderByDesc('tahun_penilaian')
            ->get();

        return view('livewire.mkb.penetapan-konteks.form', [
            'isEditable' => $this->konteks->isEditableByOperator() && ! $user->isAdmin(),
            'tabs' => self::TABS,
            'jenisLayananOpts' => MkbKonteks::JENIS_LAYANAN_OPTIONS,
            'kategoriOpts' => MkbKonteks::KATEGORI_LAYANAN_OPTIONS,
            'penggunaOpts' => MkbKonteks::PENGGUNA_UTAMA_OPTIONS,
            'jenisTimLabels' => MkbTim::JENIS_TIM_LABELS,
            'wewenangTimOpts' => MkbTim::WEWENANG_TIM_MKB_OPTIONS,
            'kategoriSdLabels' => MkbSumberDaya::KATEGORI_LABELS,
            'breadcrumb' => [
                'Manajemen Keberlangsungan' => $user->isAdmin()
                    ? route('admin.review.mkb.konteks', $this->konteks->layanan_id)
                    : route('konteks-mkb.index'),
                'Konteks '.$this->konteks->tahun_penilaian => route('konteks-mkb.form', $this->konteks),
                'Aspek 1: Penetapan Konteks' => null,
            ],
        ])->layout('components.layouts.app', [
            'mkbKonteks' => $this->konteks,
            'availableKonteks' => $availableKonteks,
        ]);
    }
}
