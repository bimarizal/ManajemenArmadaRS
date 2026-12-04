# SIMARGA — Sistem Manajemen Armada Garasi

Aplikasi web manajemen armada kendaraan garasi rumah sakit. Mencatat pemakaian unit, konsumsi BBM, servis & perawatan, dokumen/kendaraan (pajak, STNK, KIR), serta laporan operasional dengan alur persetujuan berjenjang.

Dibangun dengan **Laravel 12**, **Livewire 3 + Volt**, **Tailwind CSS**, **Alpine.js**, dan **Chart.js**.

---

## Fitur Utama

| Modul | Ringkasan |
|-------|-----------|
| **Driver** | Login dengan **username atau email** + password, rate limit 5 percobaan, blokir akun nonaktif. |
| **Dashboard** | Tiga dashboard terpisah sesuai role (Kasubag, PJ Garasi, Driver). |
| **Master Data** | Kendaraan, driver, jenis kendaraan, jenis BBM, SPBU, bengkel, kategori masalah, jenis servis. |
| **BBM** | Form cepat ≤ 5 input (3 wajib), deteksi anomali (harga, konsumsi, odometer, duplikat), verifikasi PJ Garasi. |
| **Pemakaian Unit** | Mulai/selesai pemakaian dengan cek double-booking, status unit real-time. |
| **Laporan Masalah** | Bobot ringan/berat; kerusakan berat otomatis set unit **rusak** + notifikasi in-app & email ke PJ Garasi & Kasubag. |
| **Servis** | Pengajuan servis, alur approval Kasubag, jadwal berkala. |
| **Dokumen** | Pajak, STNK, KIR dengan pengingat H-60/30/14/7/0 & harian setelah jatuh tempo (tanpa duplikat). |
| **Laporan** | 8 laporan dengan export Excel & PDF (kop surat + tanda tangan). |
| **Riwayat Unit** | Satu halaman per kendaraan: linimasa + tab BBM, pemakaian, masalah, servis, dokumen. |
| **Kunci Rekap BBM** | Kasubag mengunci rekap bulanan; verifikasi & koreksi dinonaktifkan setelah terkunci. |
| **Pengguna & Setting** | CRUD user + role, pengaturan sistem, audit log. |

---

## Persyaratan Sistem

- **PHP** ≥ 8.3 dengan ekstensi: `pdo_mysql`, `gd`, `exif`, `intl`, `zip`, `mbstring`, `fileinfo`
- **Composer** 2.x
- **MySQL** 8.0+ / MariaDB 10.6+
- **Node.js** ≥ 18 + npm

---

## Instalasi

```bash
# 1. Clone / salin proyek lalu masuk ke direktorinya
cd simarga

# 2. Pasang dependensi PHP & JS
composer install
npm install

# 3. Salin file environment
cp .env.example .env        # Windows: copy .env.example .env

# 4. Buat application key
php artisan key:generate

# 5. Siapkan database MySQL
#    Buat dua database: simarga (aplikasi) dan simarga_test (pengujian)
mysql -u root -e "CREATE DATABASE simarga CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -e "CREATE DATABASE simarga_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### Konfigurasi `.env` (bagian penting)

```dotenv
APP_NAME=SIMARGA
APP_ENV=local
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=simarga
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
MAIL_MAILER=log
```

```bash
# 6. Migrasi + data awal (role, setting, referensi, 10 kendaraan, akun demo)
php artisan migrate --seed

# 7. Tautkan folder storage publik (untuk foto kendaraan)
php artisan storage:link

# 8. Build aset frontend
npm run build        # produksi
# atau: npm run dev  # pengembangan (hot reload)

# 9. Jalankan server
php artisan serve
```

Akses aplikasi di **http://localhost:8000**.

---

## Akun Demo

| Role | Username | Email | Password |
|------|----------|-------|----------|
| Kasubag Rumah Tangga | `kasubag` | kasubag@simarga.test | `password` |
| Penanggung Jawab Garasi | `pjgarasi` | pjgarasi@simarga.test | `password` |
| Driver | `driver` | driver@simarga.test | `password` |
| Driver (cadangan) | `driver2` | driver2@simarga.test | `password` |

> Login dapat memakai **username** maupun **email**.

---

## Queue & Scheduler

Aplikasi memakai **queue driver database** (notifikasi email, job pengingat) dan **Laravel Scheduler** (pengingat dokumen & servis).

### Menjalankan Queue Worker

```bash
php artisan queue:work --tries=3
```

Produksi (Supervisor) — contoh konfigurasi:

```ini
[program:simarga-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/simarga/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
numprocs=2
user=www-data
redirect_stderr=true
stdout_logfile=/path/to/simarga/storage/logs/worker.log
```

### Menjalankan Scheduler (cron)

Tambahkan satu baris cron berikut:

```cron
* * * * * cd /path/to/simarga && php artisan schedule:run >> /dev/null 2>&1
```

Windows (Task Scheduler) jalankan tiap menit:

```bat
php D:\path\to\simarga\artisan schedule:run
```

### Perintah Pengingat

Pengingat dijalankan otomatis tiap hari pukul **07:00 Asia/Jakarta**, tetapi bisa dipicu manual:

```bash
php artisan simarga:send-reminders
```

Aturan pengingat (idempoten — tidak pernah dobel):

| Objek | Titik pengingat |
|-------|-----------------|
| Dokumen (STNK/pajak/KIR/asuransi) | H-60, H-30, H-14, H-7, H-0, lalu **setiap hari** setelah jatuh tempo |
| Jadwal servis berikutnya | H-30, H-14, H-7, H-0, lalu **setiap hari** setelah jatuh tempo |

Setiap pengiriman dicatat di tabel `reminder_logs` dengan kunci unik
(`remindable_type`, `remindable_id`, `reminder_key`, `channel`, `reminder_date`, `user_id`)
sehingga menjalankan perintah berkali-kali pada hari yang sama tidak menghasilkan duplikat.

Penerima: seluruh **Kasubag** dan **PJ Garasi** yang aktif (kanal in-app + email).

---

## Laporan & Export

Halaman **Laporan** (`/laporan`) menyediakan 8 jenis laporan. Filter: rentang tanggal + unit.
Semua laporan dapat diekspor ke **Excel** dan **PDF** (kop surat + kolom tanda tangan).

| # | Laporan | Isi |
|---|---------|-----|
| 1 | Rekap BBM per Unit | Jumlah isi, total liter, biaya, jarak, km/L per unit |
| 2 | Detail Pengisian BBM | Setiap pengisian + status verifikasi & anomali |
| 3 | Pemakaian Kendaraan | Riwayat pemakaian: driver, tujuan, jarak, status |
| 4 | Laporan Masalah Kendaraan | Kerusakan: bobot, status, unit dikunci |
| 5 | Riwayat Servis | Servis actual: bengkel, uraian, biaya, invoice |
| 6 | Rekap Biaya Servis | Total & rata-rata biaya servis per unit |
| 7 | Status Dokumen Kendaraan | Jatuh tempo STNK/pajak/KIR + sisa hari |
| 8 | Status Armada | Kondisi terkini: status, odometer, pengguna |

Endpoint export:
```
GET /laporan/{type}/excel?start=…&end=…&vehicle_id=…
GET /laporan/{type}/pdf?start=…&end=…&vehicle_id=…
```
Izin: `reports.view` untuk melihat, `reports.export` untuk mengunduh
(Kasubag: semua; PJ Garasi: laporan operasional; Driver: tidak ada akses).

---

## Pengujian

```bash
php artisan test
```

- Kerangka uji: **Pest 3** (kompatibel PHPUnit 11).
- Database uji: `simarga_test` (diatur pada `phpunit.xml`, memakai `RefreshDatabase`).
- Jumlah: **136 tes / 470 assertion**, semuanya lulus.
- Cakupan:
  - Autentikasi: login username/email, rate limit, akun nonaktif.
  - Batas akses per role (Kasubag / PJ Garasi / Driver) di setiap modul — dibuktikan lewat `assertForbidden()`.
  - BBM: form cepat driver, anomali, verifikasi, jendela edit 24 jam, koreksi beralasan, kunci periode.
  - Pemakaian unit (anti double-booking), laporan masalah (notifikasi berat), servis (tanpa approval tidak boleh lanjut).
  - Dokumen & pengingat (idempoten, tanpa duplikat), riwayat unit terpadu.
  - Unduhan berkas dokumen privat (ber-otorisasi; driver & tamu ditolak).
  - Laporan: 8 jenis, export Excel & PDF, filter tanggal/unit.

---

## Riwayat Unit (Satu Halaman)

Setiap kendaraan memiliki **halaman riwayat terpadu** di `/kendaraan/{id}/riwayat`
(akses: Kasubag & PJ Garasi; Driver hanya untuk unit default-nya). Halaman ini
menggabungkan seluruh perjalanan hidup unit dalam **6 tab**:

| Tab | Isi |
|-----|-----|
| **Ringkasan** | Statistik cepat + **linimasa gabungan** (BBM, servis, masalah, pemakaian) |
| **BBM** | Riwayat pengisian: driver, liter, biaya, odometer, status verifikasi |
| **Pemakaian** | Siapa memakai, tujuan, durasi, jarak |
| **Masalah** | Laporan kerusakan + bobot & status |
| **Servis** | Riwayat servis + pengajuan servis beserta status approval |
| **Dokumen** | STNK/pajak/KIR + sisa hari menuju jatuh tempo |

Akses cepat: klik **kode unit** pada tabel kendaraan, atau tombol **Riwayat** pada kartu mobile.

---

## Kunci Rekap BBM Bulanan

Kasubag dapat **mengunci** rekap BBM per periode (`YYYY-MM`) dari halaman `/bbm`.
Selama terkunci:

- Verifikasi BBM **ditolak**.
- Koreksi BBM **ditolak**.
- Aksi kunci/buka kunci tercatat di **audit log**.

Penguncian **ditolak** bila masih ada laporan berstatus *menunggu verifikasi*
pada periode tersebut — memastikan angka rekap sudah final sebelum dikunci.

---

## Struktur Folder (ringkas)

```
app/
├── Enums/                 # VehicleStatus, ReportType
├── Exports/               # ReportExport (Excel)
├── Http/
│   ├── Controllers/       # ReportExportController
│   ├── Middleware/        # EnsureUserIsActive, SetLocale
│   └── Requests/          # VehicleRequest, DriverRequest, UserRequest, dll.
├── Livewire/
│   ├── Audit/             # AuditLogIndex
│   ├── Documents/         # DocumentIndex
│   ├── Drivers/           # DriverIndex (CRUD driver)
│   ├── Forms/             # LoginForm (username/email)
│   ├── Fuel/              # FuelQuickForm, FuelLogIndex, MyFuelLogs
│   ├── Problems/          # ProblemForm, ProblemIndex
│   ├── Reports/           # ReportIndex (8 laporan + export)
│   ├── Services/          # ServiceRequestIndex, ServiceRecordIndex
│   ├── Settings/          # SettingForm
│   ├── Usages/            # UsageControl
│   ├── Users/             # UserIndex (CRUD user + role)
│   └── Vehicles/          # VehicleIndex, VehicleHistory (riwayat terpadu)
├── Models/                # User, Vehicle, Driver, FuelLog, ServiceRequest,
│                          # VehicleDocument, FuelPeriodLock, Setting, referensi
├── Notifications/         # HeavyProblemReported, DocumentExpiring, ServiceDue
├── Policies/              # Vehicle, Driver, User, FuelLog, Usage, Problem,
│                          # ServiceRequest, ServiceRecord, VehicleDocument
├── Providers/             # AppServiceProvider (Gate & policy)
├── Services/              # ImageUpload, FuelAnomalyDetector, ProblemReportService,
│                          # ReminderService, ReportService
└── Support/               # FormatHelper (rupiah, tanggal)

database/
├── migrations/            # users, permissions, activity_log, referensi, vehicles,
│                          # drivers, settings, notifications, fuel_logs, usages,
│                          # problem_reports, service_*, documents, reminder_logs,
│                          # fuel_period_locks
├── factories/             # UserFactory
└── seeders/               # RolePermission, Setting, Reference, Vehicle, User, DemoData

resources/
├── css/app.css            # Tailwind + komponen (card, field, tabel, btn)
├── js/app.js              # Alpine + Chart.js
└── views/
    ├── components/        # badge, bottom-nav, navigation-menu, empty-state, dll.
    ├── layouts/           # app (sidebar/bottom-nav per role), guest
    ├── reports/           # pdf.blade.php (kop surat + tanda tangan)
    └── livewire/          # halaman per modul + dashboard per role

routes/
├── web.php                # Route per role + master data + laporan + sistem
├── console.php            # Artisan command + scheduler pengingat
└── auth.php               # Login, reset, verifikasi (registrasi dinonaktifkan)

public/
├── manifest.webmanifest   # PWA manifest
└── icons/                 # ikon PWA 192 & 512
```

---

## Hak Akses (Ringkas)

| Kemampuan | Kasubag | PJ Garasi | Driver |
|-----------|:-------:|:---------:|:------:|
| Lihat semua data | ✅ | ✅ | ❌ (hanya milik sendiri) |
| CRUD kendaraan & driver | ✅ | ✅ | ❌ |
| Kelola user & role | ✅ | ❌ | ❌ |
| Approve/tolak servis | ✅ | ❌ | ❌ |
| Ajukan servis & catat riwayat servis | ✅ | ✅ | ❌ |
| Kelola dokumen (STNK/pajak/KIR) | ✅ | ✅ | ❌ |
| Verifikasi BBM & laporan masalah | ✅ | ✅ | ❌ |
| Isi BBM / pakai unit / lapor masalah | ✅ | ✅ | ✅ |
| Export semua laporan | ✅ | ✅ (operasional) | ❌ |
| Audit log & pengaturan | ✅ | ❌ | ❌ |

> **Penting:** PJ Garasi **tidak** dapat menyetujui pengajuan servis dan **tidak** dapat mencatat servis untuk pengajuan yang belum disetujui Kasubag — servis tidak boleh berlanjut tanpa approval.

Hak akses ditegakkan berlapis: **middleware role** → **Policy** → **Gate/permission (spatie)** → query ter-scope per role. Setiap batas dibuktikan lewat feature test.

---

## Model Keamanan

| Aspek | Penerapan |
|-------|-----------|
| **CSRF** | Otomatis pada seluruh request non-GET (middleware bawaan Laravel). |
| **Rate limit login** | 5 percobaan / menit per kombinasi username+IP (`RateLimiter`), pesan Bahasa Indonesia. |
| **Password** | Hash bcrypt; minimal 8 karakter (`Password::defaults()`). |
| **Otorisasi berlapis** | Middleware role → Policy per model → Gate/permission → query scoped. |
| **Upload gambar** | Validasi mime (`jpg,jpeg,png,webp`) + maks 5 MB, nama file **acak**, kompresi server-side (lebar maks 1280px, JPEG/WebP). |
| **Berkas privat** | Dokumen STNK/pajak/KIR disimpan di disk **`local`** (di luar `public/`) dan hanya dapat diunduh lewat route ber-otorisasi `dokumen/{id}/unduh` (Policy `VehicleDocument`). Driver & tamu ditolak. |
| **Berkas publik** | Foto kendaraan/BBM/masalah disimpan di disk `public` (butuh `php artisan storage:link`). |
| **Query scoping** | Driver hanya melihat data miliknya (`forDriver`); daftar lain memakai paginasi + eager loading. |
| **Eager loading** | Seluruh halaman indeks memakai `with()` untuk mencegah N+1. |
| **Audit trail** | Verifikasi, koreksi BBM (dengan alasan wajib), kunci periode, dan perubahan pengaturan tercatat di `activity_log`. |

---

## Daftar Periksa Fitur

- [x] Login username **atau** email + rate limit + blokir akun nonaktif
- [x] 3 role (Kasubag, PJ Garasi, Driver) dengan batas akses teruji
- [x] Form BBM driver ≤ 5 input wajib (harga & odometer terisi otomatis)
- [x] Deteksi anomali BBM (harga, konsumsi, odometer, input ganda)
- [x] Jendela edit BBM 24 jam untuk driver
- [x] Verifikasi BBM + koreksi beralasan (Kasubag) + kunci rekap bulanan
- [x] Pemakaian unit anti double-booking, status real-time
- [x] Laporan masalah + notifikasi otomatis kerusakan berat
- [x] Pengajuan servis dengan approval Kasubag (tanpa approval tidak boleh lanjut)
- [x] Dokumen + pengingat idempoten (tanpa duplikat) via scheduler
- [x] Riwayat unit terpadu (6 tab + linimasa)
- [x] 8 laporan, export Excel & PDF
- [x] Pengaturan sistem & audit log (Kasubag)
- [x] Bahasa Indonesia, format `Rp 1.250.000`, tanggal `d/m/Y`, timezone Asia/Jakarta
- [x] PWA ringan (manifest + ikon), UI mobile-first, target sentuh ≥ 44px

---

## Catatan Pengembangan

- **Zona waktu** `Asia/Jakarta`, **locale** `id`, format uang `Rp 1.250.000`, tanggal `d/m/Y`.
- Foto disimpan di disk `public` dengan **kompresi server-side** (lebar maks 1280px, JPEG/WebP).
- Semua teks antarmuka berbahasa Indonesia; validasi memakai pesan Indonesia (`lang/id`).
- Halaman didesain mobile-first dengan target sentuh minimal 44px untuk kenyamanan driver.
