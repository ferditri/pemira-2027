# Panduan Deploy, Hosting Lab & Operasional Hari-H - PEMIRA FASILKOM 2027

Panduan urut untuk setup pertama kali di server lab, update kode setelah tarik dari GitHub, tes H-1, dan operasional hari pemilihan.

---

## 1. Persiapan Server Lab, Domain & HTTPS

1. **Arahkan DocumentRoot ke Folder `public/`**
   - Web server (Nginx / Apache / container lab) wajib menunjuk ke `.../pemira/public`, bukan ke root repository, agar `.env`, `storage/`, dan kode sumber tidak bisa diakses publik.
2. **Aktifkan SSL / HTTPS (`https://`)**
   - Domain resmi wajib HTTPS sebelum tes login dan kamera karena:
     - Google OAuth produksi menolak redirect HTTP biasa pada domain publik.
     - Fitur kamera KYC (foto KTM & swafoto) hanya diizinkan browser pada `https://` (atau `localhost`).
3. **Konfigurasi `php.ini` Production**
   - `expose_php = Off`
   - `display_errors = Off`
   - `register_argc_argv = Off`
   - `upload_max_filesize = 12M` dan `post_max_size = 16M`
   - Pastikan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `xml`, `ctype`, `json` dan OPcache aktif.
4. **Sinkronisasi Jam Server (NTP)**
   - Pastikan waktu sistem server sinkron (NTP). Aturan jadwal server (`VotingSchedule`) memakai zona waktu `Asia/Jakarta` dan menolak suara di luar jam resmi secara ketat (*fail-closed*).
5. **Batas Request Web Server / Proxy**
   - Pasang batas ukuran body request (misal `client_max_body_size 16m;`) di Nginx/Traefik.
   - Jangan pasang rate limit terlalu ketat di proxy untuk `/auth/*` karena limiter aplikasi (`oauth`) sudah diset `300 request/menit/IP` untuk menampung mahasiswa yang login serentak dari WiFi kampus.

---

## 2. Tarik Kode & Build Pertama Kali di Server

Masuk ke direktori project di server (atau di dalam container), lalu jalankan:

```bash
git clone https://github.com/ferditri/pemira-2027.git pemira
cd pemira
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

Pastikan hak tulis direktori Laravel untuk user web server (misal `www-data` di Linux):

```bash
chmod -R 775 storage bootstrap/cache
```

*(Jika server tidak menyediakan Node.js/npm, build dulu di laptop dengan `npm run build` lalu unggah isi folder `public/build/` ke server.)*

---

## 3. Pengaturan `.env` Production (Wajib Teliti)

Salin `.env.example` menjadi `.env` di server, **jangan pernah menyalin `.env` dari laptop lokal**.

```env
APP_NAME="PEMIRA FASILKOM 2027"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-lab-anda.ac.id
APP_KEY=

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=info

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pemira_prod
DB_USERNAME=pemira_app
DB_PASSWORD=GANTI_PASSWORD_DB_KUAT

GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=https://domain-lab-anda.ac.id/auth/callback

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true

TRUSTED_PROXIES=127.0.0.1
TELESCOPE_ENABLED=false
CACHE_STORE=database
QUEUE_CONNECTION=database

PEMIRA_ADMIN_EMAILS="25082010135@student.upnjatim.ac.id"
PEMIRA_ALLOWED_EMAIL_DOMAIN="student.upnjatim.ac.id"
AUTH_ALLOW_ANY_EMAIL=false

PEMIRA_SUPPORT_WHATSAPP=6283139721860
PEMIRA_TUTORIAL_VIDEO_ID=_Zpm7Rbca1A
PEMIRA_INSTAGRAM_URL=https://www.instagram.com/pemirafasilkom/
PEMIRA_YOUTUBE_URL=https://www.youtube.com/@pemirafasilkomupnvjt

# Wajib format ISO dengan offset +07:00 (kosong atau salah format = bilik suara terkunci)
PEMIRA_VOTING_START=2026-12-17T00:00:00+07:00
PEMIRA_VOTING_DEADLINE=2026-12-18T23:59:00+07:00
PEMIRA_VOTING_DEADLINE_LABEL="Jumat, 18 Desember 2026 pukul 23.59 WIB"
PEMIRA_COUNTDOWN_TARGET=2026-12-17T00:00:00+07:00
PEMIRA_COUNTDOWN_END=2026-12-18T23:59:00+07:00
PEMIRA_COUNTDOWN_LABEL="Pemungutan Suara Dimulai Dalam"
```

### Poin Keamanan `.env` yang Tidak Boleh Terlewat
1. **`APP_KEY` baru**: wajib jalankan `php artisan key:generate --force` sekali saat setup awal di server. Jangan pakai key dari riwayat git lama atau dari laptop lain.
2. **Jangan pernah mengaktifkan bypass login di server**: `AUTH_ALLOW_ANY_EMAIL` wajib `false` dan `APP_DEBUG` wajib `false`. Kode juga mengunci kedua hal ini jika `APP_ENV` bukan `local`/`testing`.
3. **`TRUSTED_PROXIES`**: isi dengan IP/CIDR proxy reverse (misal `127.0.0.1` atau IP container Traefik). Hindari `*` jika port aplikasi/PHP-FPM masih bisa diakses langsung dari luar proxy.
4. **User Database khusus**: buat user MySQL/MariaDB yang hanya punya hak ke database `pemira_prod`, bukan user `root`. Batasi bind database ke `127.0.0.1` atau jaringan internal, dan matikan akses publik ke phpMyAdmin selama hari pemilihan.

---

## 4. Setup Database, Storage & Cache Awal

1. Buat database kosong `pemira_prod` di MySQL/MariaDB.
2. Jalankan migrasi tanpa `--seed` (`DatabaseSeeder` juga sudah otomatis menolak berjalan di `production`):
   ```bash
   php artisan key:generate --force
   php artisan migrate --force
   php artisan storage:link
   php artisan optimize
   ```
   *(Pastikan migrasi terbaru `2026_12_13_000001_add_ballot_group_index_to_ballot_details_table` berstatus `Ran` untuk mencegah deadlock saat vote serentak.)*

---

## 5. Konfigurasi Google Cloud Console

Buka **Google Auth Platform -> Clients -> Web application**:
1. **Authorized JavaScript origins**: tambahkan `https://domain-lab-anda.ac.id`
2. **Authorized redirect URIs**: tambahkan `https://domain-lab-anda.ac.id/auth/callback`
3. **Audience / Publishing status**: ubah menjadi **In production** supaya seluruh mahasiswa `@student.upnjatim.ac.id` bisa login tanpa perlu didaftarkan sebagai Test User.

---

## 6. Verifikasi Wajib Setelah Deploy Awal

Jalankan perintah berikut di server untuk memastikan konfigurasi production sudah terkunci:

```bash
php artisan about
php artisan migrate:status
php artisan tinker --execute="dump(['env' => app()->environment(), 'debug' => config('app.debug'), 'bypass' => config('pemira.auth_allow_any_email'), 'schedule_open' => \App\Support\VotingSchedule::isOpen()]);"
```

Hasil yang benar sebelum jam pemilihan dibuka:
- `env`: `"production"`
- `debug`: `false`
- `bypass`: `false`
- `schedule_open`: `false` (menjadi `true` otomatis saat masuk `PEMIRA_VOTING_START` s.d. sebelum `PEMIRA_VOTING_DEADLINE`)

Cek juga lewat browser:
- Buka `/dev/login/123` -> harus **404**.
- Buka `/telescope` -> harus **404**.
- Login pakai email Gmail biasa yang bukan admin -> harus ditolak.
- Login pakai email kampus yang belum masuk **Daftar Pemilih (Whitelist)** -> harus ditolak.

---

## 7. Cara Update Kode Setelah Deploy (Tarik Ulang dari GitHub)

Setiap kali ada perubahan baru yang sudah di-push ke `main` setelah server lab aktif, **JANGAN hapus folder `storage/app/` atau file `.env`**. Jalankan urutan perintah ini:

```bash
git pull origin main
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
```

Jika hanya mengubah isi file `.env` (misalnya mengganti jadwal gladi atau deadline), cukup jalankan:

```bash
php artisan config:cache
```

*(Jika server Docker/Dokploy me-rebuild container dari GitHub, pastikan folder `storage/app` dipasang sebagai **persistent volume** agar foto KTM, swafoto, foto kandidat, dan backup reset suara tidak hilang saat container dibuat ulang.)*

---

## 8. Isi Data Resmi & Cara Gladi Bersih Sebelum 17 Desember

1. Login sebagai email yang ada di `PEMIRA_ADMIN_EMAILS`.
2. Di panel `/admin`:
   - **Daftar Pemilih (Whitelist)**: tempel daftar seluruh NPM mahasiswa yang berhak memilih.
   - **Calon & Tipe**: buat/periksa Organisasi, Grup (BEM `major=null`, BLM per prodi), dan data Kandidat.
   - **Kandidat Landing**: atur kartu paslon & anggota BLM yang tampil di landing page.
   - **Verifikasi KTM**: unggah contoh peragaan asli di panel Contoh jika diperlukan.
   - **Pengguna**: tambahkan akun `committee` (panitia rekapitulasi) atau `admin` tambahan bila ada.
3. **Jika ingin gladi bersih alur voting sebelum 17 Desember**:
   - Karena sistem menegakkan jadwal di server, ubah sementara `PEMIRA_VOTING_START` dan `PEMIRA_VOTING_DEADLINE` di `.env` server ke jam gladi, lalu jalankan `php artisan config:cache`.
   - Buka organisasi di menu **Kontrol Pemilihan**, lakukan simulasi login + verifikasi KTM + kirim suara.
   - Setelah gladi selesai, reset organisasi uji, **kembalikan `PEMIRA_VOTING_START` dan `PEMIRA_VOTING_DEADLINE` ke jadwal resmi**, lalu jalankan lagi `php artisan config:cache`.

---

## 9. Aturan Operasional Hari-H & Backup

- **Buka / Tutup Sesi Pemilihan**: hanya bisa dilakukan oleh `admin` melalui panel Kontrol Pemilihan (atau dashboard organisasi). Panitia tidak dapat membuka/menutup pemilihan dan tidak bisa melihat hasil sementara selama pemilihan masih dibuka.
- **Koreksi Keabsahan Surat Suara Setelah Penutupan**: setelah pemilihan ditutup, review KTM tidak lagi mengubah status suara yang sudah tervalidasi di rekap. Jika ada koreksi setelah penutupan, admin harus melakukan **Reset Validasi Rekap** pada organisasi terkait.
- **Jadwal Backup Rutin (Simpan di Luar Server Lab)**:
  1. Sebelum bilik dibuka, setiap 1-2 jam saat pemilihan berlangsung, dan sesaat setelah penutupan: backup database dengan `mysqldump` dan arsipkan folder `storage/app/private/`.
  2. Simpan salinan `storage/logs/laravel.log` untuk jejak audit aksi panitia dan admin.
  3. Karena database masih menyimpan relasi surat suara sampai tahap validasi rekap selesai, batasi akses file backup hanya untuk penanggung jawab resmi.
