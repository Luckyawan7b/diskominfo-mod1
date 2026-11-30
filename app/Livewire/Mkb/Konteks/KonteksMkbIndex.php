<?php

namespace App\Livewire\Mkb\Konteks;

use App\Models\Layanan;
use App\Models\MkbAksesTik;
use App\Models\MkbKontak;
use App\Models\MkbKonteks;
use App\Models\MkbKritikalitas;
use App\Models\MkbKritikalitasDetail;
use App\Models\MkbRencanaKomunikasi;
use App\Models\MkbSumberDaya;
use App\Models\MkbTim;
use App\Models\MrLayananDigital;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class KonteksMkbIndex extends Component
{
    public ?Layanan $activeLayanan = null;

    // ─── State modal buat konteks baru ────────────────────────────────────────
    public bool $showCreateModal = false;

    public int $newTahun = 0;

    public function mount(?Layanan $layanan = null): void
    {
        $this->newTahun = \App\Services\LayananProgresService::resolveTahunAktif();

        $user = auth()->user();

        if ($layanan && $layanan->exists) {
            $this->activeLayanan = $layanan;

            return;
        }

        if ($user->isAdmin() && ! $layanan) {
            abort(403, 'Admin hanya dapat mengakses konteks MKB melalui menu Monitoring per Layanan.');
        }

        if ($user->isOperator()) {
            $layananId = session('active_layanan_id');
            if ($layananId) {
                $this->activeLayanan = Layanan::where('created_by', $user->id)->find($layananId);
            }
        }
    }

    public function createKonteks(): void
    {
        $user = auth()->user();

        if ($user->isAdmin()) {
            abort(403, 'Admin tidak dapat membuat konteks MKB secara langsung.');
        }

        if (! $this->activeLayanan) {
            $this->addError('newTahun', 'Silakan pilih layanan terlebih dahulu melalui Dashboard.');

            return;
        }

        $this->validate([
            'newTahun' => [
                'required',
                'integer',
                'min:2020',
                'max:2099',
                Rule::unique('mkb_konteks', 'tahun_penilaian')
                    ->where('layanan_id', $this->activeLayanan->id)
                    ->whereNull('deleted_at'),
            ],
        ], [
            'newTahun.unique' => 'Dokumen Manajemen Keberlangsungan (BCP/DRP) untuk Tahun Penilaian ini sudah ada.',
        ]);

        // Smart prefill dari Layanan & MR Layanan Digital jika tersedia
        $layanan = $this->activeLayanan;
        $mrLayananDigital = MrLayananDigital::whereHas('risiko.konteks', function ($q) use ($layanan) {
            $q->where('layanan_id', $layanan->id);
        })->latest('id')->first();

        $jenisLayananDefault = match ($layanan->target_pengguna) {
            'publik/masyarakat' => 'Publik',
            'internal pemerintahan' => 'Administrasi Pemerintahan',
            default => 'Publik',
        };

        $penggunaUtamaDefault = match ($layanan->target_pengguna) {
            'publik/masyarakat' => 'Masyarakat Umum',
            'internal pemerintahan' => 'Internal Pemda / OPD Lain',
            default => 'Masyarakat Umum',
        };

        $prevKonteks = MkbKonteks::with([
            'tim',
            'rencanaKomunikasi',
            'kontak',
            'sumberDaya',
            'aksesTik',
            'kritikalitas.details',
        ])
            ->where('layanan_id', $layanan->id)
            ->orderByDesc('tahun_penilaian')
            ->first();

        $konteks = DB::transaction(function () use ($layanan, $mrLayananDigital, $jenisLayananDefault, $penggunaUtamaDefault, $user, $prevKonteks) {
            $newKonteks = MkbKonteks::create([
                'layanan_id' => $layanan->id,
                'mr_layanan_digital_id' => $mrLayananDigital?->id ?? $prevKonteks?->mr_layanan_digital_id,
                'tahun_penilaian' => $this->newTahun,
                'nama_instansi' => $prevKonteks?->nama_instansi ?: ($layanan->creator?->nama_dinas ?: ($layanan->unit_pelaksana ?: 'Perangkat Daerah')),
                'id_layanan_prioritas' => $prevKonteks?->id_layanan_prioritas ?: ('LDP-'.strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $layanan->creator?->alias ?: 'OPD'), 0, 10)).'-'.str_pad((string) $layanan->id, 3, '0', STR_PAD_LEFT)),
                'nama_layanan_prioritas' => $layanan->nama_layanan,
                'deskripsi_layanan' => $layanan->deskripsi_layanan ?: $prevKonteks?->deskripsi_layanan,
                'ruang_lingkup_layanan' => $prevKonteks?->ruang_lingkup_layanan,
                'jenis_layanan' => $prevKonteks?->jenis_layanan ?: $jenisLayananDefault,
                'kategori_layanan' => $prevKonteks?->kategori_layanan ?: ($layanan->is_prioritas ? 'Kritis' : 'Menengah'),
                'pengguna_utama' => $prevKonteks?->pengguna_utama ?: $penggunaUtamaDefault,
                'jumlah_pengguna' => $prevKonteks?->jumlah_pengguna,
                'target_ola' => $prevKonteks?->target_ola,
                'keterkaitan_ekosistem_pemdi' => $layanan->interoperabilitas ? 'Ya' : ($prevKonteks?->keterkaitan_ekosistem_pemdi ?: 'Tidak'),
                'ekosistem_pemdi' => $prevKonteks?->ekosistem_pemdi,
                'deskripsi_ekosistem_pemdi' => $layanan->interoperabilitas ? ($layanan->tujuan_integrasi ?: $prevKonteks?->deskripsi_ekosistem_pemdi) : $prevKonteks?->deskripsi_ekosistem_pemdi,
                'created_by' => $user->id,
            ]);

            if ($prevKonteks) {
                foreach ($prevKonteks->tim as $t) {
                    MkbTim::create([
                        'mkb_konteks_id' => $newKonteks->id,
                        'jenis_tim' => $t->jenis_tim,
                        'urutan' => $t->urutan,
                        'nama' => $t->nama,
                        'jabatan_tanggung_jawab' => $t->jabatan_tanggung_jawab,
                        'wewenang' => $t->wewenang,
                        'uraian_tugas' => $t->uraian_tugas,
                    ]);
                }

                foreach ($prevKonteks->rencanaKomunikasi as $r) {
                    MkbRencanaKomunikasi::create([
                        'mkb_konteks_id' => $newKonteks->id,
                        'urutan' => $r->urutan,
                        'informasi_disampaikan' => $r->informasi_disampaikan,
                        'kategori_komunikasi' => $r->kategori_komunikasi,
                        'pengirim' => $r->pengirim,
                        'penerima' => $r->penerima,
                        'media_komunikasi' => $r->media_komunikasi,
                        'waktu_frekuensi' => $r->waktu_frekuensi,
                        'aktivitas' => $r->aktivitas,
                        'tujuan' => $r->tujuan,
                    ]);
                }

                foreach ($prevKonteks->kontak as $c) {
                    MkbKontak::create([
                        'mkb_konteks_id' => $newKonteks->id,
                        'jenis_kontak' => $c->jenis_kontak,
                        'urutan' => $c->urutan,
                        'nama' => $c->nama,
                        'jabatan' => $c->jabatan,
                        'organisasi' => $c->organisasi,
                        'alamat' => $c->alamat,
                        'telepon' => $c->telepon,
                        'email' => $c->email,
                    ]);
                }

                foreach ($prevKonteks->sumberDaya as $s) {
                    MkbSumberDaya::create([
                        'mkb_konteks_id' => $newKonteks->id,
                        'kategori' => $s->kategori,
                        'urutan' => $s->urutan,
                        'nama_sumber_daya' => $s->nama_sumber_daya,
                        'kuantitas' => $s->kuantitas,
                        'sumber_penyedia' => $s->sumber_penyedia,
                        'strategi_mitigasi' => $s->strategi_mitigasi,
                    ]);
                }

                foreach ($prevKonteks->aksesTik as $a) {
                    MkbAksesTik::create([
                        'mkb_konteks_id' => $newKonteks->id,
                        'urutan' => $a->urutan,
                        'sistem_tik' => $a->sistem_tik,
                        'tipe_akses' => $a->tipe_akses,
                        'komentar' => $a->komentar,
                    ]);
                }

                if ($prevKonteks->kritikalitas) {
                    $oldKrit = $prevKonteks->kritikalitas;
                    $newKrit = MkbKritikalitas::create([
                        'mkb_konteks_id' => $newKonteks->id,
                        'nama_layanan_tik' => $oldKrit->nama_layanan_tik,
                        'instansi' => $oldKrit->instansi,
                        'layanan_pendukung' => $oldKrit->layanan_pendukung,
                        'skor_dampak_operasional' => $oldKrit->skor_dampak_operasional,
                        'skor_ketergantungan_pengguna' => $oldKrit->skor_ketergantungan_pengguna,
                        'skor_solusi_alternatif' => $oldKrit->skor_solusi_alternatif,
                        'skor_ketergantungan_sistem' => $oldKrit->skor_ketergantungan_sistem,
                        'total_nilai' => $oldKrit->total_nilai,
                        'persentase_nilai' => $oldKrit->persentase_nilai,
                        'kesimpulan' => $oldKrit->kesimpulan,
                    ]);

                    foreach ($oldKrit->details as $det) {
                        MkbKritikalitasDetail::create([
                            'mkb_kritikalitas_id' => $newKrit->id,
                            'ref_kriteria_bia_id' => $det->ref_kriteria_bia_id,
                            'pilihan' => $det->pilihan,
                            'skor_pilihan' => $det->skor_pilihan,
                            'bobot' => $det->bobot,
                            'nilai_tertimbang' => $det->nilai_tertimbang,
                            'keterangan' => $det->keterangan,
                        ]);
                    }
                }
            }

            return $newKonteks;
        });

        $this->showCreateModal = false;
        session()->flash('success', 'Dokumen Konteks MKB tahun '.$this->newTahun.' berhasil dibuat dan diisi awal dari data Layanan.');
        $this->redirect(route('konteks-mkb.form', $konteks), navigate: true);
    }

    public function deleteKonteks(int $id): void
    {
        $user = auth()->user();
        if (! $user || ! $user->isOperator()) {
            abort(403);
        }

        $konteks = MkbKonteks::whereHas('layanan', fn ($q) => $q->where('created_by', $user->id))
            ->findOrFail($id);

        $konteks->delete();
        $pesan = 'Dokumen Konteks MKB berhasil dipindahkan ke Tempat Sampah.';
        session()->flash('success', $pesan);
        $this->dispatch('notify', message: $pesan, title: 'Berhasil Dihapus');
    }

    public function render()
    {
        $user = auth()->user();

        $query = MkbKonteks::with(['layanan.creator', 'kritikalitas'])
            ->withCount(['analisisDampak', 'strategiPemulihan', 'ujiCoba']);

        if ($user->isOperator()) {
            $query->whereHas('layanan', fn ($q) => $q->where('created_by', $user->id));
        }

        if ($this->activeLayanan) {
            $query->where('layanan_id', $this->activeLayanan->id);
        }

        $konteks = $query->orderByDesc('tahun_penilaian')->get();

        return view('livewire.mkb.konteks.index', [
            'konteks' => $konteks,
            'breadcrumb' => [
                'Manajemen Keberlangsungan' => $user->isAdmin()
                    ? route('admin.review.mkb.konteks', $this->activeLayanan?->id ?? 0)
                    : route('konteks-mkb.index'),
                ($this->activeLayanan ? $this->activeLayanan->nama_layanan : 'Daftar Konteks') => null,
            ],
        ]);
    }
}
