# STR

**Software Test Report (STR) - Modul Manajemen Keberlangsungan Bisnis (MKB — BCP/DRP) Aplikasi Layanan Pemerintah Digital Kabupaten Malang**

| Informasi | Detail |
| :--- | :--- |
| Tanggal Dokumen | 16 November 2026 |
| Total Test Cases | 106 (698 Assertions) |
| Status Eksekusi | 100% Passed |
| Total Durasi Eksekusi | ~31.08 Detik |
| Total Code Coverage | 96.9% (3.130 / 3.230 Baris MKB) |

---

## 1. Ringkasan Eksekusi Pengujian

Pengujian telah dilaksanakan menggunakan metodologi White Box Testing (Path Coverage, Branch Coverage, Condition Coverage, Statement Coverage, dan Boundary Value Analysis) yang berfokus pada Modul Manajemen Keberlangsungan Bisnis (MKB — BCP/DRP) sesuai dengan *Software Test Plan* (STP).

| Kategori Uji | Jumlah Test Cases | Passed | Failed | Status |
| :--- | :---: | :---: | :---: | :---: |
| Fase 1: Service Kalkulator BIA, Model, Hook, Skema Inti & Seeder | 33 | 33 | 0 | Lulus |
| Fase 2: Middleware, Navigasi & Isolasi Akses | 14 | 14 | 0 | Lulus |
| Fase 3: Integrasi Livewire Konteks, Hub 8-Langkah & Penetapan Konteks (Form 1–8.5) | 21 | 21 | 0 | Lulus |
| Fase 4: Integrasi Livewire Kompleks (Form 9 BIA 1.0, Form 10 BIA 1.1, Form 11 Strategi, Form 12–13 Uji Coba & Evaluasi, & Trash) | 35 | 35 | 0 | Lulus |
| Fase 5: Layanan Ekspor Kertas Kerja Excel 6 Sheet (`MkbExcelExporter`) | 3 | 3 | 0 | Lulus |
| **Total** | **106** | **106** | **0** | **Lulus** |

---

## 2. Metrik Code Coverage (Code Coverage Metrics)

Hasil liputan kode (*Code Coverage*) dikumpulkan menggunakan Xdebug (v3.4.0) pada lingkungan PHP 8.3 ZTS. Target liputan berfokus pada kelas-kelas logika kritis (Service Kalkulator Kritikalitas, Model & Hooks, Middleware, Livewire Component Formulir 1–13, dan Excel Exporter). Total cakupan untuk sub-modul MKB telah melampaui target standar >70%.

### 2.1. Kelas Utama yang Diuji (Targeted Classes)

| Tipe | Nama Kelas (Class) | % Coverage (Lines) |
| :---: | :---: | :---: |
| Service | `MkbKritikalitasCalculator` | 100.0% (48/48) |
| Service | `MkbExcelExporter` | 94.1% (554/589) |
| Model & Hook | `MkbKonteks` | 98.3% (59/60) |
| Model & Hook | `MkbStrategiPemulihan` | 90.0% (9/10) |
| Model & Hook | `MkbAnalisisDampak` & `MkbUjiCoba` | 100.0% (22/22) |
| Model | `MkbTim`, `MkbRencanaKomunikasi`, `MkbKontak`, `MkbSumberDaya`, `MkbAksesTik`, `MkbKritikalitas`, `MkbKritikalitasDetail`, `MkbUjiCobaLangkah`, `MkbEvaluasi`, & `RefKriteriaBia` | 100.0% (12/12) |
| Middleware | `EnsureKonteksAccessible` (Konteks MKB) | 84.6% (11/13) |
| Component | `KonteksMkbHub` | 100.0% (135/135) |
| Component | `KonteksMkbIndex` | 97.8% (181/185) |
| Component | `PenetapanKonteksForm` (Formulir 1 s/d 8.5 — 4 Tab) | 96.5% (878/910) |
| Component | `KritikalitasForm` (Formulir 9 — BIA 1.0) | 97.5% (196/201) |
| Component | `AnalisisDampakIndex` (Daftar BIA 1.1) | 99.6% (242/243) |
| Component | `AnalisisDampakForm` (Formulir 10 — BIA 1.1) | 98.6% (143/145) |
| Component | `StrategiPemulihanForm` (Formulir 11 — BCS) | 96.4% (190/197) |
| Component | `UjiCobaIndex` (Daftar Uji Coba) | 100.0% (81/81) |
| Component | `UjiCobaForm` (Formulir 12 & 13) | 97.4% (369/379) |
| **Total Sub-Modul MKB** | **Seluruh Kelas Spesifik MKB (26 Kelas)** | **96.9% (3.130/3.230)** |

*Catatan: Kelas lain (seperti Controllers, Models umum, dan Komponen Livewire di luar modul yang tidak disentuh) mungkin memiliki persentase rendah, namun liputan pada logika MKB spesifik telah memenuhi standar >75%.*

---

## 3. Rincian Eksekusi Per Fase

| Fase | Tujuan | Hasil |
| :---: | :---: | :---: |
| Fase 1: Service Kalkulator BIA, Model, Hook, Skema Inti & Seeder | Memastikan keandalan kalkulator nilai tertimbang dan kesimpulan kritikalitas BIA 1.0 (total bobot 144), hook pewarisan kategori pemulihan otomatis pada `MkbStrategiPemulihan`, audit `deleted_by`, relasi Eloquent 13 model, constraint keunikan 1:1 database, serta seeder 30 kriteria BIA. | 33 test case sukses. Mencakup `MkbKritikalitasCalculatorTest` (17), `MkbModelTest` (5), `MkbSchemaTest` (7), dan `MkbSeederTest` (4). Seluruh rumus simulasi BCP (58.06%) dan DRP (70.28%), nilai batas (0%, 39.99%, 40%, 69.99%, 70%, 100%), serta relasi dan constraint 1:1 tervalidasi penuh tanpa defect. |
| Fase 2: Middleware, Navigasi & Isolasi Akses | Memastikan isolasi data antar perangkat daerah/operator, pengalihan operator tanpa layanan, integrasi kartu modul MKB di Dashboard, dan memvalidasi keistimewaan level pengguna (Admin Read-Only & Monitoring). | 14 test case sukses (`MkbNavigasiTest`). Intersepsi rute yang menolak operator lain (403 Forbidden) di seluruh 8 rute konteks MKB, memblokir Admin membuka indeks tanpa parameter layanan, serta menampilkan halaman MKB dalam mode *read-only* bagi Admin berhasil di-cover penuh. |
| Fase 3: Integrasi Antarmuka Dasar & Alur Utama (Livewire Konteks, Hub 8-Langkah & Penetapan Konteks Form 1–8.5) | Mensimulasikan validasi pembuatan konteks, *smart prefill* dari Layanan, penyalinan *baseline* konteks tahun sebelumnya, kalkulasi progres 8 langkah di Hub, serta operasi CRUD dan pemuatan template pada 4 tab Penetapan Konteks. | 21 test case sukses (`KonteksMkbIndexHubTest` 10, `PenetapanKonteksFormTest` 11). Meliputi penyimpanan otomatis (*auto-save quiet*) saat berpindah tab/sub-tab, pemuatan template 4 jenis Tim (Form 2–5), Rencana Komunikasi (Form 6), Kontak Darurat (Form 7), 4 kategori Sumber Daya (Form 8.1–8.3, 8.5), Akses TIK (Form 8.4), dan proteksi anti-IDOR. |
| Fase 4: Integrasi Livewire Kompleks (Form 9 BIA 1.0, Form 10 BIA 1.1, Form 11 Strategi, Form 12–13 Uji Coba & Evaluasi, & Trash) | Menguji kuesioner 30 kriteria BIA 1.0, 8 template skenario gangguan BIA 1.1, penyusunan otomatis strategi pemulihan 5 langkah dari skenario BIA, pembangkitan skenario uji coba & evaluasi otomatis, serta pemulihan berjenjang di Tempat Sampah. | 35 test case sukses (`KritikalitasFormTest` 6, `AnalisisDampakFormTest` 6, `StrategiPemulihanFormTest` 5, `UjiCobaEvaluasiFormTest` 6, `MkbLivewireTest` 6, `MkbTrashTest` 3, `MkbAdminTrashDemoTest` 3). Seluruh kalkulasi *real-time*, deteksi jenis kejadian, penomoran `UCB-{KAT}-{NN}` anti-tabrakan, dan pemulihan berjenjang berjalan akurat. |
| Fase 5: Layanan Ekspor Kertas Kerja Excel 6 Sheet | Menjamin keakuratan struktur dan isi berkas ekspor `.xlsx` 6 *sheet* kertas kerja MKB, kontrol otorisasi ekspor, serta *fallback* otomatis dari konteks tahun sebelumnya. | 3 test case terintegrasi sukses (`MkbExcelExportTest`). Ekspor menghasilkan 6 *sheet* lengkap bagi Operator pemilik dan Admin, menolak Operator OPD lain (403 Forbidden), serta berhasil menurunkan strategi otomatis pada konteks tahun baru. |

---

## 4. Analisis dan Temuan

| Kategori | Deskripsi |
| :--- | :--- |
| Bug & Celah Keamanan yang Terdeteksi dan Diperbaiki Selama Fase Uji | - **Proteksi Anti-IDOR pada Penghapusan Strategi Pemulihan (`StrategiPemulihanForm::deleteStrategi`)**: Ditemukan potensi celah IDOR apabila elemen `dampak_id` pada properti publik `$cards` dimanipulasi dari sisi klien ke ID analisis dampak milik konteks perangkat daerah lain. Diperbaiki pada `StrategiPemulihanForm::deleteStrategi()` dengan menambahkan pemfilteran `whereHas('analisisDampak', fn ($q) => $q->where('mkb_konteks_id', $this->konteks->id))` sebelum penghapusan dieksekusi.<br>- **Validasi Kepemilikan `mkb_strategi_pemulihan_id` saat Menyimpan Uji Coba (`UjiCobaForm::save`)**: Ditemukan potensi penyuntikan ID strategi pemulihan lintas konteks apabila properti publik `$mkb_strategi_pemulihan_id` diubah langsung sebelum pemanggilan `save()`. Diperbaiki pada `UjiCobaForm::save()` agar selalu memverifikasi kepemilikan strategi terhadap `$this->konteks->id` sebelum disimpan ke tabel `mkb_uji_coba`.<br>- **Pewarisan Otomatis `kategori_pemulihan` pada Strategi Pemulihan**: Dipastikan melalui hook `MkbStrategiPemulihan::saving()` bahwa pembuatan strategi pemulihan tanpa kategori eksplisit otomatis mewarisi `kategori_keberlangsungan` (`BCP`, `DRP`, atau `Hybrid`) dari skenario `MkbAnalisisDampak` induknya.<br>- **Keutuhan Data Anak Saat Soft Delete Konteks, Dampak, & Uji Coba**: Dipastikan bahwa *soft delete* pada `mkb_konteks`, `mkb_analisis_dampak`, maupun `mkb_uji_coba` tidak menghapus data anak non-soft-delete (`mkb_tim`, `mkb_rencana_komunikasi`, `mkb_sumber_daya`, `mkb_kritikalitas`, `mkb_strategi_pemulihan`, `mkb_uji_coba_langkah`, `mkb_evaluasi`) sehingga saat dipulihkan (*restore*) dari Tempat Sampah, seluruh isian Formulir 1 s/d 13 kembali utuh. Penghapusan permanen anak hanya dieksekusi saat *force delete*. |
| Kinerja Pengujian | Seluruh 106 unit/feature test MKB (698 assertions) dapat dieksekusi dalam ~31.08 detik dengan transaksi database terisolasi (`RefreshDatabase`), menunjukkan arsitektur pengujian yang deterministik, terisolasi dengan baik, dan cepat. |

---

## 5. Kesimpulan

Pengujian White Box untuk sub-modul Manajemen Keberlangsungan Bisnis (MKB — BCP/DRP) SPBE telah selesai dieksekusi dan dinyatakan lulus uji 100% (106 dari 106 test cases lulus dengan 698 assertions). Komponen logika inti (`MkbKritikalitasCalculator`), otomatisasi Model Hooks & Seeder 30 kriteria BIA, integrasi Middleware & Tempat Sampah berjenjang, seluruh komponen Livewire Formulir 1 hingga Formulir 13, serta layanan ekspor kertas kerja Excel 6 *sheet* (`MkbExcelExporter`) semuanya membuktikan tingkat stabilitas yang prima. Aplikasi (khususnya Modul Manajemen Keberlangsungan Bisnis) dapat dikatakan stabil, aman secara otorisasi, dan lolos seluruh skenario yang direncanakan. Dokumen ini sah sebagai pelengkap laporan akhir penyelesaian modul.

---

## 6. Dokumentasi

*(Bagian ini disiapkan untuk tangkapan layar / screenshot hasil eksekusi pengujian PHPUnit melalui perintah `php artisan test tests/Feature/Mkb`)*

1. `Tests\Feature\Mkb\AnalisisDampakFormTest` (6 passed)
2. `Tests\Feature\Mkb\KonteksMkbIndexHubTest` (10 passed)
3. `Tests\Feature\Mkb\KritikalitasFormTest` (6 passed)
4. `Tests\Feature\Mkb\MkbAdminTrashDemoTest` (3 passed)
5. `Tests\Feature\Mkb\MkbExcelExportTest` (3 passed)
6. `Tests\Feature\Mkb\MkbKritikalitasCalculatorTest` (17 passed)
7. `Tests\Feature\Mkb\MkbLivewireTest` (6 passed)
8. `Tests\Feature\Mkb\MkbModelTest` (5 passed)
9. `Tests\Feature\Mkb\MkbNavigasiTest` (14 passed)
10. `Tests\Feature\Mkb\MkbSchemaTest` (7 passed)
11. `Tests\Feature\Mkb\MkbSeederTest` (4 passed)
12. `Tests\Feature\Mkb\MkbTrashTest` (3 passed)
13. `Tests\Feature\Mkb\PenetapanKonteksFormTest` (11 passed)
14. `Tests\Feature\Mkb\StrategiPemulihanFormTest` (5 passed)
15. `Tests\Feature\Mkb\UjiCobaEvaluasiFormTest` (6 passed)
