# PEMIRA FASILKOM UPN "Veteran" Jawa Timur

Aplikasi e-voting PEMIRA Fakultas Ilmu Komputer berbasis **Laravel 11**, **Inertia.js**, **Vue 3**, **TypeScript**, dan **Tailwind CSS**.

## Kebutuhan Sistem
- PHP 8.2 - 8.4 dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `xml`, `ctype`, `json`, dan `opcache`
- Composer
- Node.js >= 18 & npm
- MySQL 8+ atau MariaDB 10.6+
- Web server (Nginx / Apache) dengan dukungan HTTPS

*(Untuk pengembangan di laptop yang memakai PHP 8.5+, gunakan `composer install --ignore-platform-req=php`.)*

---

## Setup Lokal (Development)

1. Clone repository lalu masuk ke direktori project:
   ```bash
   git clone https://github.com/ferditri/pemira-2027.git
   cd pemira-2027
   ```
2. Install dependency backend dan frontend:
   ```bash
   composer install
   npm install
   ```
3. Salin `.env.example` menjadi `.env` lalu buat `APP_KEY`:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *(Di PowerShell Windows gunakan `Copy-Item .env.example .env`.)*
4. Buat database MySQL kosong (misalnya `pemira`), lalu sesuaikan `.env`:
   - Database (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`)
   - Google OAuth (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/auth/callback`)
   - Super Admin (`PEMIRA_ADMIN_EMAILS="email_admin@student.upnjatim.ac.id"`)
   - Jadwal voting lokal: server menolak akses bilik suara di luar `PEMIRA_VOTING_START` s.d. `PEMIRA_VOTING_DEADLINE`. Jika menguji alur voting di luar tanggal resmi, geser sementara `PEMIRA_VOTING_START` di `.env` lokal saja.
5. Jalankan migrasi database, buat symlink storage, dan build aset frontend:
   ```bash
   php artisan migrate
   php artisan storage:link
   npm run build
   ```
6. Jalankan server pengembangan (2 terminal):
   ```bash
   php artisan serve --host=127.0.0.1 --port=8000
   npm run dev
   ```

---

## Panduan Deployment Production

### 1. Konfigurasi Web Server, HTTPS & PHP (`php.ini`)
- **DocumentRoot wajib menunjuk ke `public/`** (contoh: `/var/www/pemira/public`), bukan ke root repository, agar `.env`, kode sumber, dan `storage/` tidak dapat diakses langsung dari web.
- **HTTPS wajib aktif** pada domain production. Google OAuth menolak redirect HTTP biasa pada domain publik, dan browser memblokir akses kamera untuk verifikasi KTM di luar HTTPS.
- **Pengaturan `php.ini` production**:
  - `expose_php = Off`
  - `display_errors = Off`
  - `register_argc_argv = Off`
  - `upload_max_filesize = 12M`
  - `post_max_size = 16M`
  - Aktifkan OPcache untuk performa eksekusi PHP.
- **Sinkronisasi waktu server (NTP)**: pastikan jam server sinkron dan akurat karena penegakan jadwal pemungutan suara di server (`VotingSchedule`) mengacu ke zona waktu `Asia/Jakarta`.
- **Reverse proxy / web server**:
  - Atur batas ukuran body request (misal `client_max_body_size 16m;`).
  - Hindari pemasangan rate limit terlalu ketat di level proxy untuk jalur `/auth/*`. Aplikasi sudah menyediakan limiter khusus `oauth` sebesar `300 request/menit/IP` agar mahasiswa yang login bersamaan dari satu IP publik atau jaringan kampus yang sama tetap dapat masuk tanpa HTTP 429.

### 2. Instalasi Kode & Build Aset di Server
1. Clone repository atau tarik update di server:
   ```bash
   git clone https://github.com/ferditri/pemira-2027.git pemira
   cd pemira
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   ```
2. Pastikan permission folder yang ditulis Laravel:
   ```bash
   chmod -R 775 storage bootstrap/cache
   ```
3. **Jika memakai Docker / container**: pasang direktori `storage/app` sebagai **persistent volume** (dan pastikan `.env` disuntikkan melalui environment/secret manager) agar foto KTM, swafoto pemilih, foto kandidat, serta arsip reset suara tidak hilang saat container di-rebuild.

### 3. Konfigurasi `.env` Production (Wajib Teliti)
Salin `.env.example` menjadi `.env` langsung di server. **Jangan pernah menyalin file `.env` dari perangkat developer lokal ke server production.**

```env
APP_NAME="PEMIRA FASILKOM 2027"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-resmi-anda.ac.id
APP_KEY=

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=info

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pemira_prod
DB_USERNAME=pemira_app
DB_PASSWORD=GANTI_DENGAN_PASSWORD_KUAT

GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=https://domain-resmi-anda.ac.id/auth/callback

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true

TRUSTED_PROXIES=127.0.0.1
TELESCOPE_ENABLED=false
CACHE_STORE=database
QUEUE_CONNECTION=database

PEMIRA_ADMIN_EMAILS="admin1@student.upnjatim.ac.id"
PEMIRA_ALLOWED_EMAIL_DOMAIN="student.upnjatim.ac.id"
AUTH_ALLOW_ANY_EMAIL=false

PEMIRA_SUPPORT_WHATSAPP=6283139721860
PEMIRA_TUTORIAL_VIDEO_ID=_Zpm7Rbca1A
PEMIRA_INSTAGRAM_URL=https://www.instagram.com/pemirafasilkom/
PEMIRA_YOUTUBE_URL=https://www.youtube.com/@pemirafasilkomupnvjt

# Wajib format ISO dengan offset +07:00 (kosong/salah format = pemungutan tertutup otomatis)
PEMIRA_VOTING_START=2026-12-17T00:00:00+07:00
PEMIRA_VOTING_DEADLINE=2026-12-18T23:59:00+07:00
PEMIRA_VOTING_DEADLINE_LABEL="Jumat, 18 Desember 2026 pukul 23.59 WIB"
PEMIRA_COUNTDOWN_TARGET=2026-12-17T00:00:00+07:00
PEMIRA_COUNTDOWN_END=2026-12-18T23:59:00+07:00
PEMIRA_COUNTDOWN_LABEL="Pemungutan Suara Dimulai Dalam"
```

Aturan keamanan konfigurasi yang wajib dipatuhi:
- **`APP_KEY` wajib digenerate baru** di server lewat `php artisan key:generate --force` saat setup pertama kali. Jangan menggunakan key dari riwayat git atau dari environment lain.
- **Jangan aktifkan debug atau bypass login di server**: `APP_ENV` wajib `production`, `APP_DEBUG=false`, `AUTH_ALLOW_ANY_EMAIL=false`, dan `TELESCOPE_ENABLED=false`. Aplikasi juga memaksa `app.debug=false` serta mematikan bypass email secara otomatis (*fail-closed*) di luar environment `local`/`testing`.
- **`TRUSTED_PROXIES`**: isi secara spesifik dengan IP atau CIDR reverse proxy yang meneruskan request ke aplikasi (misal `127.0.0.1` untuk Nginx lokal atau IP proxy internal). Hindari `TRUSTED_PROXIES=*` bila backend/PHP-FPM dapat diakses langsung tanpa melalui proxy.
- **Isolasi Database**: jangan ekspos port database ke internet publik. Gunakan akun database khusus yang hanya memiliki hak akses ke database `pemira_prod` (bukan `root`), dan nonaktifkan atau batasi akses IP ke panel DB seperti phpMyAdmin selama masa pemilihan.

### 4. Migrasi Database, Storage & Cache Awal
Buat database kosong `pemira_prod`, lalu jalankan:

```bash
php artisan key:generate --force
php artisan migrate --force
php artisan storage:link
php artisan optimize
```

- Jangan menjalankan `--seed` di server production (`DatabaseSeeder` juga otomatis menolak eksekusi ketika `APP_ENV=production`).
- Pastikan migrasi `2026_12_13_000001_add_ballot_group_index_to_ballot_details_table` berstatus `Ran` karena indeks komposit tersebut diperlukan untuk mencegah kegagalan transaksi saat ratusan pemilih mengirimkan suara bersamaan.

### 5. Konfigurasi Google Cloud Console (OAuth)
Pada **Google Auth Platform -> Clients -> Web application**:
1. **Authorized JavaScript origins**: tambahkan `https://domain-resmi-anda.ac.id`
2. **Authorized redirect URIs**: tambahkan `https://domain-resmi-anda.ac.id/auth/callback`
3. **Publishing status**: ubah ke **In production** agar semua mahasiswa beremail resmi dapat login tanpa perlu didaftarkan manual sebagai test user.

### 6. Verifikasi Wajib Setelah Deploy
Jalankan pemeriksaan ini di terminal server:

```bash
php artisan about
php artisan migrate:status
php artisan tinker --execute="dump(['env' => app()->environment(), 'debug' => config('app.debug'), 'bypass' => config('pemira.auth_allow_any_email'), 'schedule_open' => \App\Support\VotingSchedule::isOpen()]);"
```

Nilai yang harus muncul sebelum jam resmi pemilihan dimulai:
- `env`: `"production"`
- `debug`: `false`
- `bypass`: `false`
- `schedule_open`: `false` (otomatis `true` saat waktu server memasuki `PEMIRA_VOTING_START` s.d. sebelum `PEMIRA_VOTING_DEADLINE`)

Pemeriksaan tambahan melalui browser:
- Mengakses `/dev/login/123` dan `/telescope` harus menghasilkan **404**.
- Login dengan email di luar `PEMIRA_ALLOWED_EMAIL_DOMAIN` (selain admin terdaftar) harus ditolak.
- Login dengan email kampus yang belum ada di **Daftar Pemilih (Whitelist)** harus ditolak.

### 7. Prosedur Update Kode (Deployment Ulang)
Setiap kali ada commit baru di `main`, **jangan hapus file `.env` maupun direktori `storage/app/`**. Jalankan urutan perintah berikut di server:

```bash
git pull origin main
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
```

Jika hanya mengubah isi `.env`, cukup jalankan:

```bash
php artisan config:cache
```

### 8. Operasional & Backup
- **Otorisasi Sesi & Hasil**: hanya `admin` yang dapat membuka atau menutup sesi pemilihan. Selama pemilihan berstatus terbuka, perolehan hasil rekap diblokir untuk semua peran (termasuk `admin`).
- **Koreksi Keabsahan Surat Suara**: setelah sesi ditutup, review verifikasi KTM tidak lagi mengubah surat suara yang sudah divalidasi di rekap. Koreksi setelah penutupan dilakukan oleh `admin` melalui reset validasi rekap pada organisasi terkait.
- **Simulasi / Gladi Bersih Sebelum Hari-H**: ubah sementara `PEMIRA_VOTING_START` dan `PEMIRA_VOTING_DEADLINE` di `.env` server lalu jalankan `php artisan config:cache`. Setelah simulasi selesai, reset organisasi uji, kembalikan ke jadwal resmi, lalu jalankan lagi `php artisan config:cache`.
- **Backup Berkala**: lakukan dump database (`mysqldump`) serta salin direktori `storage/app/private/` dan `storage/logs/laravel.log` sebelum bilik suara dibuka, secara berkala selama pemilihan berlangsung, dan sesaat setelah penutupan. Simpan hasil backup di media terpisah dengan akses terbatas.

---

## Pengujian Otomatis
Untuk menjalankan seluruh automated test (otorisasi, jadwal, rate limiter, transaksi voting, dan alur admin):

```bash
php artisan test
```
