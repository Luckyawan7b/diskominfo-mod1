# Panduan Deploy Gratis Persiapan Pameran / Expo — SITERA (Railway All-in-One)

Panduan ini disiapkan khusus untuk mendeploy aplikasi **SITERA** dalam **1 akun & 1 dashboard** menggunakan **Railway (30-Day Free Trial \$5 kredit, tanpa kartu kredit)**:

- **Web App (PHP 8.3 FrankenPHP + Vite 8):** Service Docker langsung dari repo GitHub (`railway.json` + `Dockerfile`)
- **Database MySQL:** **Railway Managed MySQL** (1-klik di project yang sama, terhubung lewat jaringan privat)
- **Storage Lampiran Permanen:** **Railway Persistent Volume** di `/app/storage/app/public` *(plus fallback opsional Backblaze B2 S3 jika kuota volume dibatasi)*

---

## 1. Prasyarat (Di Laptop Lokal)

1. Generate `APP_KEY` baru untuk production lewat terminal di folder project:
   ```powershell
   php artisan key:generate --show
   ```
   Salin hasilnya (berawalan `base64:...`) dan simpan sementara — jangan pakai `APP_KEY` lokal Anda.
2. Pastikan seluruh perubahan terbaru (`railway.json`, `Dockerfile`, `docker/`, `DEPLOY_EXPO.md`, dll.) sudah di-commit dan di-push ke repository GitHub Anda (`origin`).

---

## 2. Buat Project Web + MySQL di Railway (1 Dashboard)

1. Buka [Railway](https://railway.com/) dan **Login with GitHub** *(tidak memerlukan kartu kredit untuk mendapatkan 30-Day Trial \$5)*.
2. Klik **New Project → Deploy from GitHub repo**, lalu pilih repository `diskominfo-mod1`.
   - Railway akan otomatis mendeteksi [railway.json](railway.json) dan membangun container dari [Dockerfile](Dockerfile).
   - *(Deploy pertama boleh dibiarkan dulu sambil kita memasang MySQL dan Environment Variables di langkah berikutnya.)*
3. Masih di kanvas project yang sama, klik **+ New → Database → Add MySQL**.
   - Tunggu sampai kartu service **MySQL** muncul di samping service aplikasi web Anda.

---

## 3. Pasang Persistent Volume untuk Lampiran Upload

Agar berkas bukti lampiran MPR yang di-upload saat demo expo tidak hilang jika container restart:

1. Klik kartu **Web Service** (`diskominfo-mod1`) → buka tab **Settings** (atau klik kanan kanvas → **Volume**) → pilih **Add Volume**.
2. Isi **Mount Path** persis seperti ini:
   ```text
   /app/storage/app/public
   ```
3. Simpan perubahan.

> **Catatan Jika Akun Trial Anda Hanya Membatasi 1 Volume per Project** *(1 volume sudah terpakai otomatis oleh MySQL)*:
> Tidak perlu khawatir — kode SITERA tetap mendukung penyimpanan **Backblaze B2 (10 GB gratis tanpa kartu kredit)**. Cukup lewati pemasangan Volume pada Web Service, ubah `PUBLIC_DISK_DRIVER=s3` pada Langkah 5, dan tambahkan variabel `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT`, `AWS_URL`, serta `AWS_USE_PATH_STYLE_ENDPOINT=true`.

---

## 4. Generate Domain Publik HTTPS

1. Buka kartu **Web Service** (`diskominfo-mod1`) → tab **Settings** → bagian **Networking → Public Networking**.
2. Klik **Generate Domain** dan masukkan port container:
   ```text
   8080
   ```
3. Railway akan langsung memberikan URL HTTPS siap pakai, misalnya:
   ```text
   https://diskominfo-mod1-production.up.railway.app
   ```
   *(Anda bisa mengklik ikon edit jika ingin merapikan nama subdomain selama masih tersedia.)*

---

## 5. Isi Environment Variables (1x Paste lewat Raw Editor)

1. Buka kartu **Web Service** → tab **Variables** → klik tombol **Raw Editor**.
2. Tempel seluruh blok di bawah ini, lalu **ganti** nilai `APP_KEY` dan `DEMO_USER_PASSWORD` sesuai keinginan Anda:

```dotenv
APP_NAME=SITERA
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:GANTI_DENGAN_HASIL_KEY_GENERATE_SHOW
APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=en

LOG_CHANNEL=stderr
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_URL=${{MySQL.MYSQL_URL}}

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync

FILESYSTEM_DISK=local
PUBLIC_DISK_DRIVER=local

RUN_MIGRATIONS=true
AUTO_SEED=true
SEED_DEMO_DATA=true
DEMO_USER_PASSWORD=SiteraExpo2026!
```

> **Catatan:**
> - Pastikan nama referensi database di `${{MySQL.MYSQL_URL}}` cocok dengan nama kartu service MySQL Anda di kanvas Railway (secara default bernama `MySQL`).
> - Jika Anda memakai nama lain atau ingin mengisi satu per satu, gunakan `${{MySQL.MYSQLHOST}}`, `${{MySQL.MYSQLPORT}}`, `${{MySQL.MYSQLDATABASE}}`, `${{MySQL.MYSQLUSER}}`, `${{MySQL.MYSQLPASSWORD}}`.
> - Bila mengisi lewat form satu per satu di tab **Variables** (bukan Raw Editor), tulis nilainya **tanpa tanda kutip** (mis. `true` bukan `"true"`, `password` bukan `"password"`).

3. Klik **Update Variables / Save** lalu klik **Deploy** (atau **Redeploy**).
4. Pantau tab **Deploy Logs**: container akan otomatis melakukan migrasi database (dengan retry otomatis jika MySQL masih pemanasan), mengisi `DatabaseSeeder` (data referensi + data demo 2025 + akun demo), menampilkan ringkasan `Database summary: ...`, lalu menyalakan FrankenPHP dan lulus health check `/up`.

### Cara Reset / Migrasi Ulang Database dari Nol di Railway
Jika sewaktu-waktu sebelum expo Anda ingin menghapus seluruh isi database Railway dan mengisi ulang data demo dari awal (misalnya untuk mereset password atau mencoba ulang seeding):
1. Tambahkan variabel `FRESH_MIGRATE` dengan nilai `true` di tab **Variables** service Web → klik **Redeploy**.
2. Pastikan di **Deploy Logs** muncul `Running fresh database migration` dan `Database summary: roles=..., users=4, layanans=6, seed_demo_data=true`.
3. **PENTING:** Segera ubah `FRESH_MIGRATE` menjadi `false` atau hapus variabel tersebut setelah berhasil login agar restart container berikutnya tidak mengulang reset database.

---

## 6. Pengaturan Anti-Sleep Selama Jam Pameran (Hari-H Expo)

Pada Railway Trial/Free, layanan dapat masuk mode hemat (*App Sleeping / Serverless*) jika tidak ada trafik keluar/masuk selama 5–10 menit:

1. Menjelang acara expo dimulai, buka **Settings** pada kedua service (**Web Service** dan **MySQL**).
2. Pastikan opsi **App Sleeping / Enable Serverless** dalam keadaan **OFF (nonaktif)** selama jam pameran berlangsung agar tidak ada jeda bangun (*cold-start*) saat pengunjung scan QR Code.
3. *(Opsional tambahan)* Jika Anda mengaktifkan *App Sleeping* di luar hari pameran untuk menghemat kredit \$5, Anda juga bisa memakai [UptimeRobot](https://uptimerobot.com/) gratis (monitor HTTP setiap **5 menit** ke `https://<domain-railway-anda>/up`) khusus selama periode expo saja.

---

## 7. Akun Demo & Checklist Pengujian Pasca-Deploy

### Akun Demo Siap Pakai (Hasil Seeding Otomatis)
Password seluruh akun mengikuti nilai `DEMO_USER_PASSWORD` yang Anda isi pada Langkah 5:

| Role | Email Login | Instansi |
| :--- | :--- | :--- |
| **Admin** | `admin@diskominfo.test` | Dinas Komunikasi dan Informatika (Diskominfo) |
| **Operator** | `operator.diskominfo@diskominfo.test` | Dinas Komunikasi dan Informatika (Diskominfo) |
| **Operator** | `operator.bappeda@diskominfo.test` | Badan Perencanaan Pembangunan Daerah (Bappeda) |
| **Operator** | `operator.dinkes@diskominfo.test` | Dinas Kesehatan (Dinkes) |

### Checklist Pengujian Sebelum Expo Dimulai
- [ ] Buka `https://<domain-railway-anda>/up` — pastikan muncul status **HTTP 200 OK**.
- [ ] Buka halaman `/login` lewat HTTPS, centang widget **ALTCHA ("Saya bukan robot")**, dan pastikan berhasil login sebagai Admin & Operator.
- [ ] Cek halaman Dashboard & daftar layanan demo (6 layanan lintas 3 OPD tampil lengkap).
- [ ] Masuk ke salah satu layanan → modul **MPR → Pelaksanaan (Logbook)** → upload 1 file uji coba (PDF/JPG) → pastikan upload berhasil tanpa error 401/419 dan klik tautan lampirannya terbuka normal.
- [ ] Uji **Export Excel** pada 1 modul dan **Download Bundel ZIP Layanan** untuk memastikan ekstensi `zip`/`gd` berjalan lancar.
- [ ] Buat QR Code menuju `https://<domain-railway-anda>` untuk materi booth pameran dan uji scan langsung dari HP lewat jaringan seluler (bukan WiFi lokal).

---

## 8. Backup Plan Hari-H Expo (Jaring Pengaman 1 Menit)

Jika internet lokasi pameran bermasalah atau kredit Railway habis di tengah acara, gunakan **Laragon lokal** di laptop booth:

1. Pastikan database lokal `diskominfoku` di Laragon selalu memiliki data demo terbaru (`php artisan migrate:fresh --seed`).
2. Jika butuh link publik darurat untuk HP pengunjung selama laptop terhubung tethering seluler, jalankan **Cloudflare Quick Tunnel** tanpa akun:
   ```powershell
   php artisan serve --port=8000
   ```
   Di terminal terpisah:
   ```powershell
   cloudflared tunnel --url http://localhost:8000
   ```
   Dalam hitungan detik muncul URL HTTPS `https://xxxx.trycloudflare.com` yang langsung mengarah ke laptop booth.
3. Jika internet lokasi pameran mati total, buka langsung `http://localhost:8000` di browser laptop booth untuk demo offline (widget ALTCHA SITERA 100% self-hosted sehingga tetap berfungsi tanpa internet).
