<?php

namespace App\Livewire\Mkb\Bia;

use App\Models\MkbAnalisisDampak;
use App\Models\MkbKonteks;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class AnalisisDampakIndex extends Component
{
    public MkbKonteks $konteks;
    public bool $showTemplateModal = false;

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

    public static function getStandardScenarios(string $instansi = 'Perangkat Daerah'): array
    {
        return [
            'internet_putus' => [
                'judul_singkat' => 'Koneksi Internet Kantor Pelayanan Terputus',
                'potensi_insiden' => 'Koneksi internet di lokasi pelayanan terputus sehingga petugas tidak dapat mengakses aplikasi layanan secara online',
                'modul_terkait' => 'Modul Verifikasi Berkas & Layanan Loket',
                'mtpd' => '8 jam',
                'rto' => '4 jam',
                'rpo' => '0 jam (data tetap tersimpan di server pusat)',
                'mbco' => 'Pelayanan penerimaan dan pemeriksaan berkas tetap berjalan minimal 60% menggunakan koneksi cadangan atau formulir penerimaan sementara.',
                'kategori_dampak' => 'Menengah',
                'prioritas_pemulihan' => 6,
                'dep_manusia' => 'Petugas pelayanan, verifikator, dan teknisi jaringan lokal',
                'dep_informasi_data' => 'Formulir permohonan dan daftar checklist persyaratan',
                'dep_bangunan_lingkungan' => 'Ruang pelayanan / loket',
                'dep_fasilitas_peralatan' => 'Komputer kerja, modem seluler/hotspot cadangan',
                'dep_sistem_tik' => 'Jaringan LAN/Wi-Fi kantor dan koneksi ISP',
                'dep_transportasi' => 'Tidak berdampak langsung',
                'dep_pembiayaan_anggaran' => 'Pulsa/paket data internet cadangan operasional',
                'dep_mitra_pemasok' => 'Penyedia Layanan Internet (ISP) & Dinas Kominfo',
                'kategori_keberlangsungan' => 'BCP',
                'skenario_1' => 'Mengalihkan koneksi perangkat kerja ke jaringan internet cadangan (modem seluler/hotspot operasional) untuk memproses permohonan prioritas.',
                'skenario_2' => 'Jika koneksi cadangan terbatas, menerima berkas secara manual menggunakan tanda terima sementara dan mencatat pada lembar kerja lokal.',
                'skenario_3' => 'Setelah internet kantor pulih, mengunggah seluruh berkas dan hasil verifikasi sementara ke dalam aplikasi.',
            ],
            'perangkat_kerja_rusak' => [
                'judul_singkat' => 'Komputer / Perangkat Kerja Pelayanan Rusak atau Listrik Padam',
                'potensi_insiden' => 'Komputer pelayanan atau fasilitas ruang loket tidak dapat digunakan karena kerusakan perangkat atau pemadaman listrik lokal',
                'modul_terkait' => 'Modul Pelayanan Loket & Pemeriksaan Dokumen',
                'mtpd' => '8 jam',
                'rto' => '4 jam',
                'rpo' => '0 jam',
                'mbco' => 'Pelayanan tetap berjalan minimal 50% menggunakan laptop cadangan atau ruang kerja alternatif.',
                'kategori_dampak' => 'Menengah',
                'prioritas_pemulihan' => 7,
                'dep_manusia' => 'Petugas loket, verifikator, dan teknisi sarana prasarana',
                'dep_informasi_data' => 'Akun petugas dan dokumen permohonan',
                'dep_bangunan_lingkungan' => 'Ruang pelayanan alternatif & kelistrikan gedung (UPS/Genset)',
                'dep_fasilitas_peralatan' => 'Laptop cadangan, printer, scanner, dan UPS',
                'dep_sistem_tik' => 'Akses aplikasi berbasis web',
                'dep_transportasi' => 'Perpindahan perangkat ke ruang alternatif bila diperlukan',
                'dep_pembiayaan_anggaran' => 'Biaya operasional genset/perbaikan perangkat',
                'dep_mitra_pemasok' => 'Bagian Umum / Pengelola Gedung',
                'kategori_keberlangsungan' => 'BCP',
                'skenario_1' => 'Menyalakan sumber listrik cadangan (UPS/Genset) dan mengganti perangkat yang bermasalah dengan laptop cadangan.',
                'skenario_2' => 'Memindahkan titik pelayanan ke ruang alternatif apabila ruang utama belum kondusif.',
                'skenario_3' => 'Mengembalikan operasional ke perangkat dan ruang pelayanan utama setelah perbaikan selesai.',
            ],
            'integrasi_eksternal_terganggu' => [
                'judul_singkat' => 'Gangguan Integrasi Sistem Eksternal (TTE / Dukcapil / OSS)',
                'potensi_insiden' => 'Layanan integrasi pihak ketiga (seperti validasi NIK atau Tanda Tangan Elektronik / TTE) mengalami gangguan sehingga proses akhir tertunda',
                'modul_terkait' => 'Modul Validasi Data & Penerbitan Dokumen TTE',
                'mtpd' => '8 jam',
                'rto' => '4 jam',
                'rpo' => '1 jam',
                'mbco' => 'Permohonan tetap diterima dan diverifikasi hingga tahap akhir (minimal 70%), menunggu layanan integrasi kembali normal untuk pengesahan.',
                'kategori_dampak' => 'Tinggi',
                'prioritas_pemulihan' => 5,
                'dep_manusia' => 'Petugas verifikasi, pejabat penandatangan, dan admin aplikasi',
                'dep_informasi_data' => 'Data permohonan terverifikasi dan antrean dokumen siap tanda tangan',
                'dep_bangunan_lingkungan' => 'Ruang kerja operasional',
                'dep_fasilitas_peralatan' => 'Komputer kerja',
                'dep_sistem_tik' => 'API Gateway, konektor integrasi, dan layanan TTE',
                'dep_transportasi' => 'Tidak berdampak langsung',
                'dep_pembiayaan_anggaran' => 'Tidak memerlukan biaya tambahan',
                'dep_mitra_pemasok' => 'BSrE BSSN / Dukcapil / Dinas Kominfo',
                'kategori_keberlangsungan' => 'Hybrid',
                'skenario_1' => 'Menyimpan permohonan yang telah lolos verifikasi ke dalam antrean tunggu (queue) dan memberi notifikasi status kepada pemohon.',
                'skenario_2' => 'Untuk permohonan bersifat sangat mendesak, menerbitkan surat keterangan/dokumen sementara sesuai kewenangan kepala perangkat daerah.',
                'skenario_3' => 'Memproses tanda tangan elektronik dan sinkronisasi data secara bertahap (batch) segera setelah koneksi integrasi pulih.',
            ],
            'server_aplikasi_gagal' => [
                'judul_singkat' => 'Server Aplikasi Mengalami Kegagalan (Aplikasi Tidak Bisa Diakses)',
                'potensi_insiden' => 'Server aplikasi utama mengalami kegagalan sistem atau overload sehingga halaman layanan tidak dapat diakses oleh pengguna',
                'modul_terkait' => 'Seluruh Modul Aplikasi Layanan',
                'mtpd' => '6 jam',
                'rto' => '2 jam',
                'rpo' => '1 jam',
                'mbco' => 'Layanan informasi dan penerimaan permohonan darurat tetap berjalan minimal 50% melalui kanal alternatif sementara server dipulihkan.',
                'kategori_dampak' => 'Tinggi',
                'prioritas_pemulihan' => 3,
                'dep_manusia' => 'Administrator aplikasi, administrator server Diskominfo, dan petugas pelayanan',
                'dep_informasi_data' => 'Source code aplikasi, konfigurasi environment, dan log sistem',
                'dep_bangunan_lingkungan' => 'Pusat Data (Data Center) & ruang pelayanan',
                'dep_fasilitas_peralatan' => 'Server fisik/virtual machine cadangan',
                'dep_sistem_tik' => 'Web server, application server, dan load balancer',
                'dep_transportasi' => 'Akses remote VPN atau kunjungan ke Pusat Data',
                'dep_pembiayaan_anggaran' => 'Anggaran pemeliharaan infrastruktur TIK',
                'dep_mitra_pemasok' => 'Dinas Kominfo / Penyedia Cloud',
                'kategori_keberlangsungan' => 'DRP',
                'skenario_1' => 'Tim teknis melakukan restart layanan aplikasi atau perbaikan konfigurasi pada server utama sementara petugas melayani melalui kanal darurat.',
                'skenario_2' => 'Jika server utama belum pulih dalam 1 jam, mengaktifkan virtual machine (VM) aplikasi cadangan dan mengarahkan trafik ke server cadangan.',
                'skenario_3' => 'Melakukan verifikasi fungsi aplikasi bersama pemilik layanan dan mengembalikan operasional normal.',
            ],
            'database_rusak' => [
                'judul_singkat' => 'Basis Data (Database) Rusak / Tidak Dapat Diakses',
                'potensi_insiden' => 'Basis data utama mengalami korupsi data atau kegagalan layanan sehingga aplikasi tidak dapat membaca maupun menyimpan transaksi',
                'modul_terkait' => 'Basis Data Utama & Seluruh Modul Transaksi',
                'mtpd' => '4 jam',
                'rto' => '2 jam',
                'rpo' => '1 jam',
                'mbco' => 'Penerimaan permohonan prioritas dicatat pada lembar registrasi sementara (minimal 50%) sembari proses restore database dilakukan.',
                'kategori_dampak' => 'Sangat Tinggi',
                'prioritas_pemulihan' => 2,
                'dep_manusia' => 'Database Administrator (DBA), admin aplikasi, dan petugas pencatatan',
                'dep_informasi_data' => 'File backup database terbaru dan log transaksi',
                'dep_bangunan_lingkungan' => 'Pusat Data / Lokasi Server Cadangan',
                'dep_fasilitas_peralatan' => 'Server database dan media penyimpanan backup',
                'dep_sistem_tik' => 'DBMS (MySQL/PostgreSQL), sistem backup otomatis',
                'dep_transportasi' => 'Akses remote aman ke server database',
                'dep_pembiayaan_anggaran' => 'Dukungan operasional infrastruktur data',
                'dep_mitra_pemasok' => 'Dinas Kominfo',
                'kategori_keberlangsungan' => 'DRP',
                'skenario_1' => 'Mengisolasi koneksi aplikasi ke database untuk mencegah kerusakan lebih lanjut dan memeriksa integritas tabel.',
                'skenario_2' => 'Mengaktifkan database replika/cadangan atau melakukan pemulihan (restore) dari salinan backup terakhir sesuai target RPO.',
                'skenario_3' => 'Memvalidasi kecocokan data transaksi terakhir dan menginput ulang transaksi yang tercatat manual selama gangguan.',
            ],
            'pusat_data_down' => [
                'judul_singkat' => 'Pusat Data (Data Center) Utama Mengalami Gangguan Total',
                'potensi_insiden' => 'Pusat data utama tidak tersedia akibat gangguan listrik skala besar, pendingin, atau jaringan inti sehingga seluruh sistem mati',
                'modul_terkait' => 'Seluruh Sistem Aplikasi, Database & Jaringan Inti',
                'mtpd' => '4 jam',
                'rto' => '2 jam',
                'rpo' => '1 jam',
                'mbco' => 'Layanan dialihkan ke lingkungan pemulihan bencana (DRC) dan pelayanan manual darurat berjalan minimal 60%.',
                'kategori_dampak' => 'Sangat Tinggi',
                'prioritas_pemulihan' => 1,
                'dep_manusia' => 'Tim Tanggap Insiden, Tim Pemulihan TIK Diskominfo, dan Tim Operasional OPD',
                'dep_informasi_data' => 'Replika aplikasi dan salinan backup database offsite/DRC',
                'dep_bangunan_lingkungan' => 'Lokasi pusat data cadangan (DRC / Cloud)',
                'dep_fasilitas_peralatan' => 'Infrastruktur server DRC dan perangkat kerja petugas',
                'dep_sistem_tik' => 'Server DRC, jaringan WAN/VPN, dan manajemen DNS',
                'dep_transportasi' => 'Mobilisasi tim teknis ke lokasi pusat data bila diperlukan',
                'dep_pembiayaan_anggaran' => 'Anggaran darurat operasional pusat data',
                'dep_mitra_pemasok' => 'Dinas Kominfo, PLN, dan Penyedia Cloud/DRC',
                'kategori_keberlangsungan' => 'DRP',
                'skenario_1' => 'Ketua Tim Tanggap Insiden menetapkan status darurat dan memerintahkan pengaktifan DRP pada lokasi cadangan (DRC) serta BCP pada loket.',
                'skenario_2' => 'Tim teknis mengaktifkan server aplikasi & database di DRC lalu mengarahkan domain/DNS layanan ke IP server DRC.',
                'skenario_3' => 'Setelah pusat data utama pulih dan stabil, melakukan sinkronisasi balik (failback) data dari DRC ke pusat data utama di luar jam kerja.',
            ],
            'serangan_siber' => [
                'judul_singkat' => 'Insiden Keamanan Siber (Ransomware / Malware / Defacement)',
                'potensi_insiden' => 'Sistem terkena serangan siber (malware/ransomware/akses ilegal) sehingga sistem harus diisolasi untuk pengamanan dan pembersihan',
                'modul_terkait' => 'Server Aplikasi, Penyimpanan Dokumen & Keamanan Sistem',
                'mtpd' => '6 jam',
                'rto' => '3 jam',
                'rpo' => '1 jam',
                'mbco' => 'Sistem terdampak diisolasi penuh; pelayanan masyarakat beralih ke prosedur manual/formulir sementara minimal 50%.',
                'kategori_dampak' => 'Sangat Tinggi',
                'prioritas_pemulihan' => 4,
                'dep_manusia' => 'Tim CSIRT/Keamanan Informasi Diskominfo, admin server, dan pengelola layanan',
                'dep_informasi_data' => 'Salinan backup bersih (offline/immutable backup) dan log audit keamanan',
                'dep_bangunan_lingkungan' => 'Pusat Data & Ruang Operasional',
                'dep_fasilitas_peralatan' => 'Server bersih pengganti (clean environment)',
                'dep_sistem_tik' => 'Firewall, WAF, sistem backup terisolasi, dan endpoint security',
                'dep_transportasi' => 'Koordinasi langsung tim CSIRT',
                'dep_pembiayaan_anggaran' => 'Anggaran penanganan insiden siber',
                'dep_mitra_pemasok' => 'Tim CSIRT Pemda / Dinas Kominfo / BSSN',
                'kategori_keberlangsungan' => 'Hybrid',
                'skenario_1' => 'Memutus akses jaringan ke server yang terindikasi terdampak agar serangan tidak menyebar, serta mengaktifkan layanan manual (BCP).',
                'skenario_2' => 'Membangun ulang aplikasi dan memulihkan data menggunakan salinan backup bersih pada server baru yang telah diperkuat keamanannya.',
                'skenario_3' => 'Melakukan uji keamanan bersama CSIRT sebelum membuka kembali akses layanan online kepada publik.',
            ],
            'penyimpanan_dokumen_terganggu' => [
                'judul_singkat' => 'Media Penyimpanan Lampiran Dokumen (Storage) Penuh / Terganggu',
                'potensi_insiden' => 'Media penyimpanan file lampiran (storage) mengalami gangguan atau kapasitas penuh sehingga pengguna gagal mengunggah berkas persyaratan',
                'modul_terkait' => 'Modul Unggah Berkas & Unduh Dokumen Output',
                'mtpd' => '8 jam',
                'rto' => '3 jam',
                'rpo' => '1 jam',
                'mbco' => 'Pendaftaran data tetap berjalan di aplikasi, sedangkan berkas lampiran diterima sementara melalui kanal alternatif.',
                'kategori_dampak' => 'Tinggi',
                'prioritas_pemulihan' => 8,
                'dep_manusia' => 'Administrator sistem penyimpanan dan petugas verifikasi berkas',
                'dep_informasi_data' => 'Arsip dokumen lampiran pemohon dan backup object storage',
                'dep_bangunan_lingkungan' => 'Pusat Data',
                'dep_fasilitas_peralatan' => 'Media penyimpanan (NAS / Object Storage / Disk Server)',
                'dep_sistem_tik' => 'File storage server dan layanan backup dokumen',
                'dep_transportasi' => 'Tidak berdampak langsung',
                'dep_pembiayaan_anggaran' => 'Penambahan kapasitas storage',
                'dep_mitra_pemasok' => 'Dinas Kominfo',
                'kategori_keberlangsungan' => 'DRP',
                'skenario_1' => 'Membersihkan file sementara/cache atau menambah alokasi ruang penyimpanan pada server utama.',
                'skenario_2' => 'Mengalihkan penyimpanan lampiran ke volume storage cadangan dan memulihkan file dari backup jika terjadi kerusakan disk.',
                'skenario_3' => 'Memvalidasi keterbacaan seluruh lampiran permohonan yang masuk dan menormalkan kembali layanan unggah.',
            ],
        ];
    }

    public function createFromTemplate(string $templateKey): void
    {
        $this->ensureEditable();
        $templates = self::getStandardScenarios($this->konteks->nama_instansi ?: 'Perangkat Daerah');
        if (! isset($templates[$templateKey])) {
            return;
        }

        $tpl = $templates[$templateKey];
        unset($tpl['judul_singkat']);

        $nextUrutan = ((int) $this->konteks->analisisDampak()->max('urutan')) + 1;

        $dampak = MkbAnalisisDampak::create(array_merge($tpl, [
            'mkb_konteks_id' => $this->konteks->id,
            'urutan' => $nextUrutan,
        ]));

        $this->showTemplateModal = false;
        $this->redirect(route('mkb.dampak.form', [$this->konteks, $dampak]), navigate: false);
    }

    public function loadAllTemplates(): void
    {
        $this->ensureEditable();
        $templates = self::getStandardScenarios($this->konteks->nama_instansi ?: 'Perangkat Daerah');
        $nextUrutan = ((int) $this->konteks->analisisDampak()->max('urutan')) + 1;

        foreach ($templates as $tpl) {
            unset($tpl['judul_singkat']);
            MkbAnalisisDampak::create(array_merge($tpl, [
                'mkb_konteks_id' => $this->konteks->id,
                'urutan' => $nextUrutan++,
            ]));
        }

        $this->showTemplateModal = false;
        $this->dispatch('notify', message: '8 skenario gangguan standar OPD berhasil ditambahkan. Silakan tinjau atau sesuaikan.', title: 'Skenario Dimuat');
    }

    public function deleteDampak(int $id): void
    {
        $this->ensureEditable();

        $dampak = MkbAnalisisDampak::where('mkb_konteks_id', $this->konteks->id)->findOrFail($id);
        $dampak->delete();

        $this->dispatch('notify', message: 'Skenario analisis dampak bisnis berhasil dihapus.', title: 'Berhasil Dihapus');
    }

    public function render()
    {
        $user = auth()->user();
        $availableKonteks = MkbKonteks::where('layanan_id', $this->konteks->layanan_id)
            ->orderByDesc('tahun_penilaian')
            ->get();

        $items = $this->konteks->analisisDampak()
            ->with('strategiPemulihan')
            ->orderByRaw('CASE WHEN prioritas_pemulihan IS NULL THEN 1 ELSE 0 END')
            ->orderBy('prioritas_pemulihan')
            ->orderBy('urutan')
            ->get();

        return view('livewire.mkb.bia.dampak-index', [
            'isEditable'  => $this->konteks->isEditableByOperator() && ! $user->isAdmin(),
            'items'       => $items,
            'templates'   => self::getStandardScenarios($this->konteks->nama_instansi ?: 'Perangkat Daerah'),
            'breadcrumb'  => [
                'Manajemen Keberlangsungan' => $user->isAdmin()
                    ? route('admin.review.mkb.konteks', $this->konteks->layanan_id)
                    : route('konteks-mkb.index'),
                'Konteks ' . $this->konteks->tahun_penilaian => route('konteks-mkb.form', $this->konteks),
                'Formulir 10: Analisis Dampak Bisnis (BIA 1.1)' => null,
            ],
        ])->layout('components.layouts.app', [
            'mkbKonteks'       => $this->konteks,
            'availableKonteks' => $availableKonteks,
        ]);
    }
}
