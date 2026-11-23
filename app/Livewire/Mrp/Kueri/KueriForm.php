<?php

namespace App\Livewire\Mrp\Kueri;

use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrpKueri;
use App\Services\MrpIdGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class KueriForm extends Component
{
    public MrpKonteks $konteks;

    public ?MrpKueri $kueri = null;

    // Bagian 1: Kueri
    public string $id_kueri = '';

    public string $waktu_masuk = '';

    public string $cakupan_layanan = '';

    public string $id_pengguna = '';

    public string $email = '';

    public string $no_hp = '';

    public string $kanal_masuk = 'Website';

    public string $kanal_masuk_lainnya = '';

    public string $judul = '';

    public string $jenis = MrpKueri::JENIS_PERTANYAAN;

    public string $deskripsi = '';

    public string $bukti_tambahan = 'Tidak ada';

    public string $url_bukti = '';

    // Bagian 2: Tanggapan Kueri
    public string $urgensi = '';

    public string $status = MrpKueri::STATUS_DIAJUKAN;

    public string $pic = '';

    public string $respon = '';

    public string $waktu_update = '';

    public string $waktu_selesai = '';

    public string $realisasi_penyelesaian = '';

    // Bagian 3: Pengaitan Insiden (Form 3b)
    public bool $apakah_insiden = false;

    public string $mode_insiden = 'existing'; // 'existing' | 'create_new'

    public ?int $mrp_insiden_id = null;

    public function mount(MrpKonteks $konteks, ?MrpKueri $kueri = null): void
    {
        $this->konteks = $konteks->loadMissing('layanan.creator');

        if ($kueri && $kueri->exists) {
            if ((int) $kueri->mrp_konteks_id !== (int) $konteks->id) {
                abort(404);
            }
            $this->kueri = $kueri;
            $this->fillFromModel($kueri);
        } else {
            $this->id_kueri = app(MrpIdGenerator::class)->generateKueriId((int) $konteks->tahun_penilaian);
            $this->waktu_masuk = now()->format('Y-m-d\TH:i');
        }
    }

    private function fillFromModel(MrpKueri $m): void
    {
        $this->id_kueri = $m->id_kueri;
        $this->waktu_masuk = $m->waktu_masuk ? $m->waktu_masuk->format('Y-m-d\TH:i') : '';
        $this->cakupan_layanan = $m->cakupan_layanan ?? '';
        $this->id_pengguna = $m->id_pengguna ?? '';
        $this->email = $m->email ?? '';
        $this->no_hp = $m->no_hp ?? '';

        $kanalTersimpan = $m->kanal_masuk ?: 'Website';
        $opsiStandar = array_values(array_diff(MrpKueri::KANAL_MASUK_OPTIONS, [MrpKueri::KANAL_LAIN_LAIN]));
        if (in_array($kanalTersimpan, $opsiStandar, true)) {
            $this->kanal_masuk = $kanalTersimpan;
            $this->kanal_masuk_lainnya = '';
        } else {
            $this->kanal_masuk = MrpKueri::KANAL_LAIN_LAIN;
            $this->kanal_masuk_lainnya = $kanalTersimpan === MrpKueri::KANAL_LAIN_LAIN ? '' : $kanalTersimpan;
        }

        $this->judul = $m->judul ?? '';
        $this->jenis = $m->jenis ?: MrpKueri::JENIS_PERTANYAAN;
        $this->deskripsi = $m->deskripsi ?? '';
        $this->bukti_tambahan = $m->bukti_tambahan ?? 'Tidak ada';
        $this->url_bukti = $m->url_bukti ?? '';

        $this->urgensi = $m->urgensi ?? '';
        $this->status = $m->status ?: MrpKueri::STATUS_DIAJUKAN;
        $this->pic = $m->pic ?? '';
        $this->respon = $m->respon ?? '';
        $this->waktu_update = $m->waktu_update ? $m->waktu_update->format('Y-m-d\TH:i') : '';
        $this->waktu_selesai = $m->waktu_selesai ? $m->waktu_selesai->format('Y-m-d\TH:i') : '';
        $this->realisasi_penyelesaian = $m->realisasi_penyelesaian ?? '';

        $this->apakah_insiden = (bool) $m->apakah_insiden;
        $this->mrp_insiden_id = $m->mrp_insiden_id;
        $this->mode_insiden = $m->mrp_insiden_id ? 'existing' : 'create_new';
    }

    private function ensureEditable(): void
    {
        if (! $this->konteks->isEditableBy(auth()->user())) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah data ini.');
        }
    }

    public function updatedWaktuSelesai(): void
    {
        $this->hitungRealisasiOtomatis();
    }

    public function updatedWaktuMasuk(): void
    {
        $this->hitungRealisasiOtomatis();
    }

    public function hitungRealisasiOtomatis(): void
    {
        if (filled($this->waktu_masuk) && filled($this->waktu_selesai)) {
            $hasil = MrpIdGenerator::hitungRealisasiWaktu($this->waktu_masuk, $this->waktu_selesai);
            if ($hasil) {
                $this->realisasi_penyelesaian = $hasil;
            }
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

    public function save(): void
    {
        $this->ensureEditable();

        $this->validate([
            'waktu_masuk'            => ['required', 'date'],
            'cakupan_layanan'        => ['required', 'string', 'max:255'],
            'id_pengguna'            => ['required', 'string', 'max:100'],
            'email'                  => ['nullable', 'email', 'max:255'],
            'no_hp'                  => ['nullable', 'string', 'max:50'],
            'kanal_masuk'            => ['required', Rule::in(MrpKueri::KANAL_MASUK_OPTIONS)],
            'kanal_masuk_lainnya'    => ['nullable', 'required_if:kanal_masuk,' . MrpKueri::KANAL_LAIN_LAIN, 'string', 'max:100'],
            'judul'                  => ['required', 'string', 'max:255'],
            'jenis'                  => ['required', Rule::in(MrpKueri::JENIS_OPTIONS)],
            'deskripsi'              => ['required', 'string', 'max:4000'],
            'bukti_tambahan'         => ['nullable', 'string', 'max:255'],
            'url_bukti'              => ['nullable', 'string', 'max:500'],
            'urgensi'                => ['nullable', Rule::in(MrpKueri::URGENSI_OPTIONS)],
            'status'                 => ['required', Rule::in(MrpKueri::STATUS_OPTIONS)],
            'pic'                    => ['nullable', 'string', 'max:255'],
            'respon'                 => ['nullable', 'string', 'max:4000'],
            'waktu_update'           => ['nullable', 'date'],
            'waktu_selesai'          => ['nullable', 'date'],
            'realisasi_penyelesaian' => ['nullable', 'string', 'max:100'],
            'apakah_insiden'         => ['boolean'],
        ], [
            'waktu_masuk.required'            => 'Waktu masuk kueri wajib diisi.',
            'cakupan_layanan.required'        => 'Cakupan Layanan Terkait wajib diisi.',
            'id_pengguna.required'            => 'ID Pengguna (NIK / NIP) wajib diisi.',
            'kanal_masuk.required'            => 'Kanal Masuk wajib dipilih.',
            'kanal_masuk_lainnya.required_if' => 'Deskripsi nama kanal yang masuk wajib diisi jika memilih Lain-lain.',
            'judul.required'                  => 'Judul kueri wajib diisi.',
            'deskripsi.required'              => 'Deskripsi kueri wajib diisi.',
        ]);

        DB::transaction(function () {
            $insidenId = null;

            if ($this->apakah_insiden) {
                if ($this->mode_insiden === 'create_new' || ! $this->mrp_insiden_id) {
                    $newInsiden = MrpInsiden::create([
                        'mrp_konteks_id'    => $this->konteks->id,
                        'waktu_terdeteksi'  => $this->waktu_masuk,
                        'deskripsi_insiden' => trim($this->judul) . ' — ' . trim($this->deskripsi),
                        'prioritas'         => filled($this->urgensi) ? $this->urgensi : MrpInsiden::PRIORITAS_TINGGI,
                        'status'            => MrpInsiden::STATUS_DILAPORKAN,
                        'created_by'        => auth()->id(),
                        'updated_by'        => auth()->id(),
                    ]);
                    $insidenId = $newInsiden->id;
                } else {
                    $validInsiden = MrpInsiden::where('mrp_konteks_id', $this->konteks->id)
                        ->find($this->mrp_insiden_id);
                    $insidenId = $validInsiden?->id;
                }
            }

            $kanalFinal = $this->kanal_masuk === MrpKueri::KANAL_LAIN_LAIN
                ? trim($this->kanal_masuk_lainnya)
                : trim($this->kanal_masuk);

            $payload = [
                'mrp_konteks_id'         => $this->konteks->id,
                'mrp_insiden_id'         => $insidenId,
                'waktu_masuk'            => $this->waktu_masuk,
                'cakupan_layanan'        => trim($this->cakupan_layanan),
                'id_pengguna'            => trim($this->id_pengguna),
                'email'                  => filled($this->email) ? trim($this->email) : null,
                'no_hp'                  => filled($this->no_hp) ? trim($this->no_hp) : null,
                'kanal_masuk'            => $kanalFinal,
                'judul'                  => trim($this->judul),
                'jenis'                  => $this->jenis,
                'deskripsi'              => trim($this->deskripsi),
                'bukti_tambahan'         => filled($this->bukti_tambahan) ? trim($this->bukti_tambahan) : 'Tidak ada',
                'url_bukti'              => filled($this->url_bukti) ? trim($this->url_bukti) : null,
                'urgensi'                => filled($this->urgensi) ? $this->urgensi : null,
                'status'                 => $this->status,
                'pic'                    => filled($this->pic) ? trim($this->pic) : null,
                'respon'                 => filled($this->respon) ? trim($this->respon) : null,
                'waktu_update'           => filled($this->waktu_update) ? $this->waktu_update : null,
                'waktu_selesai'          => filled($this->waktu_selesai) ? $this->waktu_selesai : null,
                'realisasi_penyelesaian' => filled($this->realisasi_penyelesaian) ? trim($this->realisasi_penyelesaian) : null,
                'apakah_insiden'         => $this->apakah_insiden,
            ];

            if ($this->kueri && $this->kueri->exists) {
                $this->kueri->update($payload);
                session()->flash('success', 'Data Kueri (' . $this->kueri->id_kueri . ') berhasil diperbarui.');
            } else {
                $payload['created_by'] = auth()->id();
                $payload['updated_by'] = auth()->id();
                $this->kueri = MrpKueri::create($payload);
                session()->flash('success', 'Data Kueri baru (' . $this->kueri->id_kueri . ') berhasil ditambahkan.');
            }
        });

        $this->redirect(route('mrp.kueri.index', $this->konteks), navigate: true);
    }

    public function render()
    {
        $user = auth()->user();
        $availableKonteks = MrpKonteks::where('layanan_id', $this->konteks->layanan_id)
            ->orderByDesc('tahun_penilaian')
            ->get();

        $daftarInsiden = $this->konteks->insiden()->orderByDesc('id')->get();

        return view('livewire.mrp.kueri.form', [
            'isEditable'     => $this->konteks->isEditableBy($user),
            'jenisOptions'   => MrpKueri::JENIS_OPTIONS,
            'urgensiOptions' => MrpKueri::URGENSI_OPTIONS,
            'statusOptions'  => MrpKueri::STATUS_OPTIONS,
            'kanalOptions'   => MrpKueri::KANAL_MASUK_OPTIONS,
            'daftarInsiden'  => $daftarInsiden,
            'breadcrumb'     => [
                'Manajemen Relasi Pengguna' => $user->isAdmin()
                    ? route('admin.review.mrp.konteks', $this->konteks->layanan_id)
                    : route('konteks-mrp.index'),
                'Konteks ' . $this->konteks->tahun_penilaian => route('konteks-mrp.form', $this->konteks),
                'Form 3a: Kueri & Keluhan' => route('mrp.kueri.index', $this->konteks),
                $this->kueri?->exists ? 'Edit ' . $this->kueri->id_kueri : 'Tambah Kueri' => null,
            ],
        ])->layout('components.layouts.app', [
            'mrpKonteks'       => $this->konteks,
            'availableKonteks' => $availableKonteks,
        ]);
    }
}
