<?php

namespace App\Livewire\Pemantauan;

use App\Models\MrKonteks;
use App\Models\MrPemantauanRisiko;
use App\Models\MrRisiko;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class PemantauanForm extends Component
{
    public MrKonteks $konteks;
    public ?int $selectedRisikoId = null;

    public string $periode = 'semester_1';
    public int $tahun = 2026;
    public string $hasil_pelaksanaan = '';
    public string $data_dukung_catatan = '';
    public string $link_bukti_dukung = '';

    public function mount(MrKonteks $konteks): void
    {
        $this->konteks = $konteks;
        $this->tahun = $konteks->tahun_penilaian;
        $firstRisiko = $konteks->risiko()->first();
        if ($firstRisiko) {
            $this->selectedRisikoId = $firstRisiko->id;
        }
    }

    public function savePemantauan(): void
    {
        if (auth()->user()->isAdmin()) {
            abort(403, 'Admin hanya memiliki akses lihat (read-only).');
        }

        $this->link_bukti_dukung = trim($this->link_bukti_dukung);

        $this->validate([
            'selectedRisikoId'  => 'required|exists:mr_risiko,id',
            'periode'           => 'required|string',
            'tahun'             => 'required|integer',
            'hasil_pelaksanaan' => 'required|string',
            'link_bukti_dukung' => 'nullable|url:http,https|max:2048',
        ], [
            'link_bukti_dukung.url' => 'Link bukti dukung harus berupa tautan URL yang valid (diawali http:// atau https://).',
            'link_bukti_dukung.max' => 'Link bukti dukung maksimal 2048 karakter.',
        ]);

        MrPemantauanRisiko::create([
            'mr_risiko_id'        => $this->selectedRisikoId,
            'periode'             => $this->periode,
            'tahun'               => $this->tahun,
            'hasil_pelaksanaan'   => $this->hasil_pelaksanaan,
            'data_dukung_catatan' => $this->data_dukung_catatan,
            'link_bukti_dukung'   => filled($this->link_bukti_dukung) ? $this->link_bukti_dukung : null,
            'created_by'          => auth()->id(),
        ]);

        $this->reset(['hasil_pelaksanaan', 'data_dukung_catatan', 'link_bukti_dukung']);
        session()->flash('success', 'Catatan pemantauan berhasil ditambahkan.');
    }

    public function deletePemantauan(int $id): void
    {
        if (auth()->user()->isAdmin()) {
            abort(403, 'Admin hanya memiliki akses lihat (read-only).');
        }

        $pemantauan = MrPemantauanRisiko::findOrFail($id);
        $pemantauan->delete();
        session()->flash('success', 'Catatan pemantauan dihapus.');
    }

    public function render()
    {
        $risikos = $this->konteks->risiko()->orderBy('prioritas_risiko')->get();
        $selectedRisiko = $this->selectedRisikoId ? MrRisiko::with('pemantauan.lampiran')->find($this->selectedRisikoId) : null;
        $pemantauanList = $selectedRisiko ? $selectedRisiko->pemantauan()->with('lampiran')->latest()->get() : collect();

        $user = auth()->user();
        
        $availableKonteks = MrKonteks::where('layanan_id', $this->konteks->layanan_id)
            ->orderByDesc('tahun_penilaian')
            ->get();

        return view('livewire.pemantauan.form', [
            'risikos'         => $risikos,
            'selectedRisiko'  => $selectedRisiko,
            'pemantauanList'  => $pemantauanList,
            'isEditable'      => $this->konteks->isEditableByOperator() && !auth()->user()->isAdmin(),
            'breadcrumb'      => [
                'Manajemen Risiko' => auth()->user()->isAdmin()
                    ? route('admin.review.konteks', $this->konteks->layanan_id)
                    : route('konteks.index'),
                'Konteks ' . $this->konteks->tahun_penilaian . ' / ' . $this->konteks->tahun_pelaksanaan => route('konteks.form', $this->konteks),
                'Pemantauan Risiko' => null,
            ],
        ])->layout('components.layouts.app', [
            'konteks' => $this->konteks,
            'availableKonteks' => $availableKonteks,
        ]);
    }
}
