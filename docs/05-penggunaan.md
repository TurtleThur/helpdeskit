# Panduan Penggunaan

## 1. Login dan Pengelolaan Akun

1. Buka `http://127.0.0.1:8000`.
2. Masuk dengan akun yang sudah dibuatkan admin. Tidak tersedia registrasi publik.
3. Setelah login, sistem mengarahkan ke dashboard sesuai peran:
   - Admin ke `/admin/dashboard`
   - Teknisi ke `/teknisi/dashboard`
   - Pengguna ke `/pengguna/dashboard`

Akun nonaktif tidak dapat login. Hubungi admin bila akun dinonaktifkan atau belum memiliki akun.

Admin membuat dan mengelola akun lewat dua menu terpisah:

- **Pengguna** (`/admin/users`) untuk akun dengan peran Pengguna atau Admin.
- **Teknisi** (`/admin/technicians`) untuk akun Teknisi, sekaligus membuat profil teknisi, keahlian, dan jadwal awal.

Peran Teknisi tidak bisa dibuat dari menu Pengguna, dan sebaliknya. Hanya admin yang dapat mengakses kedua menu ini.

---

## 2. Peran Pengguna

### 2.1 Membuat Tiket

1. Menu **Buat Tiket**.
2. Isi judul spesifik, pilih kategori dan prioritas.
3. Jelaskan kronologi, pesan error, perangkat/lokasi, dan langkah yang sudah dicoba.
4. Lampirkan tangkapan layar/dokumen bila perlu (maks. 3 berkas, 5 MB/berkas).
5. Klik **Kirim Tiket**.

Sistem langsung mencari teknisi. Status awal:

- **Menunggu Konfirmasi Teknisi** bila ada kandidat.
- **Menunggu Penugasan** bila belum ada teknisi yang memenuhi syarat; admin dinotifikasi dan scheduler akan mencoba lagi.

### 2.2 Memantau Tiket

Menu **Tiket Saya** menampilkan seluruh tiket beserta status dan teknisi. Klik tiket untuk melihat:

- detail masalah dan lampiran;
- riwayat penugasan (termasuk alasan penolakan/realokasi);
- riwayat status;
- chat dengan teknisi/admin;
- tombol **Batalkan** (selama belum selesai) dan **Buka Ulang** (setelah selesai/ditutup).

### 2.3 Chat pada Tiket

- Tulis pesan atau unggah gambar/dokumen.
- Pesan baru muncul real-time; jika WebSocket tidak aktif, halaman memperbarui otomatis setiap beberapa detik.
- Status pesan: terkirim dan dibaca.
- Chat dinonaktifkan pada tiket `closed`/`cancelled`.

### 2.4 Memberi Rating

Setelah tiket **Selesai** atau **Ditutup**, buka tiket lalu isi rating 1–5 dan ulasan. Rating hanya dapat diberikan sekali.

### 2.5 Chatbot

1. Menu **Chatbot** → **Mulai Percakapan Baru**.
2. Tulis kendala, misalnya “tidak bisa login”, “printer tidak mencetak”, “WiFi terputus”.
3. Chatbot menjawab dari FAQ dan menampilkan sumber artikel.
4. Bila belum selesai:
   - klik **Masalah sudah selesai** untuk menutup sesi, atau
   - klik **Hubungi teknisi** lalu **Buat Tiket dari Percakapan**.
5. Ringkasan percakapan otomatis menjadi deskripsi tiket. Tinjau dan sunting sebelum mengirim.

> Chatbot tidak mengarang jawaban. Jika FAQ tidak memuat solusi, ia akan mengatakannya dan menawarkan tiket.

### 2.6 Profil

Menu **Profil Saya** untuk mengubah nama, email, telepon, dan password. Password baru minimal 8 karakter, mengandung huruf dan angka.

---

## 3. Peran Teknisi

### 3.1 Status Kehadiran

Di dashboard teknisi, atur status:

- **Ready** — siap menerima tiket dan masuk kandidat penugasan.
- **Busy** — sedang fokus; tidak dipilih otomatis.
- **Offline** — tidak tersedia.

Sistem mengirim heartbeat selama tab terbuka. Jika heartbeat berhenti melebihi `TICKET_ONLINE_WINDOW`, teknisi dianggap offline.

Saat teknisi login, status yang sebelumnya **Offline** otomatis dipulihkan menjadi **Ready** (dan kolom `availability` disinkronkan), sehingga teknisi langsung memenuhi syarat penugasan otomatis. Status **Busy** yang dipilih sengaja tidak diubah saat login. Logout mengubah status menjadi **Offline**.

### 3.2 Menerima atau Menolak Penugasan

Saat tiket ditugaskan:

1. Buka menu **Tiket Saya**; tiket berstatus **Menunggu Konfirmasi Teknisi**.
2. Baca detail dan sisa waktu konfirmasi.
3. Klik **Terima** untuk mulai menangani, atau **Tolak** dengan alasan.
4. Bila batas waktu habis (default 2 menit), tiket otomatis dialihkan ke kandidat berikutnya.

> **Siapa yang mengonfirmasi?** Konfirmasi penugasan dilakukan oleh **teknisi**, bukan pengguna. Pengguna tidak menyetujui/menolak pemilihan teknisi. Pengguna hanya menerima notifikasi bahwa teknisi telah ditugaskan (saat penugasan dibuat) dan bahwa teknisi telah menerima tiket (setelah konfirmasi). Admin dapat memantau dan menugaskan ulang secara manual, tetapi keputusan terima/tolak tetap milik teknisi.

### 3.3 Menangani Tiket

Setelah menerima, status tiket menjadi **Ditugaskan**. Gunakan aksi status:

- **Sedang Diproses** — mulai pengerjaan.
- **Menunggu Respons User** — butuh informasi tambahan.
- **Selesai** — tulis catatan penyelesaian.

Gunakan chat untuk meminta detail, mengirim tangkapan layar, atau menginformasikan tindakan.

### 3.4 Riwayat

Tab **Riwayat Tiket** menampilkan tiket selesai/ditutup yang pernah ditangani.

---

## 4. Peran Admin

### 4.1 Dashboard

Menampilkan total tiket, tiket aktif, antrean, tiket selesai, tren 14 hari, distribusi kategori, ketersediaan teknisi, kinerja teknisi, tiket terbaru, dan aktivitas sistem.

### 4.2 Manajemen Tiket

Menu **Semua Tiket**:

- filter status, prioritas, kategori, teknisi, dan tanggal;
- buka detail tiket;
- ubah status, batalkan, atau buka ulang;
- tugaskan/alihkan teknisi secara manual (opsi **paksa** hanya bila perlu).

Saat mengalihkan, penugasan lama dibatalkan dan tetap tersimpan di riwayat.

### 4.3 Pengguna

Menu **Pengguna**: tambah, edit, aktif/nonaktifkan, hapus. Akun nonaktif tidak bisa login dan tidak dihitung sebagai kandidat teknisi.

### 4.4 Teknisi dan Keahlian

Menu **Teknisi**: kelola profil teknisi, kode pegawai, kapasitas maksimum tiket, dan kategori keahlian. Keahlian menentukan tiket yang boleh ditugaskan otomatis.

### 4.5 Kategori

Menu **Kategori**: nama, deskripsi, ikon, warna, SLA, dan status aktif. Kategori yang sudah dipakai tiket/FAQ tidak dapat dihapus; nonaktifkan saja.

### 4.6 Jadwal Kerja

Menu **Jadwal Kerja**:

- atur shift mingguan per teknisi (jam mulai/selesai, istirahat);
- shift malam didukung (jam selesai lebih kecil dari jam mulai);
- tambahkan pengecualian: libur, cuti, sakit, atau istirahat tambahan.

Teknisi di luar jadwal, sedang istirahat, atau cuti tidak akan dipilih otomatis.

### 4.7 FAQ & Knowledge

Menu **FAQ & Knowledge**: CRUD artikel dengan judul, pertanyaan, jawaban, kata kunci, kategori, dan status aktif. Kata kunci sangat memengaruhi kualitas jawaban chatbot.

Tips menulis FAQ:

- gunakan kata kunci yang benar-benar dipakai pengguna (sinonim, singkatan);
- jawab dengan langkah bernomor;
- satu artikel untuk satu masalah;
- nonaktifkan artikel usang, jangan hapus bila masih dirujuk.

### 4.8 Laporan

Menu **Laporan**:

1. Pilih rentang tanggal, teknisi, dan/atau kategori.
2. Klik **Terapkan**.
3. Lihat metrik: total, selesai, dibatalkan, rata-rata respons/penyelesaian, transfer, rating.
4. Lihat tren harian, distribusi status, kategori, kinerja teknisi, dan daftar tiket.
5. Klik **PDF** atau **Excel** untuk mengunduh laporan sesuai filter.

### 4.9 Audit Log

Menu **Audit Log**: cari berdasarkan aksi/deskripsi/pengguna, filter tanggal, dan buka detail untuk melihat properti JSON, model terkait, IP, dan user agent.

### 4.10 Notifikasi

Ikon lonceng menampilkan notifikasi terbaru. Halaman **Notifikasi** menyediakan daftar lengkap, tombol buka, dan tandai dibaca/semua dibaca.

---

## 5. Alur Demo yang Disarankan

1. Login sebagai **Budi** → buat tiket kategori *Jaringan & Internet*.
2. Amati status berubah menjadi **Menunggu Konfirmasi Teknisi** dan teknisi yang dipilih (sesuai jam demo).
3. Login sebagai teknisi tersebut → **Terima** → ubah ke **Sedang Diproses** → kirim chat → **Selesai**.
4. Login kembali sebagai Budi → buka tiket → beri rating.
5. Login sebagai **Admin** → buka **Laporan**, terapkan filter hari ini, unduh PDF/Excel.
6. Coba chatbot sebagai Budi: tanyakan “tidak bisa login” → lihat jawaban FAQ → **Hubungi teknisi** → **Buat Tiket dari Percakapan**.
7. Sebagai admin, cek **Audit Log** untuk melihat jejak seluruh aksi di atas.
