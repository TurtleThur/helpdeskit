# Helpdesk IT — Sistem Layanan Tiket Terpadu

Aplikasi helpdesk berbasis Laravel untuk mengelola laporan gangguan IT dengan tiga peran (**Admin**, **Teknisi**, **Pengguna**), chatbot knowledge base, chat real-time per tiket, penugasan teknisi otomatis yang adil, notifikasi, serta laporan PDF/Excel.

![status](https://img.shields.io/badge/status-siap%20demo-4f46e5)
![php](https://img.shields.io/badge/PHP-8.3-777bb4)
![laravel](https://img.shields.io/badge/Laravel-13-ff2d20)
![mysql](https://img.shields.io/badge/MySQL-8.4-4479a1)

---

> **Revisi terbaru:** aturan baru dan cara memperbarui ada di [docs/08-revisi.md](docs/08-revisi.md) , [docs/10-revisi-lanjutan.md](docs/10-revisi-lanjutan.md), dan [docs/11-revisi-shift-kode.md](docs/11-revisi-shift-kode.md).

## Fitur Utama

| Modul | Ringkasan |
| --- | --- |
| Autentikasi & peran | Login manual dengan Bootstrap 5; pembuatan dan pengelolaan akun hanya oleh admin; middleware peran; akun aktif/nonaktif. |
| Tiket | Buat, lihat, batalkan, buka ulang, ubah status, riwayat status, lampiran, rating. |
| Penugasan otomatis | Akun aktif, dalam jam kerja, spesialisasi sesuai, maksimal 3 tiket aktif; antrean bila tidak ada kandidat. |
| Keadilan beban | Penugasan kumulatif paling sedikit; jika sama dipilih acak. |
| Status teknisi | Otomatis: Online / Busy / Offline. Tidak ada konfirmasi manual. |
| Chat tiket | Pesan teks/gambar/dokumen, status terkirim/dibaca, siaran Reverb + fallback polling. |
| Chatbot | Sapaan natural, panduan bertahap, quick replies, API opsional dengan fallback, eskalasi ke tiket. |
| Notifikasi | In-app + badge, dapat memakai WebSocket; polling tetap berjalan tanpa WebSocket. |
| Laporan | Filter tanggal/teknisi/kategori, metrik respons & penyelesaian, ekspor **PDF** dan **Excel**. |
| Audit | Mencatat aktivitas penting beserta pengguna, IP, user agent, dan properti tambahan. |
| Keamanan | CSRF, validasi unggahan, escaping Blade (XSS), query Eloquent (SQLi), policy kepemilikan tiket, security headers. |

## Tangkapan Layar Alur

```
Login → Dashboard peran → Buat tiket / Chatbot → Auto-assign
      → Chat & pengerjaan → Selesai → Rating → Laporan & audit
```

## Akun Demo

| Peran | Email | Password |
| --- | --- | --- |
| Admin | `admin@helpdesk.test` | `password123` |
| Teknisi pagi | `andi@helpdesk.test` | `password123` |
| Teknisi siang | `rina@helpdesk.test` | `password123` |
| Teknisi malam | `dedi@helpdesk.test` | `password123` |
| Pengguna | `budi@helpdesk.test` | `password123` |
| Pengguna | `siti@helpdesk.test` | `password123` |

> Seed membuat jadwal 24 jam (Andi 07–15, Rina 15–23, Dedi 23–07) sehingga demo penugasan dapat dilakukan kapan pun.

## Kebutuhan Sistem

- PHP **8.3+** dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`, `sockets`, `gd`/`imagick` (disarankan).
- Composer 2.
- MySQL **8.0+** (diuji pada MySQL 8.4).
- Node.js tidak wajib — seluruh aset Bootstrap, ikon, Chart.js, dan Laravel Echo sudah tersedia lokal di `public/vendor`.

## Instalasi Singkat

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Sesuaikan `.env`:

```env
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=helpdesk
DB_USERNAME=root
DB_PASSWORD=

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

Buat database lalu jalankan migrasi dan seed:

```bash
mysql -uroot -e "CREATE DATABASE IF NOT EXISTS helpdesk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate:fresh --seed
```

Jalankan aplikasi:

```bash
# terminal 1 — aplikasi
php artisan serve

# terminal 2 — WebSocket (opsional, chat tetap jalan lewat polling)
php artisan reverb:start

# terminal 3 — scheduler (kedaluwarsa penugasan & antrean)
php artisan schedule:work
```

Buka `http://127.0.0.1:8000`.

## Menjalankan Pengujian

```bash
php artisan test
```

Pengujian memakai SQLite in-memory (lihat `phpunit.xml`), sehingga tidak mengganggu data demo MySQL. Cakupan: penugasan otomatis & keadilan, penolakan/kedaluwarsa, antrean, chatbot, jadwal kerja (termasuk shift malam dan istirahat), serta kontrol akses lintas peran/pengguna.

## Struktur Penting

```
app/
  Http/Controllers/{Admin,Technician,User}  # kontroler per peran
  Services/TicketAssignmentService.php      # inti auto-assignment + row lock
  Services/TechnicianEligibilityService.php # jadwal, shift malam, istirahat, cuti
  Services/TicketService.php                # pembuatan tiket, status, notifikasi
  Services/ChatbotService.php               # FAQ scoring + opsional API AI
  Models/                                   # 18+ model Eloquent
resources/views/                            # Blade per peran + komponen chat
public/assets/                              # CSS & JS aplikasi
docs/                                       # analisis, diagram, ERD, panduan
```

## Dokumentasi

| Dokumen | Isi |
| --- | --- |
| [docs/01-analisis.md](docs/01-analisis.md) | Latar belakang, aktor, kebutuhan fungsional/non-fungsional, aturan bisnis. |
| [docs/02-diagram.md](docs/02-diagram.md) | Use case, activity diagram, dan ERD (Mermaid). |
| [docs/03-basis-data.md](docs/03-basis-data.md) | Penjelasan skema, relasi, dan alasan desain. |
| [docs/04-instalasi.md](docs/04-instalasi.md) | Instalasi rinci, konfigurasi Reverb/chatbot, troubleshooting. |
| [docs/05-penggunaan.md](docs/05-penggunaan.md) | Panduan penggunaan per peran. |
| [docs/06-pengujian.md](docs/06-pengujian.md) | Skenario uji manual dan otomatis. |
| [docs/07-batasan.md](docs/07-batasan.md) | Batasan lingkungan, asumsi, dan alternatif. |

## Lisensi

Dibuat untuk keperluan akademik/demo internal. Bebas dimodifikasi sesuai kebutuhan organisasi.
