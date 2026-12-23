# Analisis Sistem Helpdesk IT

## 1. Latar Belakang

Laporan gangguan IT di organisasi sering masuk melalui banyak kanal (chat pribadi, email, lisan) tanpa pencatatan terpusat. Akibatnya:

- tiket mudah terlewat atau dikerjakan ganda;
- beban teknisi tidak merata;
- tidak ada riwayat penanganan dan dasar evaluasi layanan;
- pengguna tidak tahu status laporannya;
- solusi berulang tidak terdokumentasi.

Sistem Helpdesk IT ini memusatkan pelaporan, penugasan otomatis, komunikasi, pengetahuan (FAQ), dan pelaporan dalam satu aplikasi berbasis web.

## 2. Tujuan

1. Menyediakan satu kanal pelaporan tiket dengan status yang jelas.
2. Membagikan tiket secara otomatis, adil, dan sesuai kompetensi/jadwal teknisi.
3. Memungkinkan komunikasi dua arah antara pengguna, teknisi, dan admin per tiket.
4. Mengurangi tiket berulang melalui chatbot berbasis knowledge base.
5. Menyediakan laporan kinerja yang dapat diekspor untuk evaluasi.
6. Menjaga jejak audit aktivitas penting.

## 3. Aktor dan Hak Akses

| Aktor | Kebutuhan utama | Hak akses |
| --- | --- | --- |
| **Pengguna** | Melapor, memantau, berkomunikasi, menilai | Membuat tiket, melihat tiket miliknya, chat pada tiketnya, membatalkan/membuka ulang, memberi rating, memakai chatbot. |
| **Teknisi** | Menangani tiket yang ditugaskan | Melihat tiket terkait dirinya, menerima/menolak penugasan, mengubah status pengerjaan, chat, mengatur status *Ready/Busy/Offline*. |
| **Admin** | Mengelola layanan & memantau kinerja | CRUD pengguna, teknisi, kategori, FAQ, jadwal; melihat semua tiket; menugaskan/mengalihkan; laporan; audit log. |
| **Chatbot** | Memberi solusi awal | Menjawab dari FAQ aktif; tidak mengarang; menawarkan eskalasi ke tiket. |
| **Scheduler** | Menjaga konsistensi | Menandai penugasan kedaluwarsa, mencoba ulang antrean, menyinkronkan presence. |

## 4. Kebutuhan Fungsional

### 4.1 Autentikasi dan Akun
- FR-01 Admin membuat dan mengelola akun (pengguna, teknisi, admin); login dengan email/password. Registrasi publik tidak tersedia.
- FR-02 Redirect dashboard sesuai peran.
- FR-03 Admin dapat mengaktifkan/menonaktifkan akun.
- FR-04 Pengguna dapat memperbarui profil dan password.

### 4.2 Tiket
- FR-05 Pengguna membuat tiket dengan kategori, prioritas, deskripsi, dan lampiran (maks. 3 berkas, 5 MB/berkas).
- FR-06 Sistem membuat nomor tiket unik `HD-YYYYMMDD-#####`.
- FR-07 Setiap perubahan status tercatat pada riwayat status.
- FR-08 Pengguna dapat membatalkan tiket yang belum selesai dan membuka ulang tiket selesai.
- FR-09 Pengguna dapat memberi rating 1–5 setelah tiket selesai.
- FR-10 Admin dapat mengubah status, membatalkan, membuka ulang, dan menugaskan teknisi.

### 4.3 Penugasan Otomatis
- FR-11 Kandidat wajib: akun aktif, keahlian kategori sesuai, presence `ready` + online dalam jendela waktu, sedang dalam jam kerja, tidak cuti/libur/sakit, tidak sedang istirahat, dan beban aktif < kapasitas.
- FR-12 Urutan keadilan: beban aktif terkecil → total bobot prioritas terkecil → jumlah penugasan hari ini terkecil → `last_assigned_at` paling lama.
- FR-13 Penugasan dilakukan dalam transaksi database dengan `SELECT ... FOR UPDATE`.
- FR-14 Satu tiket hanya boleh memiliki satu penugasan aktif (dijamin kolom unik `active_ticket_id`).
- FR-15 Teknisi harus menerima/menolak dalam batas waktu (default 120 detik).
- FR-16 Penolakan/kedaluwarsa mengalihkan tiket ke kandidat berikutnya; bila tidak ada, tiket masuk antrean dan admin dinotifikasi.
- FR-17 Scheduler mencoba menugaskan ulang tiket antrean secara berkala.

### 4.4 Chat dan Notifikasi
- FR-18 Chat per tiket menyimpan pesan, pengirim, waktu, dan status baca.
- FR-19 Pesan dapat berupa teks, gambar, atau dokumen.
- FR-20 Pesan dikirim real-time melalui Reverb; polling menjadi fallback.
- FR-21 Notifikasi in-app untuk pembuatan tiket, penugasan, penerimaan/penolakan, perubahan status, pesan baru, dan rating.
- FR-22 Teknisi mengirim heartbeat presence agar dianggap online.

### 4.5 Chatbot
- FR-23 Chatbot menyimpan sesi dan seluruh pesan.
- FR-24 Jawaban diambil dari FAQ aktif dengan skor kata kunci; bila tidak ada yang meyakinkan, chatbot menyatakan tidak menemukan dan menawarkan tiket.
- FR-25 Perintah `__escalate__` dan `__resolve__` menandai sesi.
- FR-26 Pengguna dapat membuat tiket langsung dari sesi chatbot; ringkasan percakapan menjadi deskripsi.
- FR-27 Admin dapat mengelola FAQ (CRUD, aktif/nonaktif).

### 4.6 Laporan dan Audit
- FR-28 Laporan dapat difilter tanggal, teknisi, dan kategori.
- FR-29 Metrik: total, selesai, dibatalkan, rata-rata respons, rata-rata penyelesaian, transfer, rating.
- FR-30 Rekap per status, kategori, teknisi, dan tren harian.
- FR-31 Ekspor PDF (DomPDF) dan Excel (PhpSpreadsheet).
- FR-32 Audit log mencatat aksi, deskripsi, pengguna, model terkait, IP, user agent, dan properti.

## 5. Kebutuhan Non-Fungsional

| Kode | Kebutuhan | Implementasi |
| --- | --- | --- |
| NFR-01 | Keamanan autentikasi | Session auth, password hash, CSRF token, middleware peran. |
| NFR-02 | Otorisasi data | `TicketPolicy` + scope `visibleTo`; pengguna hanya melihat tiketnya. |
| NFR-03 | Integritas penugasan | Transaksi + row lock + unique `active_ticket_id`. |
| NFR-04 | Ketersediaan chat | WebSocket Reverb dengan fallback polling. |
| NFR-05 | Validasi berkas | Whitelist ekstensi, batas ukuran, penyimpanan di disk `public`. |
| NFR-06 | Kinerja | Eager loading relasi, pagination, indeks pada kolom filter. |
| NFR-07 | Auditabilitas | Audit log terpusat dan riwayat status tiket. |
| NFR-08 | Portabilitas | Aset lokal tanpa CDN, konfigurasi melalui `.env`. |
| NFR-09 | Usabilitas | Bootstrap 5 responsif, sidebar per peran, badge status, toast. |
| NFR-10 | Kejujuran chatbot | Tidak memanggil AI di luar konteks FAQ; fallback eksplisit. |

## 6. Aturan Bisnis Utama

1. **Satu penugasan aktif per tiket.** Kolom `ticket_assignments.active_ticket_id` unik dan nullable; diisi hanya untuk status `pending`/`accepted`.
2. **Kapasitas dihitung dari tiket aktif** berstatus `waiting_confirmation`, `assigned`, `in_progress`, `waiting_user`.
3. **Keadilan** bukan hanya jumlah tiket, tetapi juga bobot prioritas (`low=1`, `medium=2`, `high=3`, `urgent=4`).
4. **Shift malam** yang melewati tengah malam dianggap milik hari sebelumnya (mis. 23:00–07:00).
5. **Cuti/libur/sakit** memblokir seluruh hari pada rentang tanggal, sedangkan **istirahat tambahan** memblokir pada rentang jam.
6. **Tiket selesai** membebaskan penugasan aktif dan menambah `total_completed` teknisi.
7. **Rating** hanya sekali dan hanya untuk tiket selesai/ditutup yang memiliki teknisi.

## 7. Status Tiket

```
waiting_assignment → waiting_confirmation → assigned → in_progress → waiting_user → resolved → closed
        │                    │                                                   
        └──── cancelled ─────┴──────────── cancelled ────────────────────────────
```

- `waiting_assignment`: belum ada teknisi / antrean.
- `waiting_confirmation`: menunggu respons teknisi (ada batas waktu).
- `assigned`: teknisi menerima.
- `in_progress`: sedang dikerjakan.
- `waiting_user`: menunggu informasi dari pengguna.
- `resolved`: selesai, dapat diberi rating.
- `closed`: ditutup permanen.
- `cancelled`: dibatalkan dengan alasan.

## 8. Alur Nilai (Value Flow)

1. Pengguna mencoba chatbot → solusi FAQ → bila gagal, buat tiket.
2. Tiket masuk → sistem memilih teknisi terbaik → notifikasi.
3. Teknisi menerima → chat → menyelesaikan → pengguna menilai.
4. Admin memantau beban, antrean, dan kinerja melalui laporan.
