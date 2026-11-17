<?php

namespace App\Livewire\Mrp\PermintaanLayanan;

use App\Models\MrpKonteks;
use App\Models\MrpPermintaanLayanan;
use App\Services\MrpIdGenerator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class PermintaanLayananForm extends Component
{
    public MrpKonteks $konteks;

    public ?MrpPermintaanLayanan $permintaan = null;

    // Bagian 1: Permintaan Layanan (Pengajuan)
    public string $id_request = '';

    public string $id_pengguna = '';

    public string $waktu_masuk = '';

    public string $cakupan_layanan = '';

    public string $email = '';

    public string $no_hp = '';

    public string $kanal_masuk = 'Website';

    public string $url_persyaratan = '';

    // Bagian 2: Tanggapan Permintaan
    public string $status = MrpPermintaanLayanan::STATUS_DIAJUKAN;

    public string $pic = '';

    public string $urgensi = '';

    public string $tindakan = '';

    public string $waktu_update = '';

    public string $catatan = '';

    // Bagian 3: Evaluasi SLA
    public string $sla_respon = '';

    public string $realisasi_respon = '';

    public string $pencapaian_respon = '';

    public string $sla_penyelesaian = '';

    public string $realisasi_penyelesaian = '';

    public string $pencapaian_penyelesaian = '';

    public function mount(MrpKonteks $konteks, ?MrpPermintaanLayanan $permintaan = null): void
    {
        $this->konteks = $konteks->loadMissing('layanan.creator');

        if ($permintaan && $permintaan->exists) {
            if ((int) $permintaan->mrp_konteks_id !== (int) $konteks->id) {
                abort(404);
            }
            $this->permintaan = $permintaan;
            $this->fillFromModel($permintaan);
        } else {
            $this->id_request = app(MrpIdGenerator::class)->generateRequestId((int) $konteks->tahun_penilaian);
            $this->waktu_masuk = now()->format('Y-m-d\TH:i');
        }
    }

    private function fillFromModel(MrpPermintaanLayanan $m): void
    {
        $this->id_request = $m->id_request;
        $this->id_pengguna = $m->id_pengguna ?? '';
        $this->waktu_masuk = $m->waktu_masuk ? $m->waktu_masuk->format('Y-m-d\TH:i') : '';
        $this->cakupan_layanan = $m->cakupan_layanan ?? '';
        $this->email = $m->email ?? '';
        $this->no_hp = $m->no_hp ?? '';
        $this->kanal_masuk = $m->kanal_masuk ?: 'Website';
        $this->url_persyaratan = $m->url_persyaratan ?? '';

        $this->status = $m->status ?: MrpPermintaanLayanan::STATUS_DIAJUKAN;
        $this->pic = $m->pic ?? '';
        $this->urgensi = $m->urgensi ?? '';
        $this->tindakan = $m->tindakan ?? '';
        $this->waktu_update = $m->waktu_update ? $m->waktu_update->format('Y-m-d\TH:i') : '';
        $this->catatan = $m->catatan ?? '';

        $this->sla_respon = $m->sla_respon ?? '';
        $this->realisasi_respon = $m->realisasi_respon ?? '';
        $this->pencapaian_respon = $m->pencapaian_respon ?? '';
        $this->sla_penyelesaian = $m->sla_penyelesaian ?? '';
        $this->realisasi_penyelesaian = $m->realisasi_penyelesaian ?? '';
        $this->pencapaian_penyelesaian = $m->pencapaian_penyelesaian ?? '';
    }

    private function ensureEditable(): void
    {
        if (! $this->konteks->isEditableBy(auth()->user())) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah data ini.');
        }
    }

    public function isiPicSaya(): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }
        $nama = $user->nama_penanggung_jawab ?: $user->name;
        $dinas = $user->nama_dinas ? " ({$user->nama_dinas})" : '';
        $this->pic = $nama . $dinas;
    }

    public function isiWaktuUpdateSekarang(): void
    {
        $this->waktu_update = now()->format('Y-m-d\TH:i');
    }

    public function save(): void
    {
        $this->ensureEditable();

        $this->validate([
            'id_pengguna'             => ['required', 'string', 'max:100'],
            'waktu_masuk'             => ['required', 'date'],
            'cakupan_layanan'         => ['required', 'string', 'max:255'],
            'email'                   => ['nullable', 'email', 'max:255'],
            'no_hp'                   => ['nullable', 'string', 'max:50'],
            'kanal_masuk'             => ['required', 'string', 'max:100'],
            'url_persyaratan'         => ['nullable', 'string', 'max:500'],
            'status'                  => ['required', Rule::in(MrpPermintaanLayanan::STATUS_OPTIONS)],
            'pic'                     => ['nullable', 'string', 'max:255'],
            'urgensi'                 => ['nullable', Rule::in(MrpPermintaanLayanan::URGENSI_OPTIONS)],
            'tindakan'                => ['nullable', 'string', 'max:4000'],
            'waktu_update'            => ['nullable', 'date'],
            'catatan'                 => ['nullable', 'string', 'max:4000'],
            'sla_respon'              => ['nullable', 'string', 'max:100'],
            'realisasi_respon'        => ['nullable', 'string', 'max:100'],
            'pencapaian_respon'       => ['nullable', Rule::in(MrpPermintaanLayanan::PENCAPAIAN_OPTIONS)],
            'sla_penyelesaian'        => ['nullable', 'string', 'max:100'],
            'realisasi_penyelesaian'  => ['nullable', 'string', 'max:100'],
            'pencapaian_penyelesaian' => ['nullable', Rule::in(MrpPermintaanLayanan::PENCAPAIAN_OPTIONS)],
        ], [
            'id_pengguna.required'     => 'ID Pengguna (NIK / NIP) wajib diisi.',
            'waktu_masuk.required'     => 'Waktu Masuk wajib diisi.',
            'cakupan_layanan.required' => 'Cakupan Layanan Terkait wajib diisi.',
        ]);

        $payload = [
            'mrp_konteks_id'          => $this->konteks->id,
            'id_pengguna'             => trim($this->id_pengguna),
            'waktu_masuk'             => $this->waktu_masuk,
            'cakupan_layanan'         => trim($this->cakupan_layanan),
            'email'                   => filled($this->email) ? trim($this->email) : null,
            'no_hp'                   => filled($this->no_hp) ? trim($this->no_hp) : null,
            'kanal_masuk'             => trim($this->kanal_masuk),
            'url_persyaratan'         => filled($this->url_persyaratan) ? trim($this->url_persyaratan) : null,
            'status'                  => $this->status,
            'pic'                     => filled($this->pic) ? trim($this->pic) : null,
            'urgensi'                 => filled($this->urgensi) ? $this->urgensi : null,
            'tindakan'                => filled($this->tindakan) ? trim($this->tindakan) : null,
            'waktu_update'            => filled($this->waktu_update) ? $this->waktu_update : null,
            'catatan'                 => filled($this->catatan) ? trim($this->catatan) : null,
            'sla_respon'              => filled($this->sla_respon) ? trim($this->sla_respon) : null,
            'realisasi_respon'        => filled($this->realisasi_respon) ? trim($this->realisasi_respon) : null,
            'pencapaian_respon'       => filled($this->pencapaian_respon) ? $this->pencapaian_respon : null,
            'sla_penyelesaian'        => filled($this->sla_penyelesaian) ? trim($this->sla_penyelesaian) : null,
            'realisasi_penyelesaian'  => filled($this->realisasi_penyelesaian) ? trim($this->realisasi_penyelesaian) : null,
            'pencapaian_penyelesaian' => filled($this->pencapaian_penyelesaian) ? $this->pencapaian_penyelesaian : null,
        ];

        if ($this->permintaan && $this->permintaan->exists) {
            $this->permintaan->update($payload);
            session()->flash('success', 'Permintaan Layanan (' . $this->permintaan->id_request . ') berhasil diperbarui.');
        } else {
            $payload['created_by'] = auth()->id();
            $payload['updated_by'] = auth()->id();
            $this->permintaan = MrpPermintaanLayanan::create($payload);
            session()->flash('success', 'Permintaan Layanan baru (' . $this->permintaan->id_request . ') berhasil ditambahkan.');
        }

        $this->redirect(route('mrp.permintaan.index', $this->konteks), navigate: true);
    }

    public function render()
    {
        $user = auth()->user();
        $availableKonteks = MrpKonteks::where('layanan_id', $this->konteks->layanan_id)
            ->orderByDesc('tahun_penilaian')
            ->get();

        return view('livewire.mrp.permintaan-layanan.form', [
            'isEditable'        => $this->konteks->isEditableBy($user),
            'statusOptions'     => MrpPermintaanLayanan::STATUS_OPTIONS,
            'urgensiOptions'    => MrpPermintaanLayanan::URGENSI_OPTIONS,
            'pencapaianOptions' => MrpPermintaanLayanan::PENCAPAIAN_OPTIONS,
            'kanalOptions'      => MrpPermintaanLayanan::KANAL_MASUK_OPTIONS,
            'tabel2a'           => MrpPermintaanLayanan::TABEL_2A_URGENSI,
            'tabel2b'           => MrpPermintaanLayanan::TABEL_2B_STATUS,
            'breadcrumb'        => [
                'Manajemen Relasi Pengguna' => $user->isAdmin()
                    ? route('admin.review.mrp.konteks', $this->konteks->layanan_id)
                    : route('konteks-mrp.index'),
                'Konteks ' . $this->konteks->tahun_penilaian => route('konteks-mrp.form', $this->konteks),
                'Form 2: Permintaan Layanan' => route('mrp.permintaan.index', $this->konteks),
                $this->permintaan?->exists ? 'Edit ' . $this->permintaan->id_request : 'Tambah Permintaan' => null,
            ],
        ])->layout('components.layouts.app', [
            'mrpKonteks'       => $this->konteks,
            'availableKonteks' => $availableKonteks,
        ]);
    }
}
