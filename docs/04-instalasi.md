# Instalasi dan Konfigurasi

## 1. Prasyarat

| Perangkat | Versi yang diuji | Catatan |
| --- | --- | --- |
| PHP | 8.3.26 | Ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `zip`, `sockets`, `gd`. |
| Composer | 2.x | |
| MySQL | 8.4.3 | MySQL 8.0+ juga kompatibel. |
| Web server | `php artisan serve` / Laragon Apache/Nginx | |
| Reverb | 1.x (paket Laravel) | Opsional untuk real-time; polling tetap berfungsi. |

> Jika memakai Laragon di Windows, aktifkan `zip` dan `sockets` pada `php.ini`, lalu restart Laragon.

## 2. Langkah Instalasi

### 2.1 Unduh dependensi

```bash
cd helpdesk
composer install
```

### 2.2 Siapkan environment

```bash
copy .env.example .env      # Windows
# cp .env.example .env      # Linux/macOS
php artisan key:generate
```

### 2.3 Konfigurasi database

Buat database:

```sql
CREATE DATABASE helpdesk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Sunting `.env`:

```env
APP_NAME="Helpdesk IT"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=helpdesk
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
FILESYSTEM_DISK=public
QUEUE_CONNECTION=database
```

### 2.4 Migrasi dan data demo

```bash
php artisan migrate:fresh --seed
```

Perintah ini membuat seluruh tabel dan mengisi:

- 1 admin, 3 teknisi (jadwal 24 jam), 2 pengguna;
- 5 kategori, keahlian teknisi, 8 FAQ;
- contoh tiket, penugasan, pesan, rating, notifikasi, audit.

### 2.5 Tautan penyimpanan lampiran

```bash
php artisan storage:link
```

Lampiran disimpan di `storage/app/public/uploads/tickets/{id}` dan diakses melalui `/storage/...`.

### 2.6 Aset frontend

Seluruh aset sudah tersedia lokal di `public/vendor` dan `public/assets`:

```
public/vendor/bootstrap.min.css
public/vendor/bootstrap.bundle.min.js
public/vendor/bootstrap-icons.css
public/vendor/fonts/...
public/vendor/chart.umd.min.js
public/vendor/pusher.min.js
public/vendor/laravel-echo.js
public/assets/app.css
public/assets/app.js
```

Tidak perlu `npm install` atau koneksi internet saat demo.

### 2.7 Jalankan aplikasi

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Buka `http://127.0.0.1:8000`.

### 2.8 WebSocket (opsional)

```bash
php artisan reverb:start
```

Konfigurasi `.env` yang sesuai:

```env
BROADCAST_CONNECTION=reverb

REVERB_APP_ID=helpdesk
REVERB_APP_KEY=helpdesk-key
REVERB_APP_SECRET=helpdesk-secret
REVERB_HOST=127.0.0.1
REVERB_PORT=8080
REVERB_SCHEME=http
REVERB_SERVER_HOST=127.0.0.1
REVERB_SERVER_PORT=8080
```

Jika Reverb tidak berjalan, aplikasi otomatis memakai polling setiap `TICKET_POLL_INTERVAL` detik (default 5). Tidak ada fitur yang mati total.

### 2.9 Scheduler

```bash
php artisan schedule:work
```

Atau tambahkan cron (Linux):

```
* * * * * cd /path/helpdesk && php artisan schedule:run >> /dev/null 2>&1
```

Scheduler menjalankan:

| Perintah | Fungsi |
| --- | --- |
| `tickets:expire-assignments` | Menandai penugasan `pending` yang melewati `expires_at`, lalu realokasi. |
| `tickets:retry-queued` | Mencoba menugaskan tiket `waiting_assignment`. |
| `tickets:sync-presence` | Menandai teknisi yang heartbeat-nya kedaluwarsa sebagai offline. |

> Endpoint notifikasi (`/notifications/feed`) juga memicu pemeriksaan kedaluwarsa dengan cache lock 20 detik, sehingga demo tetap berjalan meski scheduler belum dinyalakan.

## 3. Konfigurasi Chatbot

### Mode FAQ (default, tanpa API)

```env
CHATBOT_MODE=faq
```

Chatbot hanya menjawab dari `knowledge_articles` yang aktif. Bila tidak yakin, ia menyatakan tidak menemukan dan menawarkan tiket.

### Mode API (opsional)

```env
CHATBOT_MODE=api
CHATBOT_API_URL=https://api.openai.com/v1/chat/completions
CHATBOT_API_KEY=sk-...
CHATBOT_MODEL=gpt-4o-mini
```

API harus kompatibel dengan format OpenAI Chat Completions. Sistem memberi instruksi tegas agar model hanya menjawab dari knowledge base; bila API gagal/timeout, otomatis kembali ke mode FAQ.

Atur FAQ melalui menu **FAQ & Knowledge** sebagai admin.

## 4. Konfigurasi Penugasan

```env
TICKET_ASSIGNMENT_TIMEOUT=120   # detik batas konfirmasi teknisi
TICKET_ONLINE_WINDOW=120        # detik toleransi heartbeat presence
TICKET_POLL_INTERVAL=5          # detik interval polling
```

Nilai lain ada di `config/helpdesk.php` (bobot prioritas, batas lampiran).

## 5. Akun Demo

| Peran | Email | Password |
| --- | --- | --- |
| Admin | `admin@helpdesk.test` | `password123` |
| Teknisi | `andi@helpdesk.test` | `password123` |
| Teknisi | `rina@helpdesk.test` | `password123` |
| Teknisi | `dedi@helpdesk.test` | `password123` |
| Pengguna | `budi@helpdesk.test` | `password123` |
| Pengguna | `siti@helpdesk.test` | `password123` |

## 6. Perintah Pemeliharaan

```bash
php artisan optimize:clear     # bersihkan cache/config/view
php artisan view:cache         # kompilasi Blade
php artisan route:list         # daftar rute
php artisan migrate:fresh --seed
php artisan test               # jalankan pengujian
```

## 7. Troubleshooting

| Gejala | Penyebab umum | Solusi |
| --- | --- | --- |
| `View [admin.reports.index] not found` | Cache view lama / berkas belum ada | `php artisan view:clear` lalu pastikan berkas ada. |
| `419 Page Expired` | CSRF token kedaluwarsa / sesi hilang | Muat ulang halaman; pastikan `SESSION_DRIVER` konsisten. |
| Halaman tanpa CSS | `APP_URL` salah atau aset belum ada | Cek `public/vendor` dan `public/assets`; sesuaikan `APP_URL`. |
| Chat tidak update real-time | Reverb mati | Jalankan `php artisan reverb:start`; polling tetap bekerja. |
| Teknisi tidak pernah dipilih | Presence offline / di luar jadwal / tidak ada keahlian | Cek menu teknisi, jadwal, dan heartbeat; login teknisi memperbarui presence. |
| Lampiran 404 | Belum `storage:link` | Jalankan `php artisan storage:link`. |
| PDF/Excel gagal | Ekstensi `zip`/`gd`/`xml` mati | Aktifkan di `php.ini`, restart PHP. |
| `SQLSTATE[HY000] [1049] Unknown database` | Database belum dibuat | Jalankan `CREATE DATABASE helpdesk ...`. |
| Login demo gagal | Seeder belum jalan | `php artisan migrate:fresh --seed`. |

## 8. Catatan Deployment Produksi

- Set `APP_ENV=production`, `APP_DEBUG=false`.
- Gunakan user database dengan hak terbatas (bukan `root`).
- Set `SESSION_SECURE_COOKIE=true` bila memakai HTTPS.
- Jalankan `php artisan optimize` dan `php artisan storage:link`.
- Gunakan Supervisor/systemd untuk `queue:work`, `reverb:start`, dan scheduler.
- Batasi akses `public/storage` sesuai kebijakan keamanan berkas.
