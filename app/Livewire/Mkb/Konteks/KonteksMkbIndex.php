<?php

namespace App\Livewire\Mkb\Konteks;

use App\Models\Layanan;
use App\Models\MkbKonteks;
use App\Models\MrLayananDigital;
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
        $this->newTahun = (int) date('Y');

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

        $konteks = MkbKonteks::create([
            'layanan_id'                  => $layanan->id,
            'mr_layanan_digital_id'       => $mrLayananDigital?->id,
            'tahun_penilaian'             => $this->newTahun,
            'nama_instansi'               => $layanan->creator?->nama_dinas ?: ($layanan->unit_pelaksana ?: 'Perangkat Daerah'),
            'id_layanan_prioritas'        => 'LDP-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $layanan->creator?->alias ?: 'OPD'), 0, 10)) . '-' . str_pad((string) $layanan->id, 3, '0', STR_PAD_LEFT),
            'nama_layanan_prioritas'      => $layanan->nama_layanan,
            'deskripsi_layanan'           => $layanan->deskripsi_layanan,
            'jenis_layanan'               => $jenisLayananDefault,
            'kategori_layanan'            => $layanan->is_prioritas ? 'Kritis' : 'Menengah',
            'pengguna_utama'              => $penggunaUtamaDefault,
            'keterkaitan_ekosistem_pemdi' => $layanan->interoperabilitas ? 'Ya' : 'Tidak',
            'deskripsi_ekosistem_pemdi'   => $layanan->interoperabilitas ? $layanan->tujuan_integrasi : null,
            'created_by'                  => $user->id,
        ]);

        $this->showCreateModal = false;
        session()->flash('success', 'Dokumen Konteks MKB tahun ' . $this->newTahun . ' berhasil dibuat dan diisi awal dari data Layanan.');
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
        session()->flash('success', 'Dokumen Konteks MKB berhasil dipindahkan ke Tempat Sampah.');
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
            'konteks'    => $konteks,
            'breadcrumb' => [
                'Manajemen Keberlangsungan' => $user->isAdmin()
                    ? route('admin.review.mkb.konteks', $this->activeLayanan?->id ?? 0)
                    : route('konteks-mkb.index'),
                ($this->activeLayanan ? $this->activeLayanan->nama_layanan : 'Daftar Konteks') => null,
            ],
        ]);
    }
}
