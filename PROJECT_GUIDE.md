# Panduan Developer Creativly

Dokumen ini menjelaskan implementasi proyek saat ini agar developer baru dapat memahami domain, data, alur kerja, antarmuka, integrasi, dan titik masuk kode tanpa harus menelusuri seluruh repository terlebih dahulu.

> **Catatan sumber kebenaran:** Versi framework dan PHP di README diselaraskan dengan dependency manifest. Panduan ini mengikuti kode, migrasi, dan konfigurasi aktual; periksa implementasi terbaru sebelum mengandalkan catatan ini.

## 1. Gambaran produk

Creativly (disebut juga Crew HQ di beberapa bagian) adalah ruang kerja untuk tim kreatif. Pekerjaan konten dikelola sebagai **misi**: admin membuat misi beserta platform, tenggat, reward, dan bahan; anggota mengambil misi, mengunggah hasil, lalu reviewer menyetujui atau meminta revisi. Penyelesaian misi terkait dengan saldo koin, analitik, kalender, dan pemberitahuan Telegram.

## 2. Teknologi dan arsitektur

- **Backend:** Laravel 13, PHP 8.3+, Eloquent, Blade.
- **Interaktivitas:** Livewire 3 dan Volt; kebanyakan halaman aplikasi merupakan komponen Livewire.
- **UI:** Tailwind CSS, Alpine.js, CSS khusus di `resources/css/app.css`; JavaScript proyek di `resources/js/app.js`.
- **Role dan permission:** Spatie Laravel Permission.
- **Penyimpanan file:** Google Drive melalui adapter Flysystem khusus yang didaftarkan di `AppServiceProvider`; disk `local` tetap menjadi default pada contoh environment.
- **Notifikasi dan bot:** Telegram Bot API, termasuk polling long-running dan laporan terjadwal.
- **Laporan:** Barryvdh DOMPDF untuk PDF; Chart.js dan FullCalendar dimuat dari CDN pada halaman terkait.
- **Analisis berbantuan AI:** Google Gemini API untuk menghasilkan insight analitik.
- **Database:** SQLite sebagai default; konfigurasi juga menyediakan koneksi MySQL/MariaDB.

Alur request web umumnya adalah **route → komponen Livewire → Eloquent/model → view Blade**. Route web didaftarkan di `routes/web.php`; route login/verifikasi ada di `routes/auth.php`; perintah dan jadwal ada di `routes/console.php`.

## 3. Struktur kode yang sering dicari

| Lokasi | Tanggung jawab |
|---|---|
| `app/Models/` | Model Eloquent dan relasi utama: `User`, `Task`, `CoinLog`, `ReportInsight`, `SocialMediaStat`. |
| `app/Livewire/` | Logika halaman Dashboard, Mission Board, detail misi, Analitik, Kalender, dan Crew. |
| `resources/views/livewire/` | Template UI untuk komponen Livewire. |
| `resources/views/layouts/admin.blade.php` | Layout aplikasi yang dipakai halaman kerja yang telah login: header, wallet, navigasi dock, dan slot konten. |
| `resources/views/pdf/analytics-report.blade.php` | Template laporan PDF analitik. |
| `database/migrations/` | Evolusi skema database; gunakan migrasi untuk perubahan skema baru. |
| `database/seeders/RoleAndAdminSeeder.php` | Role, permission, dan akun Super Admin bawaan untuk seed. |
| `app/Console/Commands/` | Listener Telegram, laporan Telegram harian, dan reset koin bulanan. |
| `app/Support/MissionStatus.php` | Pemetaan label dan key status untuk tampilan. |
| `config/services.php`, `config/filesystems.php` | Konfigurasi integrasi pihak ketiga dan disk storage. |

## 4. Domain dan relasi database

```text
users 1 ───── * tasks (assignee_id)
users 1 ───── * tasks (creator_id)
users 1 ───── * coin_logs

users * ───── * roles        (Spatie: model_has_roles)
roles * ───── * permissions  (Spatie: role_has_permissions)
users * ───── * permissions  (Spatie: model_has_permissions, permission langsung)

report_insights     snapshot insight untuk rentang tanggal
social_media_stats  catatan follower/engagement harian
```

`assignee_id` dan `creator_id` pada misi nullable dan menggunakan `nullOnDelete`, sehingga penghapusan permanen user tidak menghapus misi. Relasi `Task::assignee()` dan `Task::creator()` memakai `withTrashed()` agar identitas user yang sudah soft-delete masih dapat ditampilkan. User memakai soft delete; model `Task` tidak memakai soft delete. `coin_logs.user_id` memiliki foreign key cascade saat user benar-benar dihapus.

### Tabel inti

| Tabel | Data penting | Keterangan |
|---|---|---|
| `users` | Nama, email, password, `telegram_username`, `coins`, `milestone_claims`, `last_daily_claim`, `deleted_at` | Akun, saldo saat ini, serta penanda klaim gamifikasi. Password di-cast sebagai hash. |
| `tasks` | Judul, deskripsi/caption/hashtags, platform, status, tenggat, reward, assignee/creator, file, catatan submission/revisi, metrik, folder Drive | `platform`, `platform_metrics`, `file_path`, dan `submission_file_path` diperlakukan sebagai array/JSON oleh model. |
| `coin_logs` | `user_id`, `amount`, `balance_after`, `source_type`, `description` | Riwayat mutasi koin yang ditulis oleh sebagian alur, bukan seluruh alur reward. |
| `report_insights` | `start_date`, `end_date`, `issue`, `solution` | Snapshot insight; pasangan tanggal unik. |
| `social_media_stats` | Tanggal, follower Instagram/TikTok, engagement rate | Tabel/model tersedia, tetapi halaman Analitik saat ini membaca metrik dari task dan `platform_metrics`, bukan tabel ini. |
| Tabel permission Spatie | Roles, permissions, pivot polymorphic | Role dan permission aplikasi menggunakan guard `web`; fitur teams Spatie nonaktif. |

### Data misi dan status

Nilai status yang dipakai alur aplikasi:

1. `Available` — misi menunggu diambil.
2. `In Progress` — misi sedang dikerjakan.
3. `Submitted` — hasil dikirim dan menunggu review.
4. `Completed` — hasil disetujui.

Transisi utama:

```text
Available → In Progress → Submitted → Completed
                              │
                              └── permintaan revisi → In Progress
```

Misi baru yang dibuat melalui Mission Board dimulai dengan `Available`. Migrasi awal kolom `status` memiliki default `Draft`, tetapi nilai itu bukan bagian dari alur kerja halaman saat ini. Pertahankan perbedaan ini ketika mengubah default atau membuat fixture/test.

## 5. Fitur dan alur pengguna

### Mission Board dan detail misi

- Admin membuat misi dengan judul, satu atau beberapa platform, tanggal tenggat, jumlah reward, dan file bahan.
- Platform yang diterima meliputi Instagram, TikTok, YouTube, Facebook, X/Twitter, LinkedIn, Website, Email, Internal Design, dan Print Out.
- File bahan dan hasil diunggah langsung ke Google Drive, bila integrasi siap. Struktur folder disusun menurut tahun, bulan, kategori, lalu folder misi dengan subfolder `Bahan Mentahan` dan `Hasil Karya`.
- Anggota mengambil misi yang tersedia, menambahkan catatan dan minimal satu file hasil, lalu mengirimnya untuk review.
- Reviewer dapat meminta revisi dengan catatan; misi kembali ke `In Progress`. Setelah dikirim ulang, misi kembali ke `Submitted`.
- Persetujuan mengubah status ke `Completed` dan menambahkan reward ke saldo anggota.
- Detail misi menjadi ruang kerja untuk melihat bahan dan mengisi brief, caption, serta hashtag. Akses edit detail diberikan kepada assignee, creator, Super Admin, atau pemegang permission `Edit Semua Misi`.
- Mission Board mendukung filter status, urut tenggat, tampilan list/card, pagination, dan aksi berdasarkan status/peran.

### Dashboard dan gamifikasi

- Dashboard menampilkan hingga lima misi terbaru milik anggota, saldo koin, progress milestone, dan klaim harian.
- Klaim harian memberi **20 koin** sekali per tanggal.
- Setiap **10 misi Completed** membuka klaim milestone **100 koin**; progress menghitung total misi selesai, bukan hanya misi minggu berjalan.
- Event Livewire `koin-nambah` memperbarui wallet di layout tanpa reload penuh.

### Crew management

Halaman Crew menyediakan pencarian anggota di browser, pembuatan akun, pengaturan saldo koin, riwayat mutasi, permission langsung per user, reset password, dan penghapusan/soft-delete user. Pembuatan user baru mencatat log perekrutan bernilai nol. Saldo manual bertambah/berkurang ditulis ke `coin_logs`.

### Analitik dan PDF

- Filter periode minggu ini, bulan ini, rentang khusus, atau sepanjang waktu.
- Statistik distribusi pekerjaan menurut kategori digital, email, dan internal; metrik hasil sosial (views, likes, comments), email terkirim, leaderboard dan riwayat koin.
- Metrik platform diedit pada task yang selesai dan disimpan dalam JSON `platform_metrics`.
- Insight masalah/solusi dapat dibuat dari Gemini dan disimpan sebagai snapshot pada `report_insights`.
- Laporan dapat diekspor sebagai PDF dari halaman Analitik; bot juga dapat mengirim laporan harian, bulanan, dan tahunan.

### Kalender konten

Kalender memakai FullCalendar. Event dibuat dari misi yang memiliki `due_date` dan platform sosial/email yang didukung kalender. Klik event membuka detail misi. Tampilan UI menyediakan mode bulan dan daftar serta warna status misi.

### UI dan pola visual

Halaman setelah login memakai `layouts/admin.blade.php`: latar kerja bernuansa navy, header dengan wallet dan menu akun, konten responsif, serta dock navigasi bawah yang menampilkan menu sesuai role/permission. Kartu misi, token koin, pill status, modal, dan warna status menggunakan kelas desain bersama dari `resources/css/app.css`. Alpine.js menangani interaksi ringan seperti menu, modal, dan efek hover kartu; efek tilt kartu dihentikan ketika pengguna memilih reduced motion. Landing page berada di `resources/views/welcome.blade.php`, sedangkan halaman autentikasi menggunakan Volt.

### Telegram Command Center

`telegram:listen` menjalankan long polling untuk perintah `/menu`, `/help`, `/koin`, `/profil`, `/top`, `/dailyreport`, `/monthlyreport`, `/yearlyreport`, `/reportharian`, dan `/reportbulanan`. Perintah laporan PDF memerlukan user dengan `telegram_username` yang cocok, serta role Super Admin atau permission `Lihat Analytics`. Akun yang ingin memakai perintah berbasis identitas harus mengisi username Telegram pada profilnya.

## 6. Akses dan otorisasi

`RoleAndAdminSeeder` membuat role: Super Admin, Manager, HR, GA, Supervisor, Trainer, Finance, IT, Content Creator, Video Editor, Graphic Designer, Copywriter, dan Social Media Specialist. Permission yang disediakan: `Buat Misi`, `Ambil Misi`, `Minta Revisi`, `Approve Misi`, `Lihat Analytics`, `Kelola Crew`, dan `Edit Semua Misi`.

Beberapa batas penting yang tampak pada implementasi:

- Halaman utama, misi, detail, analitik, crew, dan kalender dipasang di balik middleware `auth` dan `verified`; profil hanya memakai `auth`.
- Dashboard navigasi menampilkan Analitik untuk Super Admin atau pemegang `Lihat Analytics`, dan Crew untuk Super Admin atau pemegang `Kelola Crew`.
- Komponen Crew sendiri membatasi `mount()` hanya kepada Super Admin. Jadi permission `Kelola Crew` saja belum cukup untuk membuka halaman Crew pada implementasi sekarang.
- Aksi pada Mission Board memeriksa permission tertentu. Beberapa role eksekutif juga tidak boleh mengambil misi kecuali memiliki `Ambil Misi`.
- Seeder membuat daftar role dan permission, tetapi tidak memasangkan permission tersebut ke role selain mekanisme khusus Super Admin di beberapa aksi. Periksa pemetaan permission langsung user/role sebelum mengasumsikan sebuah role dapat melakukan aksi.
- Registrasi Volt pada `routes/auth.php` saat ini dikomentari; seeder adalah jalur pembuatan akun awal yang jelas pada proyek.

## 7. Integrasi dan konfigurasi environment

Tambahkan konfigurasi berikut ke `.env` lokal bila fitur terkait digunakan. Jangan commit nilai rahasia.

| Variable | Digunakan untuk |
|---|---|
| `TELEGRAM_BOT_TOKEN` | Bot listener, notifikasi, dan pengiriman laporan. |
| `TELEGRAM_CHAT_ID` | Chat/grup tujuan notifikasi dan laporan. |
| `GOOGLE_DRIVE_CLIENT_ID` | OAuth Google Drive. |
| `GOOGLE_DRIVE_CLIENT_SECRET` | OAuth Google Drive. |
| `GOOGLE_DRIVE_REFRESH_TOKEN` | Memperoleh access token Drive saat aplikasi berjalan. |
| `GOOGLE_DRIVE_FOLDER_ID` | Folder root Drive untuk bahan dan hasil misi. |
| `GEMINI_API_KEY` | Pembuatan insight AI pada halaman Analitik. |
| `DB_CONNECTION`, `DB_DATABASE` | Database; default aplikasi adalah SQLite pada `database/database.sqlite`. Koneksi MySQL/MariaDB juga tersedia di konfigurasi. |
| `APP_URL` | URL aplikasi yang digunakan pada tautan dari Telegram. |

Nama variabel integrasi pihak ketiga tersebut digunakan oleh konfigurasi PHP, tetapi belum seluruhnya dicantumkan pada `.env.example`. Pastikan `.env` developer/deployment dilengkapi secara eksplisit.

## 8. Menjalankan proyek secara lokal

Prasyarat: PHP 8.3+, Composer, Node.js dan npm. Dari root repository:

```powershell
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
```

Perintah `migrate --seed` membuat tabel dan memanggil `RoleAndAdminSeeder`. Jika belum ada, akun awal yang dibuat adalah `admin@creative.test` dengan password `password123`; gunakan hanya untuk pengembangan lokal dan segera ganti setelah login pertama. Seeder tidak menimpa password akun yang sudah ada.

Untuk development, jalankan Vite dan Laravel di terminal terpisah:

```powershell
npm run dev
php artisan serve
```

Jika menguji fitur Telegram polling, jalankan juga:

```powershell
php artisan telegram:listen
```

Listener tersebut adalah proses yang berjalan terus-menerus; hentikan dengan Ctrl+C. Untuk memicu perintah terjadwal saat development, jalankan `php artisan schedule:work` di terminal lain.

## 9. Scheduler, perintah, dan pengujian

Jadwal didefinisikan di `routes/console.php`:

| Jadwal | Perintah | Efek |
|---|---|---|
| Setiap tanggal 3 pukul 00:00 | `coins:reset-monthly` | Mengosongkan saldo user dan mencatat perubahan saldo non-zero sebagai log reset. |
| Setiap hari pukul 17:00 | `telegram:daily-report` | Mengirim rekap misi yang dibuat dan diselesaikan hari itu. |

Scheduler harus dijalankan oleh `php artisan schedule:work` saat lokal atau scheduler/cron pada server; mendefinisikan jadwal saja tidak menjalankannya. Periksa timezone aplikasi/server agar waktu eksekusi sesuai kebutuhan.

Perintah proyek lain:

```powershell
php artisan route:list
php artisan migrate:status
php artisan test
```

Suite pengujian PHPUnit ada di `tests/Feature` dan `tests/Unit`; test database dikonfigurasi memakai SQLite in-memory di `phpunit.xml`.

## 10. Catatan pemeliharaan

- Reward approval, klaim harian, dan klaim milestone mengubah `users.coins` langsung; alur tersebut belum menulis setiap mutasi ke `coin_logs`. Riwayat di Crew/Analitik karenanya tidak merepresentasikan seluruh sumber perubahan saldo.
- Laporan periode misi banyak menggunakan `created_at` atau `updated_at` task. Approval memperbarui `updated_at`; angka laporan dapat mengikuti waktu perubahan status, bukan tanggal tayang konten.
- Tabel `social_media_stats` sudah ada tetapi belum menjadi sumber data halaman Analitik saat ini.
- Notifikasi Telegram dan transfer file Drive dilakukan dari alur aplikasi; kegagalan integrasi dapat terjadi terpisah dari penyimpanan task dan perlu diperiksa di `storage/logs/laravel.log`.
- Cocokkan klaim fitur README dengan komponen dan konfigurasi aktif sebelum menggunakannya sebagai spesifikasi; dokumentasi dapat tertinggal dari implementasi.

## 11. Titik awal untuk perubahan umum

- Mengubah alur/status misi: `app/Livewire/MissionBoard.php`, `app/Support/MissionStatus.php`, dan view Mission Board/detail.
- Menambah atau mengubah field/relasi: model terkait serta migrasi baru di `database/migrations/`.
- Mengubah navigation atau design system: `resources/views/layouts/admin.blade.php` dan `resources/css/app.css`.
- Mengubah permission/role awal: `database/seeders/RoleAndAdminSeeder.php`; setelah itu tinjau guard dan pemeriksaan akses komponen.
- Mengubah bot dan laporan berkala: `app/Console/Commands/` dan definisi jadwal `routes/console.php`.
- Mengubah PDF: `app/Livewire/AnalyticsBoard.php`, `app/Console/Commands/TelegramListen.php`, dan `resources/views/pdf/analytics-report.blade.php`.
