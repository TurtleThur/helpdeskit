# Revisi Desember 2026

Dokumen ini menggantikan bagian dokumen lama (01–07) yang masih menyebut konfirmasi teknisi,
status Ready manual, atau heartbeat.

## Aturan baru
- **Status teknisi otomatis**: Online = akun aktif dan dalam jam kerja; Busy = 3 tiket aktif;
  Offline = di luar shift, istirahat, cuti, atau dinonaktifkan. Teknisi tidak perlu login untuk berstatus Online.
- **Penugasan**: langsung berstatus Ditugaskan, tanpa Terima/Tolak. Syarat: spesialisasi sesuai, Online,
  kapasitas < 3. Dipilih penugasan kumulatif paling sedikit; jika sama, acak. Tanpa kandidat → antrean.
- **Tiket aktif** termasuk yang menunggu konfirmasi pengguna.
- Teknisi dapat membatalkan tiket (dengan alasan); pengguna dapat mengirim ulang tiket yang sama.
- Spesialisasi teknisi memakai **Kategori** (boleh lebih dari satu). Kategori baru ditambah di menu Kategori.
- Admin hanya membaca chat. Penugasan manual admin tetap ada; "paksa" hanya melewati jadwal.
- Lampiran disimpan di `storage/app/private/uploads/tickets/{id}` dan hanya dibuka oleh yang berhak.

## Memperbarui instalasi lama (Laragon)
1. **Backup** database, `public/uploads`, `storage/app`, dan `.env`.
2. Salin kode baru ke folder **kosong**, lalu salin `.env` lama (jangan menimpa folder lama, agar berkas yang sudah dihapus tidak tertinggal).
3. Jalankan:
   ```
   composer install
   php artisan migrate
   php artisan optimize:clear
   ```
4. Jalankan `php artisan serve` dan, di terminal kedua, `php artisan schedule:work`.
5. (Opsional, real-time) `php artisan reverb:start`. Tanpa Reverb, halaman diperbarui lewat polling.
6. Tekan Ctrl+F5 di browser.

Instalasi baru: `composer install`, `copy .env.example .env`, `php artisan key:generate`,
buat database `helpdesk`, `php artisan migrate --seed`.

## Chatbot API (`.env`)
```
CHATBOT_MODE=api
CHATBOT_API_URL=https://api.openai.com/v1/chat/completions
CHATBOT_API_KEY=isi-kunci-anda
CHATBOT_MODEL=gpt-4o-mini
CHATBOT_TIMEOUT=20
```
Lalu `php artisan config:clear`. Jika API gagal atau mode `faq`, chatbot memakai panduan bertahap dari
knowledge base. Dalam mode `api`, hingga 12 pesan terakhir percakapan dikirim ke penyedia API.

## Migration baru
- `2026_12_22_000001_revise_assignment_and_chat`: soft delete pesan, posisi panduan chatbot, kapasitas maksimal 3,
  penugasan lama yang menunggu konfirmasi dianggap diterima.
- `2026_12_22_000002_move_attachments_to_private_disk`: memindahkan lampiran lama ke disk privat.
  Rollback tidak mengembalikan berkas ke folder publik (tetap bisa dibuka lewat aplikasi).
