# PEMIRA FASILKOM UPN "Veteran" Jawa Timur

Aplikasi e-voting PEMIRA Fakultas Ilmu Komputer berbasis **Laravel 11**, **Inertia.js**, **Vue 3**, **TypeScript**, dan **Tailwind CSS**.

## Kebutuhan Sistem
- PHP 8.2 - 8.4 dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `xml`, `ctype`, `json`
- Composer
- Node.js >= 18 & npm
- MySQL atau MariaDB

*(Jika di laptop lokal memakai PHP 8.5+, jalankan `composer install --ignore-platform-req=php`.)*

## Setup Lokal (Laptop Developer)
1. Clone repository dan masuk ke folder project:
   ```bash
   git clone https://github.com/ferditri/pemira-2027.git
   cd pemira-2027
   ```
2. Install dependency backend dan frontend:
   ```bash
   composer install
   npm install
   ```
3. Salin `.env.example` menjadi `.env` lalu buat kunci aplikasi:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *(Di PowerShell Windows gunakan `Copy-Item .env.example .env`.)*
4. Buat database MySQL kosong (misal `pemira`), lalu sesuaikan `.env`:
   - Koneksi DB (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`)
   - Google OAuth (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/auth/callback`)
   - Super Admin (`PEMIRA_ADMIN_EMAILS="email1@student.upnjatim.ac.id"`)
   - Jadwal voting untuk uji lokal: server menolak suara di luar `PEMIRA_VOTING_START` s.d. `PEMIRA_VOTING_DEADLINE`. Jika sedang menguji voting sebelum tanggal resmi, mundurkan `PEMIRA_VOTING_START` sementara di `.env` lokal saja.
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

## Deploy & Update di Server Lab
Panduan lengkap langkah demi langkah (setup server baru, `.env` production, Google OAuth, migrasi wajib, update kode via `git pull`, gladi bersih, dan checklist hari-H) ada di [`HOSTING_CHECKLIST.md`](./HOSTING_CHECKLIST.md).

Ringkasan perintah setiap kali update kode dari GitHub (`main`) di server:
```bash
git pull origin main
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
```

## Pengujian Otomatis
Jalankan seluruh automated test keamanan, otorisasi, jadwal, dan alur voting:
```bash
php artisan test
```
