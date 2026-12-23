# Pengujian

## 1. Pengujian Otomatis

### 1.1 Cara Menjalankan

```bash
php artisan test
```

Konfigurasi `phpunit.xml` memakai:

- `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`
- `CACHE_STORE=array`
- `BROADCAST_CONNECTION=null`
- `SESSION_DRIVER=array`

Sehingga pengujian tidak menyentuh database MySQL demo dan tidak memerlukan Reverb.

Hasil terakhir:

```
Tests:    34 passed (86 assertions)
Duration: ~7–10 detik
```

### 1.2 Cakupan Berkas Uji

| Berkas | Fokus |
| --- | --- |
| `tests/Feature/TicketAssignmentTest.php` | Auto-assignment, filter kandidat, keadilan, antrean, terima/tolak/kedaluwarsa. |
| `tests/Feature/ChatbotTest.php` | Pencocokan FAQ, anti-halusinasi, eskalasi/resolve, pembuatan tiket, otorisasi sesi. |
| `tests/Feature/AccessControlTest.php` | Redirect guest, middleware peran, kepemilikan tiket, chat, sesi chatbot, audit admin. |
| `tests/Feature/ScheduleEligibilityTest.php` | Shift reguler, shift malam, istirahat, cuti, istirahat tambahan. |
| `tests/Feature/ExampleTest.php` | Halaman utama merespons. |
| `tests/Unit/ExampleTest.php` | Unit dasar. |

### 1.3 Daftar Kasus Uji Otomatis

#### Penugasan

1. Tiket otomatis ditugaskan ke teknisi yang memenuhi syarat; status `waiting_confirmation`; assignment `pending` dengan `active_ticket_id`.
2. Teknisi `offline`/tidak `ready` tidak dipilih → tiket `waiting_assignment`.
3. Teknisi di luar jam kerja tidak dipilih.
4. Keahlian kategori harus cocok.
5. Teknisi yang sudah mencapai `max_active_tickets` dilewati.
6. Tidak ada kandidat → tiket antre + notifikasi admin `ticket_waiting`.
7. Keadilan: teknisi dengan beban lebih rendah dipilih.
8. Tie-break: `last_assigned_at` paling lama dipilih.
9. Penolakan: assignment lama `rejected`, tiket dialihkan ke kandidat lain, riwayat tetap ada.
10. Kedaluwarsa: assignment menjadi `expired`, tiket dialihkan, dua baris riwayat tersimpan.
11. Penerimaan: status tiket `assigned`, `first_response_at` terisi, assignment `accepted`.

#### Chatbot

12. Pertanyaan cocok FAQ → `matched_article_id` benar, jawaban memuat judul dan solusi, `views` bertambah, kategori terdeteksi.
13. Pertanyaan tanpa FAQ → tidak ada artikel, jawaban menyatakan tidak mengarang dan menawarkan teknisi.
14. `__escalate__` → status sesi `escalated`.
15. `__resolve__` → status sesi `resolved` dan summary terisi.
16. Buat tiket dari sesi → `source=chatbot`, sesi terhubung, pesan konfirmasi berisi nomor tiket.
17. Endpoint pesan menolak sesi milik pengguna lain (403).
18. Endpoint pesan mengembalikan balasan bot dan `can_create_ticket=true`.

#### Kontrol Akses

19. Guest diarahkan ke login.
20. User/teknisi tidak dapat membuka dashboard peran lain (403).
21. Pengguna tidak dapat melihat, membaca pesan, atau mengirim pesan pada tiket orang lain.
22. Pemilik tiket dapat membuka tiket dan mengirim pesan setelah teknisi menerima.
23. Teknisi tidak dapat membuka tiket milik teknisi lain.
24. Pengguna tidak dapat membuka sesi chatbot pengguna lain.
25. Halaman audit hanya untuk admin.

#### Jadwal

26. Di dalam shift reguler → on duty.
27. Di luar shift → tidak on duty.
28. Shift malam 23:00–07:00 pada 02:00 → on duty.
29. Shift malam pada 15:00 → tidak on duty.
30. Istirahat 12:00–13:00 pada 12:30 → tidak on duty.
31. Cuti pada tanggal berjalan → tidak on duty.
32. Istirahat tambahan pada jam berjalan → tidak on duty.

---

## 2. Pengujian Manual (Smoke Test)

Jalankan server dan (opsional) Reverb + scheduler, lalu lakukan skenario berikut.

| No | Skenario | Langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| M-01 | Login per peran | Login admin, teknisi, pengguna | Diarahkan ke dashboard masing-masing; menu sidebar sesuai peran. |
| M-02 | Pembuatan akun | Admin membuat akun via menu Pengguna atau Teknisi; tamu mencoba `/register` | Akun dibuat sesuai peran; `/register` menghasilkan 404; tamu tidak bisa membuat akun. |
| M-03 | Buat tiket | Pengguna membuat tiket lengkap dengan lampiran | Tiket muncul di daftar; nomor `HD-...`; lampiran dapat diunduh. |
| M-04 | Auto-assign | Buat tiket saat teknisi relevan Ready & online | Status `waiting_confirmation`; teknisi terpilih; notifikasi muncul. |
| M-05 | Tanpa kandidat | Nonaktifkan semua teknisi / buat di luar jadwal | Status `waiting_assignment`; admin menerima notifikasi. |
| M-06 | Terima | Teknisi klik Terima | Status `assigned`; tombol status pengerjaan aktif. |
| M-07 | Tolak | Teknisi klik Tolak + alasan | Tiket dialihkan ke teknisi lain atau antre; alasan tampil di riwayat. |
| M-08 | Kedaluwarsa | Diamkan penugasan > 2 menit | Assignment `expired`, tiket dialihkan/antre otomatis. |
| M-09 | Chat | Kirim teks/gambar/dokumen dari pengguna dan teknisi | Pesan tersimpan, muncul di kedua sisi, status baca berubah. |
| M-10 | Fallback polling | Matikan Reverb, kirim pesan dari akun lain | Pesan tetap muncul dalam beberapa detik. |
| M-11 | Notifikasi | Lakukan aksi tiket | Badge bertambah; dropdown dan halaman notifikasi sinkron. |
| M-12 | Selesai & rating | Teknisi menyelesaikan; pengguna memberi rating | Status `resolved`; rating tersimpan; notifikasi terkirim. |
| M-13 | Rating ganda | Coba rating kedua | Ditolak dengan pesan “sudah memiliki rating”. |
| M-14 | Batal & buka ulang | Batalkan tiket aktif; buka ulang tiket selesai | Status `cancelled` dengan alasan; reopen menambah `reopened_count`. |
| M-15 | Chatbot FAQ | Tanya “tidak bisa login” | Jawaban dari FAQ + sumber artikel. |
| M-16 | Chatbot anti-halusinasi | Tanya hal di luar FAQ | Menyatakan tidak menemukan, menawarkan tiket. |
| M-17 | Tiket dari chatbot | Eskalasi lalu buat tiket | Deskripsi berisi ringkasan; `source=chatbot`; sesi terhubung. |
| M-18 | FAQ admin | Tambah/edit/nonaktifkan FAQ | Perubahan langsung memengaruhi jawaban chatbot. |
| M-19 | Jadwal | Ubah shift; tambah cuti | Teknisi tidak dipilih saat di luar jadwal/cuti. |
| M-20 | Presence | Set Offline / tutup tab lama | Teknisi hilang dari kandidat; badge status berubah. |
| M-21 | Laporan | Filter tanggal/kategori/teknisi | Angka berubah sesuai filter; tren dan tabel konsisten. |
| M-22 | Ekspor PDF | Klik PDF | Berkas PDF terunduh, berisi ringkasan, status, kinerja, daftar tiket. |
| M-23 | Ekspor Excel | Klik Excel | Berkas `.xlsx` terbuka dengan 5 sheet. |
| M-24 | Audit | Lakukan CRUD lalu buka audit | Aksi tercatat lengkap dengan pengguna, IP, dan properti. |
| M-25 | Otorisasi | Pengguna membuka `/admin/dashboard` dan tiket orang lain | 403 Forbidden. |
| M-26 | Validasi unggahan | Unggah `.exe` atau berkas > 5 MB | Ditolak dengan pesan validasi. |
| M-27 | CSRF | Kirim POST tanpa token | 419 Page Expired. |
| M-28 | Aset offline | Putus internet lalu muat ulang | CSS, ikon, grafik, dan JS tetap berfungsi (aset lokal). |

### 2.1 Perintah Pemeriksaan Cepat

```bash
php artisan route:list
php artisan view:cache
php artisan config:cache
php artisan test
```

Semua view Blade harus berhasil dikompilasi tanpa error.

---

## 3. Bukti Pengujian HTTP (Ringkas)

Saat pengembangan, halaman berikut diuji via HTTP dan mengembalikan **200**:

- Admin: dashboard, tiket, detail tiket, pengguna, teknisi, kategori, jadwal, artikel, laporan, audit, notifikasi, profil.
- Pengguna: dashboard, daftar tiket, buat tiket, detail tiket, chatbot (index, sesi, form tiket).
- Teknisi: dashboard, daftar tiket, riwayat, detail tiket, notifikasi, profil.
- Ekspor: PDF (≈880 KB) dan Excel (≈12 KB) berhasil diunduh.

Kontrol akses diuji: user/teknisi → admin = **403**, user → tiket pengguna lain = **403**.

---

## 4. Kriteria Kelulusan

Sistem dinyatakan lulus bila:

1. Seluruh pengujian otomatis hijau.
2. Tidak ada error 500 pada seluruh halaman utama per peran.
3. Setiap tiket baru memperoleh tepat satu penugasan aktif atau masuk antrean.
4. Penolakan/kedaluwarsa selalu menghasilkan realokasi atau antrean, tanpa penugasan ganda.
5. Chat tetap berfungsi tanpa Reverb.
6. Laporan PDF/Excel sesuai filter.
7. Tidak ada data pengguna lain yang dapat diakses lintas akun.
