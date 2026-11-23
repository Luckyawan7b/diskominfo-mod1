# SITERA — Sistem Informasi Terintegrasi Layanan Pemerintah Daerah

**SITERA** adalah aplikasi tata kelola layanan pemerintahan digital berbasis kerangka Sistem Pemerintahan Berbasis Elektronik (SPBE) untuk **Pemerintah Daerah / Dinas (Perangkat Daerah)** yang dikelola oleh Dinas Komunikasi dan Informatika (Diskominfo).

Saat ini SITERA telah mengimplementasikan secara penuh **Katalog Layanan SPBE** beserta **5 Modul Manajemen Utama** dan **Sistem Ekspor Kertas Kerja Excel (`.xlsx`) & Bundel Layanan (`.zip`)**:
1. **Modul 1 — Manajemen Risiko (MR)** (`/manajemen-risiko`)
2. **Modul 2 — Manajemen Pengetahuan (MPN)** (`/manajemen-pengetahuan`)
3. **Modul 3 — Manajemen Perubahan (MPR)** (`/manajemen-perubahan`)
4. **Modul 4 — Manajemen Keberlangsungan Bisnis (MKB / BCP–DRP)** (`/manajemen-keberlangsungan`)
5. **Modul 5 — Manajemen Relasi Pengguna (MRP)** (`/manajemen-relasi`)

---

## ⚙️ Tech Stack Utama

- **Backend & Framework**: PHP `^8.3`, Laravel `^13.17`
- **Full-stack Reactive UI**: Livewire `^4.4`
- **Frontend & Styling**: Tailwind CSS `^4.0`, Vite `^8.0` (mendukung tema Terang & Gelap / *Dark & Light Mode*)
- **Export Engine**: `phpoffice/phpspreadsheet` (`^5.11`) + PHP Native `ZipArchive`
- **Testing Suite**: PHPUnit `^12.5` (Unit & Feature Tests mencakup seluruh 5 modul, ekspor dokumen, autentikasi, dan manajemen layanan)

---

## 📌 Konteks Penting & Catatan Arsitektur

Dokumen ini memuat catatan arsitektur dan riwayat keputusan bisnis/teknis agar pengembang maupun agen AI memahami konteks sistem terkini dan tidak mengembalikan kode ke pola prototipe lama.

---

### 1. Entitas Tingkat "Dinas / Perangkat Daerah" (Bukan "Desa")
- **Latar Belakang**: Prototipe awal aplikasi menggunakan entitas `desa` (`desa_id`). Aplikasi resmi ditujukan untuk tingkat **Dinas / OPD (Organisasi Perangkat Daerah)**.
- **Struktur Database**:
  - Tabel `desa` dan semua kolom `desa_id` telah **dihapus sepenuhnya**.
  - Tabel `users` memiliki kolom `nama_dinas` (varchar 191), `alias` (varchar 191, contoh: `Diskominfo`, `Bappeda`, `Dinkes`), `penanggung_jawab`, dan `no_hp`.
  - Tabel `layanans` menyimpan katalog layanan SPBE (27+ atribut termasuk `unit_pelaksana`, `status_layanan`, serta mendukung `SoftDeletes` + `deleted_by`).
  - Seluruh tabel konteks modul (`mr_konteks`, `mpn_konteks`, `mpr_konteks`, `mkb_konteks`, `mrp_konteks`) terhubung langsung ke `layanans` via `layanan_id` dengan kombinasi unik `(layanan_id, tahun_penilaian)` untuk mendukung pencatatan **multi-tahun**.

---

### 2. Sistem CRUD Langsung Tanpa Alur Approval / Penolakan Bertingkat
- **Keputusan Bisnis**:
  - Sistem tidak menggunakan alur persetujuan bertingkat (`draft` → `submitted` → `approved` / `rejected` → `archived`).
  - Perangkat Daerah (Operator) maupun Admin menginput dan memperbarui data yang **langsung bersifat aktif/final**, namun **selalu dapat diedit kapan saja (CRUD standar)**.
  - Evaluasi atau asistensi dilakukan secara langsung oleh Admin melalui halaman **Monitoring Admin** (`/admin/review`) atau hasil unduhan kertas kerja Excel.
- **Konsekuensi Teknis**:
  - Seluruh model konteks mengimplementasikan `App\Contracts\HasLayananContext` di mana `isEditableByOperator()` selalu mengembalikan `true`.
  - Middleware `konteks.access` (`App\Http\Middleware\EnsureKonteksAccessible`) memvalidasi kepemilikan layanan (`layanan->created_by === auth()->id()`) untuk Operator dan memberikan akses lintas OPD untuk Admin.

---

### 3. Modul 1: Manajemen Risiko (MR)
- **Navigasi & Hub Konteks (`/manajemen-risiko`)**:
  - Mengakses Manajemen Risiko dari Dashboard Layanan mengarahkan pengguna ke **Daftar Konteks Risiko** (`KonteksIndex`) yang difilter berdasarkan `session('active_layanan_id')`.
  - Pembuatan konteks tahun penilaian baru dilakukan lewat modal di halaman daftar konteks.
  - Setiap konteks memiliki halaman **Hub Konteks MR** (`KonteksMrHub`) untuk mengakses:
    1. Penetapan Konteks (`KonteksForm`)
    2. Sasaran UPR & Indikator Kinerja (`SasaranForm`)
    3. Struktur Pelaksana (`StrukturPelaksanaForm`)
    4. Identifikasi, Analisis, Perlakuan, & Residual Risiko (`RisikoIndex` & `RisikoForm`)
    5. Layanan Digital / Kolom Tambahan SPBE (`LayananDigitalIndex`)
    6. Visualisasi Peta Risiko 5×5 (`PetaRisiko`)
    7. Pemantauan Berkala Semester 1 & 2 (`PemantauanForm`)
- **Kategori Risiko Teks Bebas**:
  - Tabel `ref_kategori_risiko` telah dihapus; kolom `kategori_risiko` pada `mr_risiko` menggunakan input teks biasa (`string`, nullable).
- **Otomatisasi via Observer & Calculator**:
  - `App\Observers\MrRisikoObserver`: Menghitung dan mengurutkan `prioritas_risiko` secara otomatis berdasarkan ranking `besaran_risiko DESC` (`level_kemungkinan` × `level_dampak` melalui `RiskMatrixCalculator`) dalam satu konteks yang sama.
  - `App\Observers\MrKolomTambahanObserver`: Otomatis membuat baris `mr_layanan_digital` saat `layanan_prioritas` pada `mr_kolom_tambahan` diset ke `'Prioritas'`, atau menghapusnya jika diubah dari `'Prioritas'`.
- **Skala Risiko MR**: Menggunakan **4 level** (`RiskMatrixCalculator::label()`: 1–4 Sangat Rendah/Rendah, 5–9, 10–16, 17–25 Sangat Tinggi).

---

### 4. Modul 2: Manajemen Pengetahuan (MPN)
- **Struktur Database (`/manajemen-pengetahuan`)**:
  - Tabel referensi: `ref_aspek_pemdi`, `ref_indikator_pemdi`, `ref_metode_pengolahan`.
  - Tabel utama: `mpn_konteks`, `mpn_indikator_capaian`, `mpn_evaluasi_indikator`, `mpn_pengetahuan`, `mpn_rencana_dokumentasi`.
  - Tabel transaksi siklus pengetahuan: `mpn_pengumpulan` (dilengkapi `nama_pengetahuan`, dukungan histori rantai revisi `revisi_dari_id`, `status_publikasi`, serta dropdown `lokasi_penyimpanan_lain` + `keterangan_lokasi_lainnya`), `mpn_pemanfaatan`, dan `mpn_alih_pengetahuan`.
- **Fitur Otomatis (Observers & Commands)**:
  - `App\Observers\MpnPengetahuanObserver`: Otomatis membuat atau menghapus baris `mpn_rencana_dokumentasi` berdasarkan status `apakah_terdokumentasi`.
  - `App\Observers\MpnPemanfaatanObserver`: Otomatis menghitung ulang rata-rata (`avg`) *rating* pemanfaatan dan memperbarui (`updateQuietly`) kolom `rating_pengetahuan` pada `mpn_pengumpulan`.
  - Command Artisan `php artisan mpn:migrasi-lokasi-penyimpanan` (mendukung `--dry-run`) untuk menormalisasi data lama lokasi penyimpanan ke format opsi resmi.

---

### 5. Modul 3: Manajemen Perubahan (MPR)
- **Struktur Database (`/manajemen-perubahan` — 30 migrasi `2025_03_01_000001`–`000030`)**:
  - **11 Tabel Referensi**: `ref_klasifikasi_perubahan`, `ref_lingkup_perubahan`, `ref_area_dampak_org`, `ref_indikator_area_dampak`, `ref_ukuran_kompleksitas`, `ref_strategi_it`, `ref_strategi_organisasi`, `ref_kegiatan_strategi_organisasi`, `ref_kategori_stakeholder`, `ref_jenis_resistensi`, `ref_tingkat_resistensi` (serta menggunakan ulang `ref_aspek_pemdi` & `ref_indikator_pemdi`).
  - **Tabel Inti & Formulir 1–2**: `mpr_konteks`, `mpr_analisis_prioritas` (+ pivot `mpr_prioritas_aspek`, `mpr_prioritas_indikator`), `mpr_perubahan` (induk formulir perubahan), `mpr_analisis_risiko` (Form 2A), `mpr_analisis_organisasi` + `mpr_org_area` + `mpr_org_area_indikator` (Form 2B), `mpr_persetujuan`.
  - **Tabel Formulir 3–5**: `mpr_implementasi`, `mpr_sumber_daya`, `mpr_indikator_keberhasilan`, `mpr_strategi`, `mpr_stakeholder`, `mpr_komunikasi`, `mpr_pelatihan`, `mpr_evaluasi`, `mpr_logbook` (bukti pelaksanaan memakai `mr_lampiran` polimorfik).
- **Aturan Bisnis & Service Pendukung**:
  - **ID Perubahan**: Format `MPR-{ALIAS}-{TAHUN}-{NNN}` (mis. `MPR-DISKOMINFO-2025-001`) melalui `App\Services\MprIdGenerator` (memperhitungkan data soft-deleted agar nomor tidak pernah dipakai ulang).
  - **Keunikan Kode Risiko 2A**: `App\Rules\KodeRisikoMprUnik` memastikan kode risiko tidak bentrok dengan `mr_risiko` maupun `mpr_analisis_risiko` aktif pada layanan yang sama.
  - **Skala Risiko MPR (3 Level)**: `RiskMatrixCalculator::labelMpr()` menggunakan 3 skala (1–5 Rendah, 6–16 Sedang, ≥17 Tinggi) — berbeda dengan MR 4 level.
  - **Service & Observer**: `MprAnalisisRisikoObserver` (kalkulasi `besaran_risiko` & sinkronisasi `layanan_id`), `MprKesimpulanOrganisasi` (formula kesimpulan kompleksitas & rekomendasi Form 2B), dan `MprAlurResolver` (penentu formulir wajib berdasarkan flag klasifikasi & lingkup perubahan).

---

### 6. Modul 4: Manajemen Keberlangsungan Bisnis (MKB — BCP / DRP)
- **Lingkup Modul (`/manajemen-keberlangsungan`)**: Mengelola dokumen *Business Continuity Plan* (BCP) dan *Disaster Recovery Plan* (DRP) layanan digital SPBE dari Formulir 1 s/d Formulir 13.
- **Struktur Database (14 migrasi `2025_04_01_000001`–`000014`)**:
  - **Referensi BIA**: `ref_kriteria_bia` (30 kriteria penilaian dalam 4 kategori dengan total bobot `144`, di-seed melalui `RefKriteriaBiaSeeder`).
  - **Formulir 1–8 (Penetapan Konteks, Tim, Komunikasi, Sumber Daya & TIK)**:
    - `mkb_konteks` (Formulir 1: Ruang lingkup & konteks MKB, opsional terhubung ke `mr_layanan_digital_id`, soft delete).
    - `mkb_tim` (Formulir 2–5: Struktur Tim MKB, Tim Tanggap Insiden, Tim Pemulihan Layanan, Tim Operasional).
    - `mkb_rencana_komunikasi` (Formulir 6) & `mkb_kontak` (Formulir 7: Kontak Internal & Eksternal).
    - `mkb_sumber_daya` (Formulir 8.1, 8.2, 8.3, 8.5: SDM, Fasilitas Operasional, TIK, Eksternal TI) & `mkb_akses_tik` (Formulir 8.4: Keperluan Akses TIK).
  - **Formulir 9 (Penilaian Kritikalitas BIA 1.0)**: `mkb_kritikalitas` (header rekapitulasi 1:1 dengan `mkb_konteks`) & `mkb_kritikalitas_detail` (rincian skor 30 kriteria).
  - **Formulir 10–11 (Analisis Dampak Bisnis BIA 1.1 & Strategi Pemulihan)**:
    - `mkb_analisis_dampak` (Formulir 10: Potensi insiden, MTPD, RTO, RPO, MBCO, kategori dampak, prioritas pemulihan, 8 dimensi ketergantungan, kategori keberlangsungan `BCP`/`DRP`/`Hybrid`, dan 3 skenario pemulihan bertahap; soft delete).
    - `mkb_strategi_pemulihan` (Formulir 11: Strategi Pemulihan / BCS, 1:1 dengan `mkb_analisis_dampak`).
  - **Formulir 12–13 (Uji Coba & Evaluasi)**:
    - `mkb_uji_coba` (Formulir 12: Skenario uji coba dengan `kode_referensi`, terhubung opsional ke `mkb_strategi_pemulihan_id`; soft delete) & `mkb_uji_coba_langkah` (tahapan langkah uji coba).
    - `mkb_evaluasi` (Formulir 13: Evaluasi pembelajaran, kendala, rekomendasi perbaikan, dan status tindak lanjut uji coba).
- **Kalkulator Kritikalitas BIA (`App\Services\MkbKritikalitasCalculator`)**:
  - Menghitung nilai tertimbang `(bobot / 100) * skor_pilihan`, menjumlahkan subtotal 4 kategori (`dampak_operasional`, `ketergantungan_pengguna`, `solusi_alternatif`, `ketergantungan_sistem`), menghitung persentase terhadap `TOTAL_BOBOT = 144.0`, dan menetapkan kesimpulan otomatis:
    - `>= 70%` → **`DRP`**
    - `40% – <70%` → **`BCP`**
    - `< 40%` → **`NON BCP/DRP`**

---

### 7. Modul 5: Manajemen Relasi Pengguna (MRP)
- **Lingkup Modul (`/manajemen-relasi`)**: Mengelola interaksi pengguna layanan, evaluasi SLA permintaan layanan, kueri/keluhan, manajemen insiden, dan manajemen masalah (Formulir 2, 3a, 3b, 3c).
- **Struktur Database (5 migrasi `2025_05_01_000001`–`000005`)**:
  - `mrp_konteks`: Konteks tahunan MRP per layanan (`unique(layanan_id, tahun_penilaian)`, soft delete).
  - `mrp_permintaan_layanan` (**Formulir 2**): Pencatatan pengajuan permintaan layanan (`id_request`), tanggapan permintaan (`status`, `pic`, `urgensi`, `tindakan`), serta evaluasi pencapaian SLA Waktu Respon dan Waktu Penyelesaian (`Tercapai` / `Belum Tercapai`; soft delete).
  - `mrp_kueri` (**Formulir 3a**): Pencatatan pertanyaan, keluhan, pelaporan, dan masukan pengguna (`id_kueri`), tanggapan/respon, waktu selesai, serta flag eskalasi `apakah_insiden` yang dapat ditautkan ke `mrp_insiden_id` (soft delete).
  - `mrp_insiden` (**Formulir 3b**): Manajemen insiden layanan (`id_insiden`), waktu terdeteksi, prioritas, diagnosa awal, eskalasi, tindakan, target & waktu selesai, flag `apakah_berulang`, serta tautan opsional ke `mrp_masalah_id` (soft delete).
  - `mrp_masalah` (**Formulir 3c**): Manajemen akar masalah (`id_masalah`), diagnosa & deskripsi akar masalah, prioritas, solusi sementara & permanen, status penyelesaian, serta flag `apakah_memerlukan_perubahan` (soft delete).
- **Generator ID & Kalkulasi Durasi (`App\Services\MrpIdGenerator`)**:
  - Menghasilkan kode unik otomatis berurutan per tahun (memperhitungkan data soft-deleted via `withTrashed()`):
    - Formulir 2 (Permintaan Layanan): `SR-{TAHUN}-{NNN}` (contoh: `SR-2026-001`)
    - Formulir 3a (Kueri): `Q-{TAHUN}-{NNN}` (contoh: `Q-2026-001`)
    - Formulir 3b (Manajemen Insiden): `INC-{TAHUN}-{NNN}` (contoh: `INC-2026-001`)
    - Formulir 3c (Manajemen Masalah): `PRB-{TAHUN}-{NNN}` (contoh: `PRB-2026-001`)
  - Menyediakan helper `MrpIdGenerator::hitungRealisasiWaktu($waktuMulai, $waktuSelesai)` yang memformat durasi penyelesaian secara otomatis ke bentuk `"X Jam YY Menit"`.

---

### 8. Fitur Export Kertas Kerja Excel (`.xlsx`) & Bundel Layanan (`.zip`)
- **Arsitektur Export (`App\Http\Controllers\ExportController` & `App\Services\Export\*`)**:
  - Dibangun di atas `phpoffice/phpspreadsheet` dengan kontrak `KonteksExcelExporter`, helper tata letak kedinasan `ExcelStyleHelper` (header identitas instansi, multi-row grouped header, pewarnaan sel matriks risiko 4-level MR & 3-level MPR, badge kesimpulan BIA MKB, serta hyperlink aktif untuk berkas lampiran), dan `ExportFilenameGenerator`.
  - Di-stream langsung ke browser (`response()->streamDownload()`) atau dihapus otomatis seusai unduhan (`deleteFileAfterSend(true)` untuk ZIP) sehingga tidak menumpuk di storage.
- **Daftar Endpoint & Exporter**:
  - `GET /export/mr/{konteks}` (`MrExcelExporter`): **5 Sheet** (`1. Konteks & Struktur`, `2. Sasaran UPR`, `3. Kertas Kerja Risiko`, `4. Peta Risiko 5x5`, `5. Pemantauan Risiko`).
  - `GET /export/mpn/{konteks}` (`MpnExcelExporter`): **4 Sheet** (`1. Form 1 Perencanaan`, `2. Form 2 Pengumpulan`, `3. Form 3 Pemanfaatan & Alih`, `4. Form 4 Evaluasi`).
  - `GET /export/mpr/{konteks}` (`MprExcelExporter`): **7 Sheet** (`1. Form 1.1 & 1.2 Prioritas`, `2. Form 1.3 Daftar Perubahan`, `3. Form 2.A Analisis Risiko`, `4. Form 2.B Dampak Organisasi`, `5. Form 3 Perencanaan`, `6. Form 4.0 Evaluasi`, `7. Form 5.0 Logbook`).
  - `GET /export/mkb/{konteks}` (`MkbExcelExporter`): **6 Sheet** (`1. Form 1-5 Konteks & Tim`, `2. Form 6-7 Kom & Kontak`, `3. Form 8 Sumber Daya & TIK`, `4. Form 9 Kritikalitas BIA 1.0`, `5. Form 10-11 BIA & Strategi`, `6. Form 12-13 Uji & Evaluasi`).
  - `GET /export/mrp/{konteks}` (`MrpExcelExporter`): **4 Sheet** (`1. Form 2 Permintaan Layanan`, `2. Form 3a Kueri`, `3. Form 3b Manajemen Insiden`, `4. Form 3c Manajemen Masalah`).
  - `GET /export/layanan/{layanan}/bundle` (`LayananBundleZipExporter` + `LayananDeskripsiExporter`): Mengemas `00_Deskripsi_Layanan_{NAMA_LAYANAN}.xlsx` beserta seluruh file `.xlsx` dari ke-5 modul (`01_MR_...`, `02_MPN_...`, `03_MPR_...`, `04_MKB_...`, `05_MRP_...`) lintas tahun yang ada pada layanan tersebut ke dalam satu arsip `BUNDEL_SPBE_{ALIAS_DINAS}_{NAMA_LAYANAN}.zip`.

---

### 9. Pengaturan Layanan, Tempat Sampah (17 Entitas), & Pembersihan Lampiran
- **Halaman Pengaturan Layanan (`App\Livewire\Layanan\LayananPengaturan`)**:
  - Diakses melalui tab `[5 Modul Manajemen] | [Pengaturan]` oleh operator pemilik layanan (`created_by === auth()->id()`).
  - Menampilkan 3 bagian: **Umum** (pengaturan cepat status & prioritas layanan), **Data 5 Modul** (rekapitulasi jumlah item dari ke-5 modul melalui `App\Services\LayananRingkasanData`), dan **Zona Berbahaya** (opsi non-destruktif **Hentikan Layanan** atau **Hapus Layanan** dengan konfirmasi berlapis ketik ulang nama layanan).
- **Tempat Sampah Terpusat Admin (`App\Livewire\Admin\TrashIndex` — `/admin/trash`)**:
  - Mencatat siapa yang menghapus data melalui kolom `deleted_by` (FK ke `users`).
  - Mendukung **Pulihkan (`restore`)** dan **Hapus Permanen (`forceDelete` dengan konfirmasi ketik ulang nama)** untuk **17 tab entitas**:
    1. `layanan` (`Layanan`)
    2. `mr_konteks` (`MrKonteks`)
    3. `mr_risiko` (`MrRisiko`)
    4. `mpn_konteks` (`MpnKonteks`)
    5. `mpn_pengetahuan` (`MpnPengetahuan`)
    6. `mpr_konteks` (`MprKonteks`)
    7. `mpr_perubahan` (`MprPerubahan`)
    8. `mpr_analisis_risiko` (`MprAnalisisRisiko`)
    9. `mkb_konteks` (`MkbKonteks`)
    10. `mkb_analisis_dampak` (`MkbAnalisisDampak`)
    11. `mkb_uji_coba` (`MkbUjiCoba`)
    12. `mrp_konteks` (`MrpKonteks`)
    13. `mrp_permintaan_layanan` (`MrpPermintaanLayanan`)
    14. `mrp_kueri` (`MrpKueri`)
    15. `mrp_insiden` (`MrpInsiden`)
    16. `mrp_masalah` (`MrpMasalah`)
    17. `user` (`User`)
- **Pembersihan Berkas Lampiran Polimorfik (`mr_lampiran`)**:
  - *Soft delete* pada `Layanan` maupun konteks induk tidak menghapus tabel anak sehingga saat dipulihkan (`restore`), 100% data kembali utuh.
  - Saat `Layanan` dihapus permanen (`forceDelete`), hook `Layanan::deleting` otomatis memanggil `App\Services\LampiranCleaner::untukLayanan()` untuk menghapus berkas fisik di disk `public` dan baris polimorfik `mr_lampiran` milik `MrRisiko`, `MrPemantauanRisiko`, dan `MprLogbook` sebelum cascade delete database dijalankan.
  - Tersedia pula command Artisan `php artisan lampiran:bersihkan-orphan` untuk membersihkan lampiran yatim (*orphan*).

---

### 10. Keamanan Autentikasi (Self-Hosted ALTCHA Proof-of-Work CAPTCHA)
- Halaman Login (`App\Livewire\Auth\Login`) dilengkapi verifikasi keamanan **ALTCHA Proof-of-Work (SHA-256)** melalui `App\Services\AltchaService`:
  - Berjalan **100% *self-hosted*** tanpa API pihak ketiga maupun koneksi internet.
  - Menggunakan tanda tangan HMAC-SHA256 berbasis `APP_KEY` dan *one-time nonce* di session untuk mencegah *replay attack*.
  - Dilengkapi *Rate Limiter* (`MAX_LOGIN_ATTEMPTS = 5`, `LOCKOUT_SECONDS = 60`) berdasarkan kombinasi email dan alamat IP.

---

## 🗄️ Struktur Migrasi Database (Total 84 File)

Seluruh skema database disusun secara terstruktur sesuai urutan dependensi *foreign key*:

```text
database/migrations/
├── 0001_01_01_000000_create_roles_table.php                 # [Core] Roles user (admin, operator)
├── 0001_01_01_000001_create_users_table.php                 # [Core] Users (role_id, nama_dinas, alias, softDeletes) + Auth tokens
├── 0001_01_01_000002_create_cache_table.php                 # [Core] Driver cache
├── 0001_01_01_000003_create_jobs_table.php                  # [Core] Driver queues
├── 2025_01_01_000001_create_layanans_table.php              # [Layanan] Katalog Layanan SPBE (27+ atribut, unit_pelaksana, softDeletes)
├── 2025_01_01_000002_create_ref_sasaran_nasional_table.php  # [MR] Referensi Sasaran Strategis Nasional
├── 2025_01_01_000003_create_mr_konteks_table.php            # [MR] Konteks Manajemen Risiko
├── 2025_01_01_000004_create_mr_struktur_pelaksana_table.php # [MR] Struktur pelaksana UPR
├── 2025_01_01_000005_create_mr_sasaran_upr_table.php        # [MR] Sasaran UPR
├── 2025_01_01_000006_create_mr_indikator_kinerja_table.php  # [MR] Indikator kinerja sasaran UPR
├── 2025_01_01_000007_create_mr_risiko_table.php             # [MR] Identifikasi & analisis risiko (kategori_risiko string)
├── 2025_01_01_000008_create_mr_risiko_perlakuan_table.php   # [MR] Rencana tindak perlakuan risiko
├── 2025_01_01_000009_create_mr_risiko_residual_table.php    # [MR] Risiko residual pasca perlakuan
├── 2025_01_01_000010_create_mr_kolom_tambahan_table.php     # [MR] Kolom tambahan SPBE Digital (Bagian E)
├── 2025_01_01_000011_create_mr_layanan_digital_table.php    # [MR] Layanan Digital Prioritas
├── 2025_01_01_000012_create_mr_pemantauan_risiko_table.php  # [MR] Pemantauan berkala Semester 1 & 2
├── 2025_01_01_000013_create_mr_lampiran_table.php           # [Shared] Bukti dukung polimorfik (MR & MPR Logbook)
├── 2025_01_01_000014_add_unique_constraint_to_mr_konteks_table.php # [MR] Unique (layanan_id, tahun_penilaian)
├── 2025_02_01_000001..000003_create_ref_*_table.php         # [MPN] Referensi Aspek Pemdi, Indikator Pemdi, Metode Pengolahan
├── 2025_02_01_000004_create_mpn_konteks_table.php           # [MPN] Konteks MPN
├── 2025_02_01_000005_create_mpn_indikator_capaian_table.php # [MPN] Indikator Capaian (Tabel 1a)
├── 2025_02_01_000006_create_mpn_evaluasi_indikator_table.php# [MPN] Evaluasi Indikator Capaian (Form 4)
├── 2025_02_01_000007_create_mpn_pengetahuan_table.php       # [MPN] Daftar Pengetahuan Kritis (Tabel 1b)
├── 2025_02_01_000008_create_mpn_rencana_dokumentasi_table.php # [MPN] Rencana Dokumentasi
├── 2025_02_01_000009_create_mpn_pengumpulan_table.php       # [MPN] Pengumpulan Pengetahuan (Form 2)
├── 2025_02_01_000010_create_mpn_pemanfaatan_table.php       # [MPN] Pemanfaatan Pengetahuan (Form 3A)
├── 2025_02_01_000011_create_mpn_alih_pengetahuan_table.php  # [MPN] Alih Pengetahuan (Form 3B)
├── 2025_03_01_000001..000011_create_ref_*_table.php         # [MPR] 11 tabel referensi Manajemen Perubahan
├── 2025_03_01_000012_create_mpr_konteks_table.php           # [MPR] Konteks MPR (Form 1.1)
├── 2025_03_01_000013..000015_create_mpr_*prioritas*_table.php # [MPR] Analisis Prioritas + pivot aspek & indikator (Form 1.2)
├── 2025_03_01_000016_create_mpr_perubahan_table.php         # [MPR] Dokumen Perubahan induk (Form 1.3)
├── 2025_03_01_000017_create_mpr_analisis_risiko_table.php   # [MPR] Analisis Risiko Perubahan (Form 2A)
├── 2025_03_01_000018..000020_create_mpr_*org*_table.php     # [MPR] Analisis Dampak Organisasi header, area, indikator (Form 2B)
├── 2025_03_01_000021_create_mpr_persetujuan_table.php       # [MPR] Persetujuan per tahapan
├── 2025_03_01_000022..000030_create_mpr_*_table.php         # [MPR] Form 3–5: implementasi, sumber daya, indikator keberhasilan, strategi, stakeholder, komunikasi, pelatihan, evaluasi, logbook
├── 2025_04_01_000001_create_ref_kriteria_bia_table.php      # [MKB] Referensi 30 Kriteria BIA (4 kategori, total bobot 144)
├── 2025_04_01_000002_create_mkb_konteks_table.php           # [MKB] Konteks & Ruang Lingkup MKB (Form 1)
├── 2025_04_01_000003_create_mkb_tim_table.php               # [MKB] Struktur 4 Jenis Tim MKB (Form 2–5)
├── 2025_04_01_000004_create_mkb_rencana_komunikasi_table.php# [MKB] Rencana Komunikasi (Form 6)
├── 2025_04_01_000005_create_mkb_kontak_table.php            # [MKB] Daftar Kontak Internal & Eksternal (Form 7)
├── 2025_04_01_000006_create_mkb_sumber_daya_table.php       # [MKB] Sumber Daya SDM, Fasilitas, TIK, Eksternal TI (Form 8.1–8.3, 8.5)
├── 2025_04_01_000007_create_mkb_akses_tik_table.php         # [MKB] Keperluan Akses TIK (Form 8.4)
├── 2025_04_01_000008..000009_create_mkb_kritikalitas*.php   # [MKB] Penilaian Kritikalitas BIA 1.0 header & 30 detail (Form 9)
├── 2025_04_01_000010_create_mkb_analisis_dampak_table.php   # [MKB] Analisis Dampak Bisnis BIA 1.1 (Form 10)
├── 2025_04_01_000011_create_mkb_strategi_pemulihan_table.php# [MKB] Strategi Pemulihan / BCS (Form 11)
├── 2025_04_01_000012..000013_create_mkb_uji_coba*.php       # [MKB] Skenario & Langkah Tahapan Uji Coba (Form 12)
├── 2025_04_01_000014_create_mkb_evaluasi_table.php          # [MKB] Evaluasi & Tindak Lanjut Uji Coba (Form 13)
├── 2025_05_01_000001_create_mrp_konteks_table.php           # [MRP] Konteks Tahunan Manajemen Relasi Pengguna
├── 2025_05_01_000002_create_mrp_permintaan_layanan_table.php# [MRP] Permintaan Layanan, Tanggapan & Evaluasi SLA (Form 2)
├── 2025_05_01_000003_create_mrp_masalah_table.php           # [MRP] Manajemen Masalah (Form 3c)
├── 2025_05_01_000004_create_mrp_insiden_table.php           # [MRP] Manajemen Insiden (Form 3b)
├── 2025_05_01_000005_create_mrp_kueri_table.php             # [MRP] Kueri, Keluhan, Masukan & Tanggapan (Form 3a)
├── 2026_09_21_043454_add_penanggung_jawab_dan_no_hp_ke_users_table.php
├── 2026_09_21_043953_add_deleted_by_to_soft_delete_tables.php
└── 2026_09_23..2026_09_29_*_mpn_pengumpulan*.php            # [MPN] Penyempurnaan status publikasi, histori revisi & nama pengetahuan
```

Referensi skema DDL dan rancangan ERD tambahan juga tersedia di folder `plan/` (seperti [Schema ERD Data modeler.sql](plan/Schema%20ERD%20Data%20modeler.sql), [rencana-erd-manajemen-pengetahuan.md](plan/rencana-erd-manajemen-pengetahuan.md), dan [rencana-erd-manajemen-relasi-pengguna.md](plan/rencana-erd-manajemen-relasi-pengguna.md)).

---

## 🚀 Setup, Command Artisan & Pengujian

### 1. Fresh Migration & Seeding
`DatabaseSeeder` secara otomatis menjalankan seluruh seeder referensi master (Roles, PemDi, MPR, BIA MKB) di semua environment, serta menambahkan `UserSeeder` dan `DemoDataSeeder` (data demo lengkap untuk ke-5 modul) pada environment `local` / `testing`:

```bash
php artisan migrate:fresh --seed
```

### 2. Akun Bawaan Seeder (`local` / `testing`)
- **Admin**: `admin@diskominfo.test` / password: `password`
- **Operator Diskominfo**: `operator.diskominfo@diskominfo.test` / password: `password`
- **Operator Bappeda**: `operator.bappeda@diskominfo.test` / password: `password`
- **Operator Dinkes**: `operator.dinkes@diskominfo.test` / password: `password`

### 3. Command Artisan Pemeliharaan
```bash
# Membersihkan berkas fisik dan baris mr_lampiran yang sudah tidak memiliki induk (orphan)
php artisan lampiran:bersihkan-orphan

# Menormalisasi data lama lokasi_penyimpanan_lain pada mpn_pengumpulan ke format dropdown resmi
php artisan mpn:migrasi-lokasi-penyimpanan --dry-run
php artisan mpn:migrasi-lokasi-penyimpanan
```

### 4. Menjalankan Pengujian Otomatis (Test Suite)
Seluruh fitur dilengkapi dengan Unit Test dan Feature Test di direktori `tests/Unit` dan `tests/Feature` (`Mr`, `Mpn`, `Mpr`, `Mkb`, `Mrp`, `Export`, `Auth`, `Layanan`, `System`):

```bash
php artisan test
```
