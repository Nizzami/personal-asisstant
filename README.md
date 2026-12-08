# My Command Center — Personal AI Schedule Reminder

Aplikasi web pengingat jadwal dan manajemen prioritas berbasis **Laravel** dengan antarmuka **My Command Center**. Pengguna dapat mencatat jadwal lewat *chat* bahasa Indonesia alami, melampirkan surat undangan atau foto/dokumen pendukung, menyusun prioritas jadwal otomatis, serta mengedit, menandai selesai, atau menghapus jadwal.

## Fitur Utama

* **Chat Intake Jadwal Bahasa Indonesia:** Parsing pesan teks seperti tanggal spesifik + bulan, nama hari (`senin`–`minggu`), relatif waktu (`hari ini`, `besok`, `lusa`), serta format jam (`pagi`, `siang`, `sore`, `malam`, `HH:MM`).
* **Lampiran Surat Undangan & Dokumen:** Unggah file `PDF`, `DOC`, `DOCX`, `TXT`, `MD`, `JPG`, `JPEG`, `PNG`, atau `WEBP` melalui *chat* untuk disimpan ke penyimpanan publik dan dikaitkan ke jadwal maupun riwayat pesan (termasuk ekstraksi teks dasar pada file teks/PDF berbasis teks).
* **Penghitungan Prioritas Otomatis:** Menghitung skor prioritas (`0–100`) dan level (`high`, `medium`, `low`) berdasarkan kedekatan waktu mulai, urgensi, dan tingkat kepentingan jadwal.
* **Pengingat 24 Jam Ke Depan:** Menampilkan daftar jadwal yang akan dimulai dalam 24 jam ke depan beserta waktu pengingat (`remind_at`).
* **Manajemen Jadwal Langsung:** Menandai jadwal selesai, mengedit tanggal/jam mulai serta level prioritas secara *inline*, dan menghapus jadwal beserta file lampirannya.

## Arsitektur & Stack Teknologi

* **Backend:** PHP, Laravel, Eloquent ORM, MySQL
* **Frontend:** Blade, Tailwind CSS, Vite
* **Lapisan Service & Controller:**
  * `App\Services\ScheduleParserService` — mengekstrak tanggal, jam, judul, serta metadata jadwal dari teks chat dan lampiran.
  * `App\Services\PriorityCalculatorService` — menghitung skor dan level prioritas jadwal.
  * `App\Http\Controllers\CommandCenterController` — menangani tampilan *command center*, proses *chat* + *upload* file, pembaruan jadwal, penyelesaian, dan penghapusan.

## Struktur Tabel Utama

* `schedules` — menyimpan data jadwal (`title`, `notes`, `starts_at`, `ends_at`, `remind_at`, `location`, `attachment_path`, `attachment_name`, `attachment_mime`, `urgency`, `importance`, `priority_score`, `priority_level`, `status`, `reminded_at`).
* `schedule_messages` — menyimpan riwayat percakapan pengguna dan balasan asisten beserta lampiran dan hasil *parsing*.
* `schedule_actions` — skema pendukung aksi terkait jadwal.

## Instalasi & Menjalankan di Lokal

1. **Install dependensi & aset frontend:**
   ```bash
   composer install
   npm install
   Salin konfigurasi environment & generate key:

2. **Salin konfigurasi environment & generate key:**
    ```bash
    copy .env.example .env
    php artisan key:generate

3. **Atur koneksi database di .env (misalnya DB_DATABASE=assistant), lalu jalankan migrasi dan storage link:**
    ```Bash
    php artisan migrate
    php artisan storage:link

4. **Build aset & jalankan server pengembangan:**
    ```Bash
    npm run build
    php artisan serve
    
Akses aplikasi: Buka /command-center setelah login.
