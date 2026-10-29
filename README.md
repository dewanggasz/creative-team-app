# 🚀 CREW HQ - Core System
**Gamified Task Management Platform**

*"Ubah alur kerja yang membosankan menjadi petualangan epik dengan sistem Class, Misi, dan Reward!"*

---

## ✨ Fitur Unggulan

* **🎮 Gamified Mission Board:** Buat, ambil, dan kumpulkan tugas layaknya bermain *game* RPG. Kumpulkan koin dan jadilah *Top Earner* di Leaderboard!
* **🛡️ Keamanan Berjenjang (RBAC):** Otorisasi tangguh menggunakan sistem Class (Roles) & Hak Akses (Permissions). 
* **🤖 Telegram Command Center:** Bot interaktif dua arah. Ketik `/koin`, `/menu`, `/profil`, hingga `/dailyreport` langsung dari grup Telegram.
* **📁 Google Drive API Bypass:** File mentahan dan hasil karya terbang langsung ke Google Drive perusahaan tanpa membebani *storage server* lokal.
* **📊 PDF Analytics & Reporting:** *Generate* laporan kinerja kru (Harian, Bulanan, Tahunan) dalam bentuk PDF dengan grafik estetik.

---

## 🛠️ Tech Stack

* **Framework:** Laravel 11 (PHP 8.2+)
* **Frontend:** Tailwind CSS, Alpine.js, Livewire 3 (Volt)
* **Database:** MySQL / MariaDB
* **Integrations:** Google Drive API, Telegram Bot API
* **Reporting:** Chart.js, Barryvdh DOMPDF

---

## 📦 Panduan Instalasi (Local Deployment)

Ikuti instruksi terminal di bawah ini untuk menghidupkan sistem di mesin (laptop) barumu. Pastikan kamu sudah menginstal **PHP 8.2+**, **Composer**, **Node.js**, **Git**, dan **XAMPP/Herd/Laragon**.

### 1. Clone Repository
Buka terminal dan tarik data dari GitHub:
```bash
git clone https://github.com/USERNAME-KAMU/REPO-KAMU.git
cd REPO-KAMU
```

### 2. Install Dependencies
Instal seluruh paket pendukung PHP dan Node.js:
```bash
composer install
npm install
npm run build
```

### 3. Setup Environment Variables
Buat file konfigurasi `.env`:
```bash
cp .env.example .env
```
⚠️ **PENTING:** Buka file `.env` di *code editor*-mu, lalu atur koneksi `DB_DATABASE`, serta masukkan ulang kredensial **Telegram Bot Token** dan **Google Drive API** milikmu.

### 4. Generate Key & Database Migration
Jalankan perintah ini untuk merakit struktur database sekaligus membuat akun bawaan Super Admin:
```bash
php artisan key:generate
php artisan migrate --seed
```

### 5. Nyalakan Mesin Aplikasi!
Buka dua tab terminal yang berbeda untuk menjalankan sistem web dan mesin bot Telegram secara bersamaan:

**Terminal 1 (Web Server):**
```bash
php artisan serve
```

**Terminal 2 (Telegram Bot):**
```bash
php artisan telegram:listen
```

---
**[ CREW HQ - SYSTEM READY ]**
*Dibuat dengan ❤️ untuk merevolusi produktivitas Tim Kreatif.*