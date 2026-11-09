<?php

namespace App\Livewire\Mkb\UjiCoba;

use App\Models\MkbEvaluasi;
use App\Models\MkbKonteks;
use App\Models\MkbStrategiPemulihan;
use App\Models\MkbUjiCoba;
use App\Models\MkbUjiCobaLangkah;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class UjiCobaIndex extends Component
{
    public MkbKonteks $konteks;

    public function mount(MkbKonteks $konteks): void
    {
        $this->konteks = $konteks;
    }

    private function ensureEditable(): void
    {
        $user = auth()->user();
        if (! $user || $user->isAdmin() || ! $this->konteks->isEditableByOperator()) {
            abort(403, 'Dokumen dalam mode read-only.');
        }
    }

    public function generateFromStrategi(int $strategiId): void
    {
        $this->ensureEditable();

        $strategi = MkbStrategiPemulihan::with('analisisDampak')
            ->whereHas('analisisDampak', fn ($q) => $q->where('mkb_konteks_id', $this->konteks->id))
            ->findOrFail($strategiId);

        $dampak = $strategi->analisisDampak;
        $kat = $strategi->kategori_pemulihan ?: ($dampak?->kategori_keberlangsungan ?: 'BCP');
        $nextNum = $this->konteks->ujiCoba()->withTrashed()->count() + 1;
        $kode = sprintf('UCB-%s-%02d', strtoupper($kat), $nextNum);

        $ujiCoba = DB::transaction(function () use ($strategi, $dampak, $kat, $kode) {
            $uji = MkbUjiCoba::create([
                'mkb_konteks_id' => $this->konteks->id,
                'mkb_strategi_pemulihan_id' => $strategi->id,
                'kode_referensi' => $kode,
                'judul_skenario' => 'Skenario Uji Coba '.$kat.': '.($strategi->jenis_kejadian ?: 'Pemulihan Layanan'),
                'daftar_insiden' => $dampak?->potensi_insiden ?: $strategi->jenis_kejadian,
                'jenis_kejadian' => $strategi->jenis_kejadian,
                'tujuan_uji' => 'Menguji kesiapan tim, prosedur operasional darurat, dan ketepatan waktu pemulihan agar memenuhi target RTO ('.($dampak?->rto ?: '4 jam').').',
                'jenis_uji' => $kat === 'BCP' ? 'Tabletop Exercise (Diskusi Simulasi) & Simulasi Operasional' : 'Simulasi Pemulihan Teknis (Failover / Restore Backup)',
                'tanggal_uji' => now()->toDateString(),
                'target_rto' => $dampak?->rto ?: '4 jam',
                'kriteria_keberhasilan' => 'Seluruh tahapan pemulihan berhasil dijalankan dalam batas waktu RTO ('.($dampak?->rto ?: '4 jam').'), kapasitas pelayanan minimum ('.($dampak?->mbco ?: 'MBCO').') terpenuhi, dan data tervalidasi.',
            ]);

            foreach (UjiCobaForm::getDefaultLangkahTemplates($kat, $dampak?->rto ?: '4 jam') as $idx => $step) {
                MkbUjiCobaLangkah::create(array_merge($step, [
                    'mkb_uji_coba_id' => $uji->id,
                    'urutan' => $idx + 1,
                ]));
            }

            $rtoText = $dampak?->rto ?: '4 jam';
            MkbEvaluasi::create([
                'mkb_uji_coba_id' => $uji->id,
                'urutan' => 1,
                'kode_referensi_uji' => $kode,
                'hasil_uji_ringkasan' => 'Pemulihan layanan berhasil diselesaikan dalam batas waktu target RTO ('.$rtoText.') dan pelayanan alternatif berjalan sesuai MBCO.',
                'pembelajaran' => 'Koordinasi cepat antara petugas pelayanan dan tim teknis sangat menentukan kecepatan pengalihan layanan serta ketepatan pemulihan data.',
                'kendala_hambatan' => 'Sebagian petugas baru masih memerlukan panduan singkat saat mengisi formulir penerimaan sementara dan rekonsiliasi data.',
                'rekomendasi_perbaikan' => 'Menyusun lembar panduan ringkas (1 halaman) di meja pelayanan serta menjadwalkan simulasi rutin setiap semester.',
                'jenis_perbaikan' => 'SOP, Panduan Kerja & Pelatihan Personel',
                'penanggung_jawab' => 'Koordinator Operasional & Pengelola Aplikasi '.($this->konteks->nama_instansi ?: 'OPD'),
                'target_waktu' => 'Triwulan Berikutnya',
                'status_tindak_lanjut' => 'Direncanakan',
                'catatan' => 'Hasil evaluasi dilaporkan kepada Kepala Perangkat Daerah untuk pemutakhiran dokumen MKB.',
            ]);

            return $uji;
        });

        $this->redirect(route('mkb.uji-coba.form', [$this->konteks, $ujiCoba]), navigate: false);
    }

    public function deleteUjiCoba(int $id): void
    {
        $this->ensureEditable();

        $uji = MkbUjiCoba::where('mkb_konteks_id', $this->konteks->id)->findOrFail($id);
        $uji->delete();

        $this->dispatch('notify', message: 'Skenario uji coba berhasil dihapus.', title: 'Berhasil Dihapus');
    }

    public function render()
    {
        $user = auth()->user();
        $availableKonteks = MkbKonteks::where('layanan_id', $this->konteks->layanan_id)
            ->orderByDesc('tahun_penilaian')
            ->get();

        $items = $this->konteks->ujiCoba()
            ->with(['strategiPemulihan.analisisDampak', 'evaluasi'])
            ->withCount(['langkah', 'evaluasi'])
            ->latest('id')
            ->get();

        $strategis = MkbStrategiPemulihan::with('analisisDampak')
            ->whereHas('analisisDampak', fn ($q) => $q->where('mkb_konteks_id', $this->konteks->id))
            ->orderBy('urutan')
            ->get();

        return view('livewire.mkb.uji-coba.index', [
            'isEditable' => $this->konteks->isEditableByOperator() && ! $user->isAdmin(),
            'items' => $items,
            'strategis' => $strategis,
            'breadcrumb' => [
                'Manajemen Keberlangsungan' => $user->isAdmin()
                    ? route('admin.review.mkb.konteks', $this->konteks->layanan_id)
                    : route('konteks-mkb.index'),
                'Konteks '.$this->konteks->tahun_penilaian => route('konteks-mkb.form', $this->konteks),
                'Aspek 4: Uji Coba & Evaluasi (Form 12 & 13)' => null,
            ],
        ])->layout('components.layouts.app', [
            'mkbKonteks' => $this->konteks,
            'availableKonteks' => $availableKonteks,
        ]);
    }
}
