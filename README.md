# Creativly — Crew HQ

Platform manajemen tugas untuk tim kreatif. Pekerjaan dikelola sebagai misi: anggota mengambil misi, mengirim hasil, menerima revisi atau persetujuan, lalu memperoleh reward koin.

## Fitur

- **Mission Board:** pembuatan misi, pengambilan tugas, pengiriman hasil, review, revisi, dan reward.
- **Role & permission:** akses berdasarkan role dan permission menggunakan Spatie Laravel Permission.
- **Dashboard gamifikasi:** wallet, leaderboard, bonus absen harian, dan milestone.
- **Crew Management:** akun anggota, role, permission, transaksi koin, dan riwayat.
- **Kalender konten dan analitik:** jadwal misi, metrik platform, insight Gemini, serta ekspor PDF.
- **Integrasi Google Drive dan Telegram:** penyimpanan file misi, notifikasi, bot command, dan laporan.

## Tech stack

- Laravel 13, PHP 8.3+
- Livewire 3, Volt, Blade, Tailwind CSS, Alpine.js
- SQLite (default) atau MySQL/MariaDB
- Google Drive API, Telegram Bot API, Google Gemini API
- Barryvdh DOMPDF, Chart.js, FullCalendar

## Persyaratan

- PHP 8.3+ beserta ekstensi Laravel yang dibutuhkan (`curl`, `dom`, `mbstring`, `openssl`, `pdo`, `tokenizer`, `xml`, `ctype`, `fileinfo`, dan `zip`). Untuk MySQL gunakan `pdo_mysql`; untuk SQLite gunakan `pdo_sqlite`.
- Composer 2
- Node.js dan npm
- Untuk deployment: Linux server, Nginx (atau web server lain), PHP-FPM, domain dan HTTPS

## Instalasi lokal

Contoh berikut memakai PowerShell pada Windows. Sesuaikan perintah salin file bila memakai macOS/Linux.

```powershell
git clone https://github.com/USERNAME-KAMU/REPO-KAMU.git
Set-Location REPO-KAMU
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`. Untuk pengembangan frontend dengan hot reload, jalankan `npm run dev` di terminal terpisah dari `php artisan serve`.

Seeder membuat role, permission, dan akun awal `admin@creative.test` dengan password `password123` jika akun tersebut belum ada. Kredensial ini **hanya untuk pengembangan lokal**. Ganti sebelum sistem dapat diakses dari internet; jangan memakai password bawaan di server.

## Deploy ke server Ubuntu dengan Nginx

Langkah di bawah adalah salah satu cara deployment produksi. Sesuaikan nama domain, versi paket, path PHP-FPM, dan kredensial database dengan server Anda. Contoh direktori aplikasi: `/var/www/creativly`; document root wajib menunjuk ke direktori `public`, bukan root repository.

### 1. Siapkan server

Pasang Nginx, PHP 8.3+ beserta PHP-FPM/ekstensi, Composer, Git, dan Node.js LTS/npm. Nama paket PHP dapat berbeda menurut versi Ubuntu/repository yang digunakan.

```bash
sudo apt update
sudo apt install -y nginx git unzip \
  php-fpm php-cli php-mbstring php-xml php-curl php-zip php-bcmath \
  php-mysql php-sqlite3
```

Pasang Composer dan Node.js dari sumber instalasi resmi yang Anda percayai bila belum tersedia, kemudian verifikasi:

```bash
php -v
composer --version
node --version
npm --version
```

Pastikan versi PHP CLI dan PHP-FPM sesuai serta ekstensi database yang dipilih aktif.

### 2. Ambil kode dan pasang dependency

```bash
sudo mkdir -p /var/www/creativly
sudo chown "$USER":www-data /var/www/creativly
git clone https://github.com/USERNAME-KAMU/REPO-KAMU.git /var/www/creativly
cd /var/www/creativly

composer install --no-dev --optimize-autoloader --no-interaction
npm install
npm run build
```

Untuk deployment berulang, gunakan branch/tag rilis yang sudah ditinjau, bukan branch pengembangan yang berubah-ubah.

### 3. Siapkan database dan environment

**Disarankan untuk produksi:** MySQL/MariaDB. Buat database dan user khusus aplikasi di server database, lalu berikan hak akses hanya pada database aplikasi. Contoh SQL (ganti nama/user/password):

```sql
CREATE DATABASE creativly CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'creativly_app'@'localhost' IDENTIFIED BY 'GANTI_DENGAN_PASSWORD_KUAT';
GRANT ALL PRIVILEGES ON creativly.* TO 'creativly_app'@'localhost';
FLUSH PRIVILEGES;
```

Buat `.env` produksi dan isi nilai sebenarnya secara aman:

```bash
cp .env.example .env
nano .env
```

Minimal atur:

```dotenv
APP_NAME=Creativly
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.example

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=creativly
DB_USERNAME=creativly_app
DB_PASSWORD=password-kuat-database

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

Jangan commit `.env` atau membagikan token/password. Isi integrasi hanya jika digunakan:

```dotenv
TELEGRAM_BOT_TOKEN=
TELEGRAM_CHAT_ID=
GOOGLE_DRIVE_CLIENT_ID=
GOOGLE_DRIVE_CLIENT_SECRET=
GOOGLE_DRIVE_REFRESH_TOKEN=
GOOGLE_DRIVE_FOLDER_ID=
GEMINI_API_KEY=
```

Pastikan bot sudah ditambahkan ke chat/grup Telegram yang dituju dan `TELEGRAM_CHAT_ID` benar. Akun yang memakai perintah Telegram berbasis profil perlu mengisi `telegram_username` di profil web.

### 4. Inisialisasi aplikasi dan permission file

Batasi akses file environment; proses PHP-FPM dan service Telegram (keduanya berjalan sebagai `www-data` pada contoh ini) tetap bisa membacanya melalui group:

```bash
sudo chown "$USER":www-data .env
sudo chmod 640 .env
```

Jalankan langkah ini dari direktori aplikasi:

```bash
php artisan key:generate
php artisan migrate --seed --force
```

`--seed` memanggil seeder yang membuat akun `admin@creative.test` dengan password bawaan `password123`. **Sebelum server dibuka ke publik, ubah kredensial bawaan di `database/seeders/RoleAndAdminSeeder.php`, deploy perubahannya, lalu jalankan seed di lingkungan aman; atau gunakan mekanisme provisioning akun admin yang aman.** Jangan membiarkan akun dengan password bawaan dapat diakses dari internet.

Atur kepemilikan dan izin agar Nginx/PHP-FPM dapat menulis hanya ke direktori runtime Laravel:

```bash
sudo chown -R "$USER":www-data /var/www/creativly
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

Jika shell Anda bukan berada di root proyek, berikan path penuh untuk dua perintah `chown` dan `chmod` terakhir. Hindari `chmod -R 777`.

### 5. Konfigurasikan Nginx

Cari nama socket PHP-FPM yang benar pada server (misalnya `/run/php/php8.3-fpm.sock`), lalu buat konfigurasi virtual host, misalnya `/etc/nginx/sites-available/creativly`:

```nginx
server {
    listen 80;
    server_name domain-anda.example www.domain-anda.example;
    root /var/www/creativly/public;
    index index.php;

    add_header X-Content-Type-Options nosniff;
    add_header X-Frame-Options SAMEORIGIN;
    add_header Referrer-Policy strict-origin-when-cross-origin;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Aktifkan dan validasi konfigurasi:

```bash
sudo ln -s /etc/nginx/sites-available/creativly /etc/nginx/sites-enabled/creativly
sudo nginx -t
sudo systemctl reload nginx
```

Atur DNS domain ke alamat IP server. Setelah DNS siap, aktifkan HTTPS dengan sertifikat TLS (misalnya Certbot/Let's Encrypt) dan pastikan `APP_URL` menggunakan `https://`.

### 6. Cache konfigurasi dan cek aplikasi

```bash
cd /var/www/creativly
php artisan optimize
php artisan about
php artisan route:list
```

Buka domain melalui HTTPS dan uji login, pembuatan/pengambilan misi, upload Drive (jika aktif), notifikasi Telegram, dan akses sesuai role. Pantau `storage/logs/laravel.log` dan log Nginx/PHP-FPM bila ada masalah.

### 7. Jalankan scheduler Laravel

Scheduler dibutuhkan untuk reset koin tanggal 3 pukul 00:00 dan laporan Telegram harian pukul 17:00. Pasang satu cron entry untuk user yang menjalankan aplikasi:

```cron
* * * * * cd /var/www/creativly && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

Edit dengan `crontab -e`. Pastikan timezone server/aplikasi sesuai jadwal yang diinginkan. Cron scheduler **berbeda** dari proses `telegram:listen` di bawah.

## Menjaga `telegram:listen` tetap berjalan di server

`php artisan telegram:listen` adalah long-polling process yang berjalan tanpa henti. Jangan jalankan hanya di SSH interaktif atau memakai `&`: proses akan berhenti ketika sesi shell/server terputus. Gunakan process manager seperti **systemd** agar proses otomatis hidup kembali setelah gagal/reboot.

### 1. Buat unit systemd

Buat `/etc/systemd/system/creativly-telegram.service`:

```ini
[Unit]
Description=Creativly Telegram Bot Listener
After=network-online.target
Wants=network-online.target

[Service]
Type=simple
User=www-data
Group=www-data
WorkingDirectory=/var/www/creativly
ExecStart=/usr/bin/php artisan telegram:listen
Restart=always
RestartSec=5
TimeoutStopSec=30
KillSignal=SIGTERM

[Install]
WantedBy=multi-user.target
```

Jika PHP berada di lokasi berbeda, temukan dengan `command -v php` dan ganti `ExecStart`. Listener perlu membaca `.env` dan menulis log Laravel; pastikan izin file/folder sesuai.

### 2. Aktifkan dan verifikasi

```bash
sudo systemctl daemon-reload
sudo systemctl enable --now creativly-telegram
sudo systemctl status creativly-telegram
```

Lihat output/log:

```bash
sudo journalctl -u creativly-telegram -f
```

Jika token belum diatur, perintah keluar dengan error. Perbarui `.env` lalu mulai ulang service:

```bash
sudo systemctl restart creativly-telegram
```

Saat merilis versi baru:

```bash
cd /var/www/creativly
sudo systemctl stop creativly-telegram
# Ambil kode rilis baru dan pasang dependency/build/migrasi yang diperlukan
sudo systemctl start creativly-telegram
```

Pastikan hanya **satu** instance `telegram:listen` memakai token bot yang sama, agar polling update tidak saling berebut. Bot harus menggunakan long polling; jika token sebelumnya dipakai dengan webhook, hapus/ubah konfigurasi webhook sebelum menjalankan listener. Status proses listener tidak menggantikan konfigurasi cron scheduler.

## Deployment update

Untuk setiap rilis: backup database dan file penting, ambil versi kode yang telah ditinjau, pasang dependency Composer produksi, build asset frontend, jalankan migrasi, bersihkan/perbarui cache, kemudian restart worker/listener yang relevan.

```bash
cd /var/www/creativly
sudo systemctl stop creativly-telegram
git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
npm install
npm run build
php artisan migrate --force
php artisan optimize
sudo systemctl restart php8.3-fpm
sudo systemctl start creativly-telegram
```

Sesuaikan nama service PHP-FPM. Bila aplikasi menggunakan queued jobs, jalankan juga queue worker yang dikelola process manager; konfigurasi default queue adalah `database`, tetapi fitur tertentu harus benar-benar mengirim job ke queue agar worker diperlukan.

## Pengujian

```bash
php artisan test
```

Untuk struktur aplikasi, relasi database, fitur, dan catatan pemeliharaan yang lebih lengkap, lihat [PROJECT_GUIDE.md](PROJECT_GUIDE.md).
