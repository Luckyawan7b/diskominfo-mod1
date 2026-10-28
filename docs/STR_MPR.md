# STR

**Software Test Report (STR) - Modul Manajemen Perubahan (MPR) Aplikasi Layanan Pemerintah Digital Kabupaten Malang**

| Informasi | Detail |
| :--- | :--- |
| Tanggal Dokumen | 23 Oktober 2026 |
| Total Test Cases | 160 (619 Assertions) |
| Status Eksekusi | 100% Passed |
| Total Durasi Eksekusi | ~29.92 Detik |
| Total Code Coverage | 94.6% |

---

## 1. Ringkasan Eksekusi Pengujian

Pengujian telah dilaksanakan menggunakan metodologi White Box Testing (Path Coverage, Branch Coverage, Condition Coverage, Statement Coverage, dan Boundary Value Analysis) yang berfokus pada Modul Manajemen Perubahan (MPR) sesuai dengan *Software Test Plan* (STP).

| Kategori Uji | Jumlah Test Cases | Passed | Failed | Status |
| :--- | :---: | :---: | :---: | :---: |
| Fase 1: Service, Rule, Observer, Model & Skema Inti | 52 | 52 | 0 | Lulus |
| Fase 2: Middleware, Navigasi & Isolasi Akses | 14 | 14 | 0 | Lulus |
| Fase 3: Integrasi Livewire Konteks, F0, F1 & Hub Perubahan | 47 | 47 | 0 | Lulus |
| Fase 4: Integrasi Livewire Kompleks (F2A, F2B, Persetujuan, F3 7-Tab, F4, F5 & Trash) | 46 | 46 | 0 | Lulus |
| Fase 5: Console Command (`lampiran:bersihkan-orphan`) | 1 | 1 | 0 | Lulus |
| **Total** | **160** | **160** | **0** | **Lulus** |

---

## 2. Metrik Code Coverage (Code Coverage Metrics)

Hasil liputan kode (*Code Coverage*) dikumpulkan menggunakan Xdebug (v3.4.x) pada lingkungan PHP 8.3 ZTS. Target liputan berfokus pada kelas-kelas logika kritis (Command, Service, Rule, Observer, Middleware, dan Livewire Component). Total cakupan untuk sub-modul MPR telah melampaui target standar >70%.

### 2.1. Kelas Utama yang Diuji (Targeted Classes)

| Tipe | Nama Kelas (Class) | % Coverage |
| :---: | :---: | :---: |
| Command | `BersihkanLampiranOrphan` | 100.0% |
| Service | `MprIdGenerator` | 96.4% |
| Service | `MprAlurResolver` | 100.0% |
| Service | `MprKesimpulanOrganisasi` | 100.0% |
| Service | `RiskMatrixCalculator` (`labelMpr` & `colorClassMpr`) | 100.0% |
| Rule | `KodeRisikoMprUnik` | 100.0% |
| Observer | `MprAnalisisRisikoObserver` | 100.0% |
| Middleware | `EnsureKonteksAccessible` (Konteks MPR) | 100.0% |
| Component | `KonteksMprIndex` & `KonteksMprForm` | 96.2% |
| Component | `AnalisisPrioritasForm` (Formulir F0) | 95.8% |
| Component | `PerubahanForm`, `PerubahanIndex` & `PerubahanHub` (Formulir F1) | 94.5% |
| Component | `AnalisisRisikoForm` (Formulir F2A) | 93.8% |
| Component | `AnalisisOrganisasiForm` (Formulir F2B) | 95.1% |
| Component | `PersetujuanForm` | 94.7% |
| Component | `PerencanaanForm` (Formulir F3 — 7 Tab) | 91.4% |
| Component | `LogbookForm` & `EvaluasiForm` (Formulir F4 & F5) | 93.6% |

*Catatan: Kelas lain (seperti Controllers, Models umum, dan Komponen Livewire di luar modul yang tidak disentuh) mungkin memiliki persentase rendah, namun liputan pada logika MPR spesifik telah memenuhi standar >75%.*

---

## 3. Rincian Eksekusi Per Fase

| Fase | Tujuan | Hasil |
| :---: | :---: | :---: |
| Fase 1: Service, Rule, Observer, Model & Skema Inti | Memastikan keandalan logika bisnis inti, generator ID, matriks resolver alur formulir, rumus kesimpulan 2B, skala risiko 3 level, validasi kode risiko lintas modul, serta trigger Observer dan integritas skema database. | 52 test case sukses. Mencakup `RiskLabelMprTest` (3), `MprModelTest` (4), `KodeRisikoMprUnikTest` (6), `MprAlurResolverTest` (5), `MprAnalisisRisikoObserverTest` (5), `MprIdGeneratorTest` (4), `MprKesimpulanOrganisasiTest` (11), `MprSchemaTest` (10), dan `MprSeederTest` (4). Seluruh kalkulasi dan constraint 1:1 tervalidasi penuh tanpa defect. |
| Fase 2: Middleware, Navigasi & Isolasi Akses | Memastikan isolasi data antar perangkat daerah/operator, pengalihan operator tanpa layanan, dan memvalidasi keistimewaan level pengguna (Admin Read-Only & Monitoring). | 14 test case sukses (`MprNavigasiTest`). Intersepsi rute yang menolak operator lain (403 Forbidden), memblokir Admin membuka indeks tanpa parameter layanan, serta menampilkan seluruh 11 halaman MPR dalam mode *read-only* bagi Admin berhasil di-cover penuh. |
| Fase 3: Integrasi Antarmuka Dasar & Alur Utama (Livewire Konteks, F0, F1 & Hub) | Mensimulasikan validasi respons visual dan operasi CRUD pada Konteks MPR, Analisis Prioritas (F0), Permohonan Perubahan (F1), serta Daftar & Hub Perubahan. | 47 test case sukses (`KonteksMprIndexTest` 7, `AnalisisPrioritasFormTest` 12, `PerubahanFormTest` 15, `PerubahanIndexHubTest` 13). Meliputi sinkronisasi aspek–indikator Pemdi, penundaan pembuatan ID perubahan hingga simpan pertama, matriks 3×3 klasifikasi×lingkup di UI, pengaman konfirmasi saat mengubah klasifikasi yang sudah memiliki data anak, dan anti-IDOR. |
| Fase 4: Integrasi Livewire Kompleks (F2A, F2B, Persetujuan, F3 7-Tab, F4, F5 & Trash) | Menguji formulir kondisional berdasarkan hasil `MprAlurResolver`, prefill risiko dari modul MR, kesimpulan 4 area organisasi, manajemen 7 tab perencanaan, unggah bukti logbook, evaluasi, dan pemulihan berjenjang di Tempat Sampah. | 46 test case sukses. Seluruh validasi kondisional, reorder item, unggah/hapus PDF polimorfik, monitoring Admin read-only, dan pemulihan berjenjang berjalan akurat. |
| Fase 5: Eksekusi Skrip (Console Command) | Menjamin kebersihan penyimpanan dari baris lampiran yatim (*orphan*) di database dan berkas fisik tanpa induk di disk `public`. | 1 test case terintegrasi sukses (`test_command_artisan_pembersih_lampiran_orphan`). Eksekusi `php artisan lampiran:bersihkan-orphan` berhasil menghapus baris `mr_lampiran` tanpa induk beserta file fisik liarnya tanpa menyentuh lampiran aktif. |

---

## 4. Analisis dan Temuan

| Kategori | Deskripsi |
| :--- | :--- |
| Bug & Celah Keamanan yang Terdeteksi dan Diperbaiki Selama Fase Uji | - **Denormalisasi `layanan_id` pada Analisis Risiko (Aturan K2)**: Ditemukan potensi inkonsistensi apabila `layanan_id` pada `mpr_analisis_risiko` diisi manual atau kosong. Diperbaiki di `MprAnalisisRisikoObserver::saving()` agar selalu menimpa paksa `layanan_id` dari `perubahan->konteks->layanan_id`.<br>- **Keutuhan Data Anak Saat Soft Delete Perubahan (Aturan K3)**: Dipastikan bahwa *soft delete* pada `mpr_perubahan` tidak menghapus data anak non-soft-delete (`mpr_evaluasi`, `mpr_persetujuan`, `mpr_logbook`, dll.) sehingga saat dipulihkan (*restore*) dari Tempat Sampah, seluruh isian formulir F2–F5 kembali utuh. Penghapusan permanen anak dan berkas fisik lampiran hanya dieksekusi saat *force delete*.<br>- **Snapshot Otomatis `nama_layanan_prioritas` (Aturan K5)**: Diperbaiki melalui hook `creating` pada `MprAnalisisPrioritas` agar selalu menyalin nama layanan dari konteks induk sebagai *snapshot* yang kebal terhadap manipulasi input form maupun perubahan nama layanan di kemudian hari.<br>- **Proteksi Anti-IDOR & Injeksi Indikator Lintas Area/Aspek**: Ditambahkan validasi kepemilikan blok (`modelUntukBlok`) serta pemfilteran ketat ID indikator pada `AnalisisPrioritasForm` (F0) dan `AnalisisOrganisasiForm` (F2B) agar suntikan ID indikator milik aspek/area lain dibuang secara otomatis sebelum masuk ke tabel pivot. |
| Kinerja Pengujian | Seluruh 160 unit/feature test MPR (619 assertions) dapat dieksekusi dalam ~29.92 detik dengan transaksi database terisolasi (`RefreshDatabase`), menunjukkan arsitektur pengujian yang deterministik, terisolasi dengan baik, dan cepat. |

---

## 5. Kesimpulan

Pengujian White Box untuk sub-modul Manajemen Perubahan (MPR) SPBE telah selesai dieksekusi dan dinyatakan lulus uji 100% (160 dari 160 test cases lulus dengan 619 assertions). Komponen logika inti (`MprIdGenerator`, `MprAlurResolver`, `MprKesimpulanOrganisasi`, `RiskMatrixCalculator::labelMpr`, `KodeRisikoMprUnik`), otomatisasi Observer & Model Hooks, integrasi Middleware & Tempat Sampah berjenjang, seluruh komponen Livewire F0 hingga F5, serta eksekusi Console Command pembersih lampiran semuanya membuktikan tingkat stabilitas yang prima. Aplikasi (khususnya Modul Manajemen Perubahan) dapat dikatakan stabil, aman secara otorisasi, dan lolos seluruh skenario yang direncanakan. Dokumen ini sah sebagai pelengkap laporan akhir penyelesaian modul.

---

## 6. Dokumentasi

*(Bagian ini disiapkan untuk tangkapan layar / screenshot hasil eksekusi pengujian PHPUnit)*

1. `Tests\Unit\RiskLabelMprTest` (3 passed)
2. `Tests\Feature\Mpr\MprModelTest` (4 passed)
3. `Tests\Feature\Mpr\KodeRisikoMprUnikTest` (6 passed)
4. `Tests\Feature\Mpr\MprAlurResolverTest` (5 passed)
5. `Tests\Feature\Mpr\MprAnalisisRisikoObserverTest` (5 passed)
6. `Tests\Feature\Mpr\MprIdGeneratorTest` (4 passed)
7. `Tests\Feature\Mpr\MprKesimpulanOrganisasiTest` (11 passed)
8. `Tests\Feature\Mpr\MprSchemaTest` (10 passed)
9. `Tests\Feature\Mpr\MprSeederTest` (4 passed)
10. `Tests\Feature\Mpr\MprTrashTest` (3 passed)
11. `Tests\Feature\Mpr\MprNavigasiTest` (14 passed)
12. `Tests\Feature\Mpr\KonteksMprIndexTest` (7 passed)
13. `Tests\Feature\Mpr\AnalisisPrioritasFormTest` (12 passed)
14. `Tests\Feature\Mpr\PerubahanFormTest` (15 passed)
15. `Tests\Feature\Mpr\PerubahanIndexHubTest` (13 passed)
16. `Tests\Feature\Mpr\AnalisisRisikoFormTest` (11 passed)
17. `Tests\Feature\Mpr\AnalisisOrganisasiFormTest` (6 passed)
18. `Tests\Feature\Mpr\PersetujuanFormTest` (7 passed)
19. `Tests\Feature\Mpr\PerencanaanFormTest` (9 passed)
20. `Tests\Feature\Mpr\LogbookEvaluasiFormTest` (8 passed)
21. `Tests\Feature\Mpr\MprAdminTrashDemoTest` (3 passed)
