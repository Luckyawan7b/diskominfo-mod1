# SITERA — Sistem Informasi Terintegrasi Layanan Pemerintah Daerah

![PHP](https://img.shields.io/badge/PHP-%5E8.3-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-%5E13.17-FF2D20?logo=laravel&logoColor=white)
![Livewire](https://img.shields.io/badge/Livewire-%5E4.4-FB70A9?logo=livewire&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-%5E4.0-06B6D4?logo=tailwindcss&logoColor=white)
![PHPUnit](https://img.shields.io/badge/PHPUnit-%5E12.5-3C9CD7?logo=php&logoColor=white)

**SITERA** adalah aplikasi web tata kelola layanan pemerintahan digital berbasis kerangka Sistem Pemerintahan Berbasis Elektronik (SPBE) untuk Perangkat Daerah (OPD) yang dikelola oleh Dinas Komunikasi dan Informatika (Diskominfo). Aplikasi ini mengintegrasikan pengelolaan Katalog Layanan SPBE, lima modul manajemen tata kelola inti lintas tahun, serta fitur ekspor kertas kerja terstandar dalam satu platform terpadu.

## Daftar Isi

- [Tentang Aplikasi & Arsitektur Ringkas](#tentang-aplikasi--arsitektur-ringkas)
- [Ringkasan Fitur & Modul Utama](#ringkasan-fitur--modul-utama)
- [Tech Stack](#tech-stack)
- [Prasyarat](#prasyarat)
- [Instalasi & Menjalankan Lokal](#instalasi--menjalankan-lokal)
- [Akun Bawaan (Development / Testing)](#akun-bawaan-development--testing)
- [Pengujian (Testing)](#pengujian-testing)
- [Operasional & Deployment Produksi](#operasional--deployment-produksi)
- [Struktur Direktori](#struktur-direktori)
- [Lisensi & Atribusi](#lisensi--atribusi)

## Tentang Aplikasi & Arsitektur Ringkas

SITERA dirancang untuk mendukung kolaborasi tata kelola layanan digital antara Perangkat Daerah dan Diskominfo dengan pembagian dua peran utama:

- **Operator Perangkat Daerah (OPD)**: mengelola katalog layanan milik instansinya, mengisi lima modul tata kelola SPBE secara terstruktur lintas tahun penilaian, serta mengunduh kertas kerja Excel dan bundel arsip layanan.
- **Admin Diskominfo**: memantau seluruh layanan dan progres lima modul lintas Perangkat Daerah (`/admin/review`), mengelola akun pengguna (`/admin/user`), serta memulihkan atau menghapus permanen data melalui Tempat Sampah Terpusat (`/admin/trash`).

```mermaid
flowchart LR
    subgraph Pengguna
        OP["Operator Perangkat Daerah"]
        AD["Admin Diskominfo"]
    end

    subgraph SITERA["Aplikasi SITERA (Laravel + Livewire)"]
        AUTH["Autentikasi & ALTCHA"]
        KAT["Katalog Layanan SPBE"]
        MOD["5 Modul Tata Kelola SPBE\n(MR • MPN • MPR • MKB • MRP)"]
        MON["Monitoring Admin, Manajemen User\n& Tempat Sampah Terpusat"]
        EXP["Mesin Ekspor\nExcel (.xlsx) & Bundel (.zip)"]
    end

    OP --> AUTH
    AD --> AUTH
    AUTH --> KAT
    KAT --> MOD
    MOD --> EXP
    AD --> MON
    MON --> KAT
```

## Ringkasan Fitur & Modul Utama

### Lima Modul Tata Kelola SPBE

| Modul | Fokus Utama | Prefix Rute |
| :--- | :--- | :--- |
| **Manajemen Risiko (MR)** | Identifikasi, analisis, perlakuan, pemetaan, dan pemantauan risiko layanan SPBE. | `/manajemen-risiko` |
| **Manajemen Pengetahuan (MPN)** | Perencanaan, pengumpulan, pemanfaatan, alih pengetahuan, dan evaluasi aset pengetahuan layanan. | `/manajemen-pengetahuan` |
| **Manajemen Perubahan (MPR)** | Perencanaan, analisis dampak & risiko, pelaksanaan, dan evaluasi perubahan layanan maupun organisasi. | `/manajemen-perubahan` |
| **Manajemen Keberlangsungan Bisnis (MKB)** | Penilaian kritikalitas, analisis dampak bisnis (BIA), strategi pemulihan (BCP/DRP), serta uji coba dan evaluasi. | `/manajemen-keberlangsungan` |
| **Manajemen Relasi Pengguna (MRP)** | Pengelolaan permintaan layanan (SLA), kueri/keluhan, insiden, dan akar masalah pengguna layanan. | `/manajemen-relasi` |

### Fitur Lintas Modul

- **Katalog Layanan SPBE Multi-Tahun**: pengelolaan portofolio layanan per Perangkat Daerah dengan pencatatan tahunan untuk kelima modul.
- **Ekspor Kertas Kerja & Bundel Layanan**: unduhan langsung kertas kerja Excel (`.xlsx`) per modul maupun arsip bundel lengkap per layanan (`.zip`).
- **Monitoring Admin & Tempat Sampah Terpusat**: pemantauan lintas OPD, manajemen pengguna, serta mekanisme *soft delete* dengan fitur pulihkan (*restore*) atau hapus permanen.
- **Keamanan Autentikasi**: proteksi halaman login menggunakan verifikasi *self-hosted* ALTCHA Proof-of-Work (tanpa ketergantungan layanan eksternal) serta *rate limiting*.
- **Antarmuka Modern**: pengalaman reaktif berbasis Livewire 4 dengan dukungan *Light & Dark Mode*.

## Tech Stack

| Lapisan | Teknologi |
| :--- | :--- |
| **Backend & Framework** | PHP `^8.3`, Laravel `^13.17` |
| **Full-Stack UI** | Livewire `^4.4` |
| **Frontend & Build Tool** | Tailwind CSS `^4.0`, Vite `^8.0` |
| **Ekspor Dokumen** | `phpoffice/phpspreadsheet` (`^5.11`), PHP `ZipArchive` |
| **Database** | MySQL / MariaDB (direkomendasikan) atau SQLite |
| **Pengujian & Kualitas Kode** | PHPUnit `^12.5`, Laravel Pint `^1.27` |

## Prasyarat

Pastikan lingkungan pengembangan atau server memenuhi kebutuhan berikut sebelum instalasi:

- **PHP** `>= 8.3` dengan ekstensi aktif: `bcmath`, `ctype`, `fileinfo`, `gd`, `mbstring`, `openssl`, `pdo` (`pdo_mysql` dan/atau `pdo_sqlite`), `xml`, dan `zip`.
- **Composer** `>= 2.x`
- **Node.js** `>= 20.x` dan **npm**
- **Database**: MySQL `>= 8.0` / MariaDB `>= 10.6` (direkomendasikan untuk operasional dan *test suite*), atau SQLite (untuk uji coba cepat lokal).

## Instalasi & Menjalankan Lokal

1. **Clone repositori** dan masuk ke direktori proyek:
   ```bash
   git clone <url-repositori> diskominfo-mod1
   cd diskominfo-mod1
   ```

2. **Instal dependensi PHP dan frontend**:
   ```bash
   composer install
   npm install
   ```

3. **Salin konfigurasi environment dan buat *application key***:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Konfigurasi database pada `.env`**:
   - **Opsi A — MySQL / MariaDB (direkomendasikan)**: sesuaikan konfigurasi berikut pada `.env` (ganti baris `DB_CONNECTION=sqlite` bawaan `.env.example`):
     ```env
     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=sitera
     DB_USERNAME=root
     DB_PASSWORD=
     ```
   - **Opsi B — SQLite (uji coba cepat)**: pertahankan `DB_CONNECTION=sqlite` pada `.env` lalu buat file `database/database.sqlite`.

5. **Buat *symbolic link* storage** untuk akses berkas lampiran:
   ```bash
   php artisan storage:link
   ```

6. **Jalankan migrasi dan *seeder***:
   ```bash
   php artisan migrate --seed
   ```

7. **Jalankan server pengembangan lokal**:
   ```bash
   composer run dev
   ```
   Atau jalankan secara terpisah pada dua terminal:
   ```bash
   php artisan serve
   npm run dev
   ```

> [!TIP]
> Tersedia pintasan `composer run setup` yang menjalankan `composer install`, penyalinan `.env`, `key:generate`, `migrate --force`, `npm install`, dan `npm run build` secara otomatis. Setelahnya, tetap jalankan `php artisan storage:link` dan `php artisan db:seed` apabila membutuhkan data awal.

## Akun Bawaan (Development / Testing)

Pada environment `local` dan `testing`, `DatabaseSeeder` otomatis membuat akun contoh berikut (seluruhnya menggunakan password `password`):

| Peran | Perangkat Daerah | Email | Password |
| :--- | :--- | :--- | :--- |
| Admin | Diskominfo | `admin@diskominfo.test` | `password` |
| Operator | Diskominfo | `operator.diskominfo@diskominfo.test` | `password` |
| Operator | Bappeda | `operator.bappeda@diskominfo.test` | `password` |
| Operator | Dinkes | `operator.dinkes@diskominfo.test` | `password` |

> [!NOTE]
> `DatabaseSeeder` memisahkan data master referensi (berjalan di semua environment) dari `UserSeeder` serta `DemoDataSeeder` (hanya berjalan pada environment `local` dan `testing`).

## Pengujian (Testing)

Proyek ini dilengkapi **86 file** Unit dan Feature Test di direktori `tests/Unit` dan `tests/Feature`.

Sebelum menjalankan pengujian, perhatikan konfigurasi pada [phpunit.xml](phpunit.xml): *test suite* diarahkan ke database MySQL lokal (`127.0.0.1:3306`, nama database `diskominfo_testing`, user `root`, password kosong). Pastikan database `diskominfo_testing` sudah tersedia atau sesuaikan konfigurasi lokal Anda.

Jalankan seluruh *test suite* dengan salah satu perintah berikut:

```bash
php artisan test
# atau
composer run test
```

Untuk memeriksa konsistensi gaya penulisan kode PHP menggunakan Laravel Pint:

```bash
./vendor/bin/pint --test
```

## Operasional & Deployment Produksi

### Perintah Artisan Pemeliharaan

- **Membersihkan berkas lampiran *orphan*** (berkas fisik maupun catatan lampiran yang sudah tidak memiliki induk):
  ```bash
  php artisan lampiran:bersihkan-orphan
  ```
- **Normalisasi data lokasi penyimpanan lama** (opsional saat migrasi data historis; gunakan `--dry-run` terlebih dahulu untuk pratinjau):
  ```bash
  php artisan mpn:migrasi-lokasi-penyimpanan --dry-run
  php artisan mpn:migrasi-lokasi-penyimpanan
  ```

### Checklist Ringkas Deployment Produksi

1. Atur `.env` produksi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-instansi.go.id`, `APP_TIMEZONE=Asia/Jakarta`, serta kredensial database produksi.
2. Instal dependensi produksi dan kompilasi aset frontend:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   ```
3. Pastikan *symbolic link* storage aktif (`php artisan storage:link`) serta direktori `storage/` dan `bootstrap/cache/` memiliki izin tulis (*write permission*) untuk user web server.
4. Jalankan migrasi dan pengisian data master referensi:
   ```bash
   php artisan migrate --force
   php artisan db:seed --force
   ```
5. Buat akun Admin produksi pertama secara aman (misalnya melalui `php artisan tinker`), lalu aktifkan optimasi cache Laravel:
   ```bash
   php artisan optimize
   ```

## Struktur Direktori

```text
.
├── app/          # Model, Livewire components, Controllers, Services, Observers, Commands
├── bootstrap/    # Inisialisasi aplikasi dan registrasi middleware/routing
├── config/       # Konfigurasi Laravel dan paket pihak ketiga
├── database/     # Migrasi skema, factories, dan seeders (data master & demo)
├── public/       # Document root web server dan hasil kompilasi aset (build)
├── resources/    # Blade views, komponen UI, CSS (Tailwind), dan JavaScript
├── routes/       # Definisi rute web (web.php) dan console (console.php)
└── tests/        # Unit dan Feature tests (PHPUnit)
```

## Lisensi & Atribusi

Dikembangkan dan dikelola untuk **Dinas Komunikasi dan Informatika (Diskominfo)** guna mendukung tata kelola layanan Sistem Pemerintahan Berbasis Elektronik (SPBE) pada Perangkat Daerah (penggunaan internal instansi).
