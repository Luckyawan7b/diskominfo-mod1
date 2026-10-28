<?php

namespace App\Livewire\Layanan;

use App\Models\Layanan;
use App\Services\LayananRingkasanData;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.hub')]
class LayananPengaturan extends Component
{
    public Layanan $layanan;

    public string $status_layanan = 'berjalan';
    public bool $is_prioritas = false;

    public bool $showDeleteModal = false;
    public string $konfirmasiNama = '';
    public bool $pahamDampak = false;
    public array $ringkasanModal = [];

    public function mount(Layanan $layanan): void
    {
        $this->pastikanPemilik($layanan);

        $this->layanan = $layanan;
        $this->status_layanan = $layanan->status_layanan ?? 'berjalan';
        $this->is_prioritas = (bool) $layanan->is_prioritas;
    }

    private function pastikanPemilik(Layanan $layanan): void
    {
        $user = auth()->user();

        if (! $user || ! $user->isOperator() || (int) $layanan->created_by !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki akses untuk mengelola pengaturan layanan ini.');
        }
    }

    public function simpanPengaturanUmum(): void
    {
        $this->pastikanPemilik($this->layanan);

        $this->validate([
            'status_layanan' => 'required|in:berjalan,direncanakan,dihentikan',
            'is_prioritas' => 'boolean',
        ]);

        $this->layanan->update([
            'status_layanan' => $this->status_layanan,
            'is_prioritas' => $this->is_prioritas,
        ]);

        session()->flash('success', 'Pengaturan umum layanan berhasil diperbarui.');
    }

    public function toggleHentikanLayanan(): void
    {
        $this->pastikanPemilik($this->layanan);

        $statusBaru = $this->layanan->status_layanan === 'dihentikan' ? 'berjalan' : 'dihentikan';

        $this->layanan->update([
            'status_layanan' => $statusBaru,
        ]);

        $this->status_layanan = $statusBaru;

        $pesan = $statusBaru === 'dihentikan'
            ? "Layanan \"{$this->layanan->nama_layanan}\" telah diubah menjadi Dihentikan."
            : "Layanan \"{$this->layanan->nama_layanan}\" telah diaktifkan kembali menjadi Berjalan.";

        session()->flash('success', $pesan);
    }

    public function hentikanDariModal(): void
    {
        $this->pastikanPemilik($this->layanan);

        $this->layanan->update([
            'status_layanan' => 'dihentikan',
        ]);

        $this->status_layanan = 'dihentikan';
        $this->tutupModalHapus();

        session()->flash('success', "Layanan \"{$this->layanan->nama_layanan}\" telah diubah menjadi Dihentikan tanpa menghapus data modul.");
    }

    public function bukaModalHapus(): void
    {
        $this->pastikanPemilik($this->layanan);

        $this->resetValidation();
        $this->konfirmasiNama = '';
        $this->pahamDampak = false;
        $this->ringkasanModal = app(LayananRingkasanData::class)->untuk($this->layanan);
        $this->showDeleteModal = true;
    }

    public function tutupModalHapus(): void
    {
        $this->showDeleteModal = false;
        $this->konfirmasiNama = '';
        $this->pahamDampak = false;
        $this->resetValidation();
    }

    public function hapus(): void
    {
        $this->pastikanPemilik($this->layanan);
        $this->resetValidation();

        $ringkasan = app(LayananRingkasanData::class)->untuk($this->layanan);
        $this->ringkasanModal = $ringkasan;

        if ($this->konfirmasiNama !== $this->layanan->nama_layanan) {
            $this->addError('konfirmasiNama', 'Nama layanan tidak cocok. Ketik ulang nama layanan dengan tepat.');
            return;
        }

        if (! $ringkasan['kosong'] && ! $this->pahamDampak) {
            $this->addError('pahamDampak', 'Anda wajib mencentang pernyataan pemahaman dampak sebelum menghapus layanan yang sudah berisi data.');
            return;
        }

        $namaLayanan = $this->layanan->nama_layanan;
        $layananId = $this->layanan->id;

        DB::transaction(function () {
            $this->layanan->delete();
        });

        if ((int) session('active_layanan_id') === (int) $layananId) {
            session()->forget('active_layanan_id');
        }

        session()->flash(
            'success',
            "Layanan \"{$namaLayanan}\" berhasil dihapus dan dipindahkan ke Tempat Sampah. Hubungi Admin jika layanan perlu dipulihkan."
        );

        $this->redirect(route('layanan.index'), navigate: true);
    }

    public function render()
    {
        $ringkasan = app(LayananRingkasanData::class)->untuk($this->layanan);

        return view('livewire.layanan.pengaturan', [
            'layanan' => $this->layanan,
            'ringkasan' => $ringkasan,
        ]);
    }
}
