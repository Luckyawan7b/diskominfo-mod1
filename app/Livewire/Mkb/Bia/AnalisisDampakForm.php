<?php

namespace App\Livewire\Mkb\Bia;

use App\Models\MkbAnalisisDampak;
use App\Models\MkbKonteks;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class AnalisisDampakForm extends Component
{
    public MkbKonteks $konteks;
    public ?MkbAnalisisDampak $dampak = null;

    public string $potensi_insiden = '';
    public string $modul_terkait = '';
    public string $mtpd = '';
    public string $rto = '';
    public string $rpo = '';
    public string $mbco = '';
    public string $kategori_dampak = 'Tinggi';
    public ?int $prioritas_pemulihan = 1;

    public string $dep_manusia = '';
    public string $dep_informasi_data = '';
    public string $dep_bangunan_lingkungan = '';
    public string $dep_fasilitas_peralatan = '';
    public string $dep_sistem_tik = '';
    public string $dep_transportasi = '';
    public string $dep_pembiayaan_anggaran = '';
    public string $dep_mitra_pemasok = '';

    public string $kategori_keberlangsungan = 'BCP';
    public string $skenario_1 = '';
    public string $skenario_2 = '';
    public string $skenario_3 = '';

    public function mount(MkbKonteks $konteks, ?MkbAnalisisDampak $dampak = null): void
    {
        $this->konteks = $konteks;

        if ($dampak && $dampak->exists) {
            if ((int) $dampak->mkb_konteks_id !== (int) $konteks->id) {
                abort(404);
            }
            $this->dampak = $dampak;
            $this->fillFromModel($dampak);
        } else {
            $this->prioritas_pemulihan = ((int) $konteks->analisisDampak()->max('prioritas_pemulihan')) + 1;
            $kesimpulanBia10 = $konteks->kritikalitas?->kesimpulan;
            if ($kesimpulanBia10 === 'DRP') {
                $this->kategori_keberlangsungan = 'DRP';
            }
        }
    }

    private function fillFromModel(MkbAnalisisDampak $d): void
    {
        $this->potensi_insiden = $d->potensi_insiden ?? '';
        $this->modul_terkait = $d->modul_terkait ?? '';
        $this->mtpd = $d->mtpd ?? '';
        $this->rto = $d->rto ?? '';
        $this->rpo = $d->rpo ?? '';
        $this->mbco = $d->mbco ?? '';
        $this->kategori_dampak = $d->kategori_dampak ?: 'Tinggi';
        $this->prioritas_pemulihan = $d->prioritas_pemulihan;

        $this->dep_manusia = $d->dep_manusia ?? '';
        $this->dep_informasi_data = $d->dep_informasi_data ?? '';
        $this->dep_bangunan_lingkungan = $d->dep_bangunan_lingkungan ?? '';
        $this->dep_fasilitas_peralatan = $d->dep_fasilitas_peralatan ?? '';
        $this->dep_sistem_tik = $d->dep_sistem_tik ?? '';
        $this->dep_transportasi = $d->dep_transportasi ?? '';
        $this->dep_pembiayaan_anggaran = $d->dep_pembiayaan_anggaran ?? '';
        $this->dep_mitra_pemasok = $d->dep_mitra_pemasok ?? '';

        $this->kategori_keberlangsungan = $d->kategori_keberlangsungan ?: 'BCP';
        $this->skenario_1 = $d->skenario_1 ?? '';
        $this->skenario_2 = $d->skenario_2 ?? '';
        $this->skenario_3 = $d->skenario_3 ?? '';
    }

    private function ensureEditable(): void
    {
        $user = auth()->user();
        if (! $user || $user->isAdmin() || ! $this->konteks->isEditableByOperator()) {
            abort(403, 'Dokumen dalam mode read-only.');
        }
    }

    public function applyTemplate(string $templateKey): void
    {
        $this->ensureEditable();
        $templates = AnalisisDampakIndex::getStandardScenarios($this->konteks->nama_instansi ?: 'Perangkat Daerah');
        if (! isset($templates[$templateKey])) {
            return;
        }

        $tpl = $templates[$templateKey];
        $this->potensi_insiden = $tpl['potensi_insiden'];
        $this->modul_terkait = $tpl['modul_terkait'];
        $this->mtpd = $tpl['mtpd'];
        $this->rto = $tpl['rto'];
        $this->rpo = $tpl['rpo'];
        $this->mbco = $tpl['mbco'];
        $this->kategori_dampak = $tpl['kategori_dampak'];
        $this->prioritas_pemulihan = $tpl['prioritas_pemulihan'];

        $this->dep_manusia = $tpl['dep_manusia'];
        $this->dep_informasi_data = $tpl['dep_informasi_data'];
        $this->dep_bangunan_lingkungan = $tpl['dep_bangunan_lingkungan'];
        $this->dep_fasilitas_peralatan = $tpl['dep_fasilitas_peralatan'];
        $this->dep_sistem_tik = $tpl['dep_sistem_tik'];
        $this->dep_transportasi = $tpl['dep_transportasi'];
        $this->dep_pembiayaan_anggaran = $tpl['dep_pembiayaan_anggaran'];
        $this->dep_mitra_pemasok = $tpl['dep_mitra_pemasok'];

        $this->kategori_keberlangsungan = $tpl['kategori_keberlangsungan'];
        $this->skenario_1 = $tpl['skenario_1'];
        $this->skenario_2 = $tpl['skenario_2'];
        $this->skenario_3 = $tpl['skenario_3'];

        $this->dispatch('notify', message: 'Contoh skenario berhasil dimuat ke dalam formulir.', title: 'Template Diterapkan');
    }

    public function save(): void
    {
        $this->ensureEditable();

        $this->validate([
            'potensi_insiden'          => ['required', 'string', 'max:4000'],
            'modul_terkait'            => ['nullable', 'string', 'max:191'],
            'mtpd'                     => ['required', 'string', 'max:100'],
            'rto'                      => ['required', 'string', 'max:100'],
            'rpo'                      => ['required', 'string', 'max:100'],
            'mbco'                     => ['required', 'string', 'max:4000'],
            'kategori_dampak'          => ['required', Rule::in(MkbAnalisisDampak::KATEGORI_DAMPAK_OPTIONS)],
            'prioritas_pemulihan'      => ['nullable', 'integer', 'min:1', 'max:999'],
            'dep_manusia'              => ['nullable', 'string', 'max:4000'],
            'dep_informasi_data'       => ['nullable', 'string', 'max:4000'],
            'dep_bangunan_lingkungan'  => ['nullable', 'string', 'max:4000'],
            'dep_fasilitas_peralatan'  => ['nullable', 'string', 'max:4000'],
            'dep_sistem_tik'           => ['nullable', 'string', 'max:4000'],
            'dep_transportasi'         => ['nullable', 'string', 'max:4000'],
            'dep_pembiayaan_anggaran'  => ['nullable', 'string', 'max:4000'],
            'dep_mitra_pemasok'        => ['nullable', 'string', 'max:4000'],
            'kategori_keberlangsungan' => ['required', Rule::in(MkbAnalisisDampak::KATEGORI_KEBERLANGSUNGAN_OPTIONS)],
            'skenario_1'               => ['nullable', 'string', 'max:4000'],
            'skenario_2'               => ['nullable', 'string', 'max:4000'],
            'skenario_3'               => ['nullable', 'string', 'max:4000'],
        ], [
            'potensi_insiden.required' => 'Potensi insiden / skenario gangguan wajib diisi.',
            'mtpd.required' => 'Target MTPD (Batas Maksimal Mati) wajib diisi.',
            'rto.required' => 'Target RTO (Target Waktu Pulih) wajib diisi.',
            'rpo.required' => 'Target RPO (Batas Toleransi Kehilangan Data) wajib diisi.',
            'mbco.required' => 'Target MBCO (Kapasitas Pelayanan Minimum) wajib diisi.',
        ]);

        $payload = [
            'mkb_konteks_id'           => $this->konteks->id,
            'potensi_insiden'          => trim($this->potensi_insiden),
            'modul_terkait'            => filled($this->modul_terkait) ? trim($this->modul_terkait) : null,
            'mtpd'                     => trim($this->mtpd),
            'rto'                      => trim($this->rto),
            'rpo'                      => trim($this->rpo),
            'mbco'                     => trim($this->mbco),
            'kategori_dampak'          => $this->kategori_dampak,
            'prioritas_pemulihan'      => $this->prioritas_pemulihan,
            'dep_manusia'              => filled($this->dep_manusia) ? trim($this->dep_manusia) : null,
            'dep_informasi_data'       => filled($this->dep_informasi_data) ? trim($this->dep_informasi_data) : null,
            'dep_bangunan_lingkungan'  => filled($this->dep_bangunan_lingkungan) ? trim($this->dep_bangunan_lingkungan) : null,
            'dep_fasilitas_peralatan'  => filled($this->dep_fasilitas_peralatan) ? trim($this->dep_fasilitas_peralatan) : null,
            'dep_sistem_tik'           => filled($this->dep_sistem_tik) ? trim($this->dep_sistem_tik) : null,
            'dep_transportasi'         => filled($this->dep_transportasi) ? trim($this->dep_transportasi) : null,
            'dep_pembiayaan_anggaran'  => filled($this->dep_pembiayaan_anggaran) ? trim($this->dep_pembiayaan_anggaran) : null,
            'dep_mitra_pemasok'        => filled($this->dep_mitra_pemasok) ? trim($this->dep_mitra_pemasok) : null,
            'kategori_keberlangsungan' => $this->kategori_keberlangsungan,
            'skenario_1'               => filled($this->skenario_1) ? trim($this->skenario_1) : null,
            'skenario_2'               => filled($this->skenario_2) ? trim($this->skenario_2) : null,
            'skenario_3'               => filled($this->skenario_3) ? trim($this->skenario_3) : null,
        ];

        if ($this->dampak && $this->dampak->exists) {
            $this->dampak->update($payload);
            $this->dispatch('notify', message: 'Skenario Analisis Dampak Bisnis (Formulir 10) berhasil diperbarui.', title: 'Berhasil Disimpan');
        } else {
            $payload['urutan'] = ((int) $this->konteks->analisisDampak()->max('urutan')) + 1;
            $this->dampak = MkbAnalisisDampak::create($payload);
            session()->flash('notify', 'Skenario Analisis Dampak Bisnis baru berhasil dibuat.');
            $this->redirect(route('mkb.dampak.index', $this->konteks), navigate: false);
        }
    }

    public function deleteDampak(): void
    {
        $this->ensureEditable();

        if (! $this->dampak || ! $this->dampak->exists) {
            return;
        }

        $this->dampak->delete();
        session()->flash('notify', 'Skenario analisis dampak bisnis berhasil dihapus.');
        $this->redirect(route('mkb.dampak.index', $this->konteks), navigate: false);
    }

    public function render()
    {
        $user = auth()->user();
        $availableKonteks = MkbKonteks::where('layanan_id', $this->konteks->layanan_id)
            ->orderByDesc('tahun_penilaian')
            ->get();

        return view('livewire.mkb.bia.dampak-form', [
            'isEditable'             => $this->konteks->isEditableByOperator() && ! $user->isAdmin(),
            'dampakOpts'             => MkbAnalisisDampak::KATEGORI_DAMPAK_OPTIONS,
            'keberlangsunganOpts'    => MkbAnalisisDampak::KATEGORI_KEBERLANGSUNGAN_OPTIONS,
            'standardTemplates'      => AnalisisDampakIndex::getStandardScenarios($this->konteks->nama_instansi ?: 'Perangkat Daerah'),
            'breadcrumb'             => [
                'Manajemen Keberlangsungan' => $user->isAdmin()
                    ? route('admin.review.mkb.konteks', $this->konteks->layanan_id)
                    : route('konteks-mkb.index'),
                'Konteks ' . $this->konteks->tahun_penilaian => route('konteks-mkb.form', $this->konteks),
                'BIA 1.1 (Form 10)' => route('mkb.dampak.index', $this->konteks),
                $this->dampak?->exists ? 'Edit Skenario' : 'Tambah Skenario' => null,
            ],
        ])->layout('components.layouts.app', [
            'mkbKonteks'       => $this->konteks,
            'availableKonteks' => $availableKonteks,
        ]);
    }
}
