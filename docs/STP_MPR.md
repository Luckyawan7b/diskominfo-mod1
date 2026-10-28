# STP

## 1. Test Plan Identifier

STP - Modul Manajemen Perubahan (MPR)

## 2. Introduction

Dokumen Test Plan ini menjelaskan cakupan dan strategi pengujian perangkat lunak untuk Modul Manajemen Perubahan (MPR). Pengujian difokuskan untuk memvalidasi logika bisnis inti (Service & Rule), mekanisme otomatisasi database (Observer & Model Hooks), otorisasi akses (Middleware & Role Isolation), pembersihan lampiran yatim (Console Command), serta siklus hidup dan alur kondisional komponen antarmuka (Livewire F0–F5).

**Tujuan:**

1. Mengidentifikasi komponen software pada Modul Manajemen Perubahan (MPR) yang harus diuji.
2. Mendeskripsikan kebutuhan sumber daya dan lingkungan uji.
3. Menentukan strategi dan kriteria kelulusan.
4. Menyusun deliverables dan jadwal tugas pengujian.

**Latar Belakang:**

Pengujian pada Modul Manajemen Perubahan sangat penting untuk memastikan penentuan alur formulir wajib berdasarkan matriks Klasifikasi × Lingkup (`MprAlurResolver`), kalkulasi otomatis kesimpulan dampak organisasi 4 area (`MprKesimpulanOrganisasi`), skala label risiko 3 level khusus MPR (`RiskMatrixCalculator::labelMpr`), pembuatan sequence ID perubahan anti-tabrakan (`MprIdGenerator`), keunikan kode risiko lintas modul MR & MPR (`KodeRisikoMprUnik`), otomatisasi Observer & snapshot model, pembersihan berkas fisik lampiran logbook (`BersihkanLampiranOrphan`), serta pembatasan gerbang akses pengguna bekerja sesuai dengan rancangan arsitektur sistem.

**Batasan:**

Dokumen ini membatasi cakupan pengujian perangkat lunak hanya menggunakan teknik White Box Testing murni yang meliputi Statement, Branch, Condition, Path, dan Boundary Value Analysis. Pengujian dilaksanakan sepenuhnya oleh tester dengan isolasi database pengujian tersendiri (`RefreshDatabase`) dan PHPUnit 11.

## 3. Test Items

Dalam pengujian ini, komponen atau subsistem yang akan diuji adalah sebagai berikut:

### 3.1. Subsistem Console Command Layer
* 3.1.1. Skrip Pembersihan Lampiran Orphan (`BersihkanLampiranOrphan` / `lampiran:bersihkan-orphan`)

### 3.2. Subsistem Service, Rule, Observer & Model Layer
* 3.2.1. Generator Sequence ID Perubahan & Anti-Reuse Soft Delete (`MprIdGenerator`)
* 3.2.2. Resolver Alur Formulir Wajib & Progres Kelengkapan (`MprAlurResolver`)
* 3.2.3. Kalkulator Kesimpulan & Rekomendasi Dampak Organisasi 2B (`MprKesimpulanOrganisasi`)
* 3.2.4. Kalkulator Skala Label Risiko 3 Level & Warna Badge MPR (`RiskMatrixCalculator::labelMpr` & `colorClassMpr`)
* 3.2.5. Aturan Validasi Keunikan Kode Risiko Lintas Modul MR & MPR (`KodeRisikoMprUnik`)
* 3.2.6. Observer Kalkulasi Besaran Risiko & Sinkronisasi Paksa Layanan ID (`MprAnalisisRisikoObserver`)
* 3.2.7. Model Hooks Snapshot Layanan Prioritas, Audit Soft Delete (`deleted_by`), Pembersihan Lampiran Polimorfik, & Integritas Skema Relasi 1:1

### 3.3. Subsistem Middleware & Navigasi Layer
* 3.3.1. Proteksi Jalur Izin Admin (Read-Only Monitoring & Akses Tempat Sampah)
* 3.3.2. Isolasi Jalur Izin Operator antar Konteks Layanan (`EnsureKonteksAccessible` & `EnsureHasLayanan`)

### 3.4. Subsistem Integrasi Antarmuka (Livewire)
* 3.4.1. Siklus Hidup (Lifecycle) Komponen Konteks, Daftar, & Hub Perubahan (`KonteksMprIndex`, `KonteksMprForm`, `PerubahanIndex`, `PerubahanHub`)
* 3.4.2. Validasi Ketergantungan Form Analisis Prioritas F0 & Permohonan Perubahan F1 dengan Pengaman Ubah Klasifikasi/Lingkup (`AnalisisPrioritasForm`, `PerubahanForm`)
* 3.4.3. Validasi Form Kondisional Analisis Risiko F2A, Analisis Dampak Organisasi F2B, & Persetujuan Tahap (`AnalisisRisikoForm`, `AnalisisOrganisasiForm`, `PersetujuanForm`)
* 3.4.4. Integrasi Komponen Multi-Tab Perencanaan F3, Pelaksanaan/Logbook F4, Evaluasi F5, & Pemulihan Berjenjang Tempat Sampah (`PerencanaanForm`, `LogbookForm`, `EvaluasiForm`, `TrashIndex`)

## 4. Features to be Tested

### 4.1. Console Command Layer (Storage & Database Cleanup)

| Fitur | Deskripsi |
| :--- | :--- |
| Pembersihan Lampiran Orphan | Menghapus baris `mr_lampiran` yang berstatus soft-deleted atau kehilangan induk polimorfik (`MprLogbook`), serta membersihkan berkas fisik yatim di disk `public` secara otomatis melalui command `lampiran:bersihkan-orphan`. |

### 4.2. Service, Rule, Observer & Model Layer (Logika Inti & Triggers Otomatis)

| Fitur | Deskripsi |
| :--- | :--- |
| Generator Sequence ID (`MprIdGenerator`) | Menghasilkan ID perubahan unik berformat `MPR-{ALIAS}-{TAHUN}-{NNN}` dalam transaksi database, menjamin nomor urut tidak dipakai ulang pasca soft-delete (`withTrashed`), dan memisahkan urutan antar alias instansi. |
| Resolver Alur Perubahan (`MprAlurResolver`) | Menentukan kewajiban pengisian 12 bagian formulir (Analisis Risiko Teknis, Analisis Dampak Organisasi, dan Persetujuan) serta menghitung progres kelengkapan berdasarkan kombinasi matriks Klasifikasi (Normal, Standard, Emergency) dan Lingkup Perubahan. |
| Kalkulator Kesimpulan Organisasi (`MprKesimpulanOrganisasi`) | Menghitung kesimpulan ukuran kompleksitas dari 4 area dampak organisasi sesuai aturan pasangan prioritas rumus `MPR02B!H3` dan menyimpan snapshot rekomendasi ke tabel `mpr_analisis_organisasi`. |
| Metode Label 3 Level, Warna, & Nilai Batas (`RiskMatrixCalculator`) | Mengembalikan representasi label risiko 3 level khusus MPR (`Rendah` 1–5, `Sedang` 6–16, `Tinggi` ≥17) beserta kelas CSS warna tanpa mengubah skala 4 level milik modul MR. |
| Validasi Kode Risiko Lintas Modul (`KodeRisikoMprUnik`) | Memastikan kode risiko pada MPR unik secara case-insensitive terhadap tabel `mr_risiko` dan `mpr_analisis_risiko` dalam satu layanan yang sama, mengabaikan baris soft-deleted dan ID diri sendiri saat edit. |
| Observer Analisis Risiko (`MprAnalisisRisikoObserver`) | Mengotomatiskan perkalian `besaran_risiko` saat `level_kemungkinan` atau `level_dampak` berubah, serta menimpa paksa `layanan_id` dari konteks perubahan induk guna mencegah inkonsistensi data lintas layanan. |
| Snapshot Model, Soft Delete Audit, & Integritas Skema | Mengisi snapshot `nama_layanan_prioritas` otomatis saat pembuatan F0, mencatat `deleted_by` saat soft-delete, menjaga keutuhan tabel anak saat soft-delete perubahan (Aturan K3), serta membersihkan file fisik logbook saat force-delete. |

### 4.3. Middleware Layer (Akses & Isolasi)

| Fitur | Deskripsi |
| :--- | :--- |
| Bypass & Proteksi Read-Only Admin | Memvalidasi bahwa akses Admin memiliki keistimewaan monitoring *read-only* di seluruh 11 halaman modul MPR (menolak segala aksi mutasi/simpan/hapus pada komponen Livewire dengan abort 403) serta hak eksklusif atas Tempat Sampah (`TrashIndex`). |
| Isolasi Operator Antar Layanan | Memastikan bahwa Operator wajib memiliki layanan aktif dan tidak dapat mengakses, melihat, atau memodifikasi konteks, permohonan perubahan, maupun sub-formulir MPR milik instansi layanan lain (menolak dengan abort 403 atau 404 lintas konteks). |

### 4.4. Livewire Components (Antarmuka F0–F5)

| Fitur | Deskripsi |
| :--- | :--- |
| Validasi Ketergantungan Form & Pengaman Klasifikasi | Menguji sinkronisasi dinamis Aspek–Indikator Pemdi pada F0 (membuang indikator milik aspek lain), pembuatan ID perubahan baru hanya saat simpan pertama pada F1, serta dialog konfirmasi pengaman saat mengubah Klasifikasi/Lingkup ketika data formulir anak sudah terisi. |
| Form Kondisional F2A, F2B, & Persetujuan | Menguji penolakan simpan (403) dan penonaktifan form apabila tahap tidak diwajibkan oleh `MprAlurResolver`, fitur salin/prefill risiko dari modul MR (`dari_mr`) beserta proteksi lintas layanan pada F2A, pemfilteran indikator per area dampak pada F2B, dan penyimpanan tahap persetujuan yang relevan. |
| Manajemen Multi-Tab F3, Logbook F4, Evaluasi F5, & Perlindungan IDOR | Menguji operasi CRUD dan pengurutan ulang (*reorder* naik/turun) pada 7 tab Perencanaan F3, unggah/hapus bukti pelaksanaan PDF pada F4, rekapitulasi target vs realisasi indikator pada F5, pemulihan berjenjang di Tempat Sampah, serta perlindungan anti-IDOR terhadap manipulasi ID blok milik konteks/perubahan lain. |

## 5. Test Strategy

Metode pengujian yang digunakan dalam melakukan uji coba setiap fitur dijelaskan sebagai berikut:

| Fitur | Metode |
| :--- | :--- |
| Skrip Command Pembersih Lampiran Orphan | White Box (Path Coverage & Statement Coverage) |
| Service (`MprIdGenerator`, `MprAlurResolver`, `MprKesimpulanOrganisasi`, `RiskMatrixCalculator`) & Rule (`KodeRisikoMprUnik`) | White Box (Path, Branch, Condition Coverage, & Boundary Value Analysis) |
| Observer (`MprAnalisisRisikoObserver`), Model Hooks, Skema Database, & Seeder | White Box (Condition, Branch, & Statement Coverage) |
| Gerbang Keamanan Middleware Admin & Isolasi Operator | White Box (Path & Condition Coverage) |
| Integrasi Komponen Livewire (Konteks, F0–F5, Hub, & Tempat Sampah) | White Box (Path, Branch, Condition, & Statement Coverage) |

## 6. Item Pass

Kriteria yang harus dipenuhi setiap pengujian software agar dinyatakan lulus uji atau berhasil adalah sebagai berikut:

* 6.1. 100% dari seluruh Test Cases (160 kasus dengan 619 assertions) tidak boleh mengalami error dan harus sukses dijalankan tanpa melempar kegagalan (kecuali simulasi kondisi abort/exception).
* 6.2. Waktu eksekusi kinerja seluruh pengujian (160 tes MPR) harus diselesaikan dalam durasi kurang dari 35 detik (~29.92 detik saat realisasi).
* 6.3. Target minimal Code Coverage sub-modul MPR adalah >70%.
* 6.4. Hasil pengujian tidak boleh mengubah data di environment produksi akibat isolasi mutlak dari transaksi database pengujian (`RefreshDatabase`).

## 7. Test Deliverables

Dokumen-dokumen yang akan dihasilkan setelah proses pengujian adalah sebagai berikut:

* 7.1. Software Testing Plan (STP)
* 7.2. Software Testing Report (STR)

## 8. Testing Task

Pihak yang terlibat dalam proses pengujian dijelaskan sebagai berikut:

| Tahap | Pihak yang Terlibat |
| :--- | :--- |
| Pembuatan STP | Lucky Dio Candra Purnama |
| Pengujian Fitur Manajemen Perubahan (Logika Inti, Service, Observer, Middleware, Livewire Components, Console Command) | Lucky Dio Candra Purnama |
