# STP

## 1. Test Plan Identifier

STP - Modul Manajemen Keberlangsungan Bisnis (MKB — BCP/DRP)

## 2. Introduction

Dokumen Test Plan ini menjelaskan cakupan dan strategi pengujian perangkat lunak untuk Modul Manajemen Keberlangsungan Bisnis (MKB — *Business Continuity Plan* / *Disaster Recovery Plan*). Pengujian difokuskan untuk memvalidasi logika bisnis inti (Service Kalkulator Kritikalitas BIA 1.0), mekanisme otomatisasi database dan keutuhan skema (Model Hooks, Relasi 13 Entitas, & Seeder 30 Kriteria BIA), otorisasi akses (Middleware & Role Isolation), siklus hidup dan alur berjenjang komponen antarmuka (Livewire Formulir 1 s/d Formulir 13 & Tempat Sampah), serta layanan ekspor kertas kerja Excel 6 *sheet* (`MkbExcelExporter`).

**Tujuan:**

1. Mengidentifikasi komponen software pada Modul Manajemen Keberlangsungan Bisnis (MKB — BCP/DRP) yang harus diuji.
2. Mendeskripsikan kebutuhan sumber daya dan lingkungan uji.
3. Menentukan strategi dan kriteria kelulusan.
4. Menyusun deliverables dan jadwal tugas pengujian.

**Latar Belakang:**

Pengujian pada Modul Manajemen Keberlangsungan Bisnis sangat penting untuk memastikan akurasi perhitungan nilai tertimbang dan persentase kritikalitas 30 kriteria BIA 1.0 dengan total bobot 144 (`MkbKritikalitasCalculator`), penentuan kesimpulan otomatis kategori keberlangsungan (`DRP` ≥70%, `BCP` 40%–69.99%, `NON BCP/DRP` <40%), pewarisan otomatis kategori keberlangsungan dari Analisis Dampak Bisnis (Formulir 10) ke Strategi Pemulihan (Formulir 11), pembangkitan otomatis skenario Uji Coba (Formulir 12) beserta kode referensi anti-tabrakan (`UCB-{KAT}-{NN}`) dan Evaluasi Pembelajaran (Formulir 13), penyalinan *baseline* konteks lintas tahun penilaian, ekspor dokumen Excel 6 *sheet* dengan *fallback* otomatis, serta pembatasan gerbang akses pengguna (Admin *Read-Only* & Isolasi Operator antar Perangkat Daerah) bekerja sesuai dengan rancangan arsitektur sistem.

**Batasan:**

Dokumen ini membatasi cakupan pengujian perangkat lunak hanya menggunakan teknik White Box Testing murni yang meliputi Statement, Branch, Condition, Path, dan Boundary Value Analysis. Pengujian dilaksanakan sepenuhnya oleh tester dengan isolasi database pengujian tersendiri (`RefreshDatabase`) dan PHPUnit 11/12.

## 3. Test Items

Dalam pengujian ini, komponen atau subsistem yang akan diuji adalah sebagai berikut:

### 3.1. Subsistem Service, Model, Hook, Skema Inti & Seeder Layer
* 3.1.1. Kalkulator Kritikalitas Layanan BIA 1.0 & Penentu Kesimpulan BCP/DRP (`MkbKritikalitasCalculator`)
* 3.1.2. Hook Pewarisan Kategori Pemulihan Otomatis pada Strategi Pemulihan (`MkbStrategiPemulihan::booted`)
* 3.1.3. Model Hooks Audit Soft Delete (`deleted_by`), Kontrak `HasLayananContext`, & Relasi Eloquent 13 Model MKB (`MkbKonteks`, `MkbTim`, `MkbRencanaKomunikasi`, `MkbKontak`, `MkbSumberDaya`, `MkbAksesTik`, `MkbKritikalitas`, `MkbKritikalitasDetail`, `MkbAnalisisDampak`, `MkbStrategiPemulihan`, `MkbUjiCoba`, `MkbUjiCobaLangkah`, `MkbEvaluasi`)
* 3.1.4. Integritas Skema Relasi 1:1, Constraint Keunikan Tahun Konteks, Keutuhan Anak saat Soft Delete, & Penghapusan Berjenjang (`ON DELETE CASCADE`)
* 3.1.5. Seeder Referensi 30 Kriteria BIA dengan Total Bobot 144 (`RefKriteriaBiaSeeder` & `DemoDataSeeder`)

### 3.2. Subsistem Middleware & Navigasi Layer
* 3.2.1. Proteksi Jalur Izin Admin (Read-Only Monitoring di Seluruh Rute MKB & Hak Eksklusif Tempat Sampah)
* 3.2.2. Isolasi Jalur Izin Operator antar Konteks Layanan (`EnsureKonteksAccessible` & `EnsureHasLayanan`)
* 3.2.3. Integrasi Kartu Modul MKB pada Dashboard Layanan & Ringkasan Statistik (`Dashboard` & `LayananRingkasanData`)

### 3.3. Subsistem Integrasi Antarmuka (Livewire Formulir 1–13 & Tempat Sampah)
* 3.3.1. Siklus Hidup (Lifecycle) Daftar Konteks, Penyalinan *Baseline* Lintas Tahun, & Hub Progres 8 Langkah (`KonteksMkbIndex`, `KonteksMkbHub`)
* 3.3.2. Komponen Multi-Tab Aspek 1 Penetapan Konteks Formulir 1 s/d 8.5 dengan Auto-Save Quiet & Pemuatan Template (`PenetapanKonteksForm`)
* 3.3.3. Komponen Aspek 2A Kuesioner 30 Kriteria Kritikalitas Layanan BIA 1.0 Formulir 9 (`KritikalitasForm`)
* 3.3.4. Komponen Aspek 2B Daftar & Formulir Analisis Dampak Bisnis BIA 1.1 Formulir 10 dengan 8 Template Skenario Gangguan OPD (`AnalisisDampakIndex`, `AnalisisDampakForm`)
* 3.3.5. Komponen Aspek 3 Strategi & Langkah Pemulihan Formulir 11 dengan Deteksi Kejadian & Derivasi Skenario Otomatis (`StrategiPemulihanForm`)
* 3.3.6. Komponen Aspek 4 Simulasi Uji Coba Formulir 12, Evaluasi Pembelajaran Formulir 13, & Pemulihan Berjenjang Tempat Sampah (`UjiCobaIndex`, `UjiCobaForm`, `TrashIndex`)

### 3.4. Subsistem Layanan Ekspor Dokumen (Excel Exporter Layer)
* 3.4.1. Generator Kertas Kerja Excel MKB 6 Sheet dengan *Fallback* Konteks *Baseline* & Derivasi Strategi Otomatis (`MkbExcelExporter` & `ExportController::mkb`)

## 4. Features to be Tested

### 4.1. Service, Model, Hook, Skema & Seeder Layer (Logika Inti & Triggers Otomatis)

| Fitur | Deskripsi |
| :--- | :--- |
| Kalkulator Kritikalitas BIA 1.0 (`MkbKritikalitasCalculator`) | Menghitung nilai tertimbang `(bobot / 100) * skor_pilihan`, mengakumulasi subtotal 4 kategori kriteria (Dampak Operasional 56, Ketergantungan Pengguna 40, Solusi Alternatif 24, Ketergantungan Sistem 24), menghitung rasio persentase terhadap total bobot 144, menentukan kesimpulan (`DRP` ≥70%, `BCP` 40%–69.99%, `NON BCP/DRP` <40%), serta menyinkronkan header `MkbKritikalitas`. |
| Hook Pewarisan Kategori Strategi (`MkbStrategiPemulihan`) | Mengotomatiskan pengisian `kategori_pemulihan` dari `kategori_keberlangsungan` milik `MkbAnalisisDampak` induk saat strategi disimpan tanpa kategori eksplisit. |
| Audit Soft Delete, Relasi 13 Model, & Integritas Skema | Mencatat `deleted_by` otomatis saat *soft-delete* pada `mkb_konteks`, `mkb_analisis_dampak`, dan `mkb_uji_coba`, menjaga keutuhan tabel anak non-soft-delete saat induk di-*soft-delete* agar utuh saat *restore*, serta menjamin penghapusan permanen seluruh anak saat *force-delete* (`ON DELETE CASCADE`). |
| Seeder 30 Kriteria BIA (`RefKriteriaBiaSeeder`) | Memastikan sifat idempoten seeder referensi 30 kriteria BIA dengan pembagian bobot 56 + 40 + 24 + 24 = 144 dan validitas struktur JSON `opsi_pilihan`. |

### 4.2. Middleware Layer (Akses & Isolasi)

| Fitur | Deskripsi |
| :--- | :--- |
| Bypass & Proteksi Read-Only Admin | Memvalidasi bahwa akses Admin memiliki keistimewaan monitoring *read-only* di seluruh halaman modul MKB (menolak segala aksi mutasi/simpan/hapus pada komponen Livewire dengan abort 403) serta hak eksklusif atas Tempat Sampah (`TrashIndex`). |
| Isolasi Operator Antar Layanan | Memastikan bahwa Operator wajib memiliki layanan aktif dan tidak dapat mengakses, melihat, mengekspor, atau memodifikasi konteks maupun sub-formulir MKB milik instansi perangkat daerah lain (menolak dengan abort 403 atau 404 lintas konteks). |

### 4.3. Livewire Components (Antarmuka Formulir 1–13)

| Fitur | Deskripsi |
| :--- | :--- |
| Pembuatan Konteks, *Smart Prefill*, & *Baseline* Lintas Tahun | Menguji validasi batas tahun penilaian (2020–2099), pencegahan duplikasi tahun pada layanan yang sama, *smart prefill* dari profil `Layanan` & `MrLayananDigital`, penyalinan otomatis *baseline* Tim, Komunikasi, Kontak, Sumber Daya, Akses TIK, dan Kritikalitas dari tahun sebelumnya, serta kalkulasi progres 8 langkah pada `KonteksMkbHub`. |
| Manajemen Multi-Tab Aspek 1 (Formulir 1 s/d 8.5) | Menguji penyimpanan otomatis (*auto-save quiet*) saat berpindah tab/sub-tab, sinkronisasi profil layanan, pemuatan template dan operasi CRUD pada 4 jenis Tim MKB (Form 2–5), Rencana Komunikasi (Form 6), Kontak Internal/Eksternal (Form 7), 4 kategori Sumber Daya (Form 8.1–8.3, 8.5), Akses TIK (Form 8.4), serta proteksi anti-IDOR terhadap manipulasi ID baris. |
| Penilaian Kritikalitas BIA 1.0 (Formulir 9) & Analisis Dampak BIA 1.1 (Formulir 10) | Menguji auto-seed referensi kriteria saat kosong, pemilihan dan penghapusan opsi kriteria secara *real-time* beserta penyimpanan draf otomatis pada Form 9, pewarisan default `DRP` ke Form 10, pemuatan 8 template skenario gangguan standar OPD, validasi parameter `MTPD`, `RTO`, `RPO`, dan `MBCO`, serta penghapusan skenario. |
| Otomatisasi Strategi Pemulihan (Formulir 11), Uji Coba (Formulir 12), & Evaluasi (Formulir 13) | Menguji deteksi otomatis jenis kejadian dari 8 pola potensi insiden, penyusunan otomatis metode dan 5 langkah pemulihan dari Skenario 1–3 BIA 1.1 untuk kategori BCP/DRP/Hybrid, pembangkitan skenario Uji Coba otomatis dari strategi lengkap dengan penomoran `UCB-{KAT}-{NN}` anti-tabrakan pasca *soft-delete*, manajemen tahapan langkah dan evaluasi pembelajaran idempoten, serta perlindungan anti-IDOR lintas konteks. |

### 4.4. Layanan Ekspor Kertas Kerja Excel (Document Export Layer)

| Fitur | Deskripsi |
| :--- | :--- |
| Ekspor Kertas Kerja Excel 6 Sheet (`MkbExcelExporter`) | Menghasilkan dokumen `.xlsx` terdiri atas 6 *sheet* terformat (`1. Form 1-5 Konteks & Tim`, `2. Form 6-7 Kom & Kontak`, `3. Form 8 Sumber Daya & TIK`, `4. Form 9 Kritikalitas BIA 1.0`, `5. Form 10-11 BIA & Strategi`, `6. Form 12-13 Uji & Evaluasi`), dilengkapi mekanisme *fallback* data *baseline* dari konteks tahun sebelumnya dan penurunan strategi otomatis dari skenario BIA 1.1. |

## 5. Test Strategy

Metode pengujian yang digunakan dalam melakukan uji coba setiap fitur dijelaskan sebagai berikut:

| Fitur | Metode |
| :--- | :--- |
| Service Kalkulator Kritikalitas (`MkbKritikalitasCalculator`) | White Box (Path, Branch, Condition Coverage, & Boundary Value Analysis) |
| Model Hooks (`MkbStrategiPemulihan`, `MkbKonteks`, `MkbAnalisisDampak`, `MkbUjiCoba`), Skema Database, & Seeder (`RefKriteriaBiaSeeder`) | White Box (Condition, Branch, & Statement Coverage) |
| Gerbang Keamanan Middleware Admin & Isolasi Operator (`EnsureKonteksAccessible`) | White Box (Path & Condition Coverage) |
| Integrasi Komponen Livewire (Konteks, Hub 8-Langkah, Formulir 1–13, & Tempat Sampah) | White Box (Path, Branch, Condition, & Statement Coverage) |
| Layanan Ekspor Kertas Kerja Excel 6 Sheet (`MkbExcelExporter`) | White Box (Path, Branch, & Statement Coverage) |

## 6. Item Pass

Kriteria yang harus dipenuhi setiap pengujian software agar dinyatakan lulus uji atau berhasil adalah sebagai berikut:

* 6.1. 100% dari seluruh Test Cases (106 kasus dengan 698 assertions) tidak boleh mengalami error dan harus sukses dijalankan tanpa melempar kegagalan (kecuali simulasi kondisi abort/exception).
* 6.2. Waktu eksekusi kinerja seluruh pengujian (106 tes MKB) harus diselesaikan dalam durasi kurang dari 45 detik (~31.08 detik saat realisasi).
* 6.3. Target minimal Code Coverage sub-modul MKB adalah >70%.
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
| Pengujian Fitur Manajemen Keberlangsungan Bisnis / BCP-DRP (Logika Inti Kalkulator BIA, Model Hooks, Middleware, Livewire Components Form 1–13, Tempat Sampah, & Ekspor Excel) | Lucky Dio Candra Purnama |
