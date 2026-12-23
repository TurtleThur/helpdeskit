# Batasan, Asumsi, dan Alternatif

Dokumen ini menjelaskan batasan implementasi secara jujur, termasuk hal yang **belum** ditangani, agar ekspektasi penguji/pengguna sesuai.

## 1. Lingkungan Pengembangan yang Digunakan

| Komponen | Versi |
| --- | --- |
| OS | Windows (Laragon) |
| PHP | 8.3.26 |
| Laravel | 13.42.0 |
| MySQL | 8.4.3 |
| Reverb | 1.x |
| DomPDF | 3.x |
| PhpSpreadsheet | via `maatwebsite/excel` 4.x |
| Bootstrap | 5.x (aset lokal) |

Aplikasi belum diuji pada:
- PHP 8.4/8.5,
- MySQL 5.7 atau MariaDB,
- server produksi dengan HTTPS/NGINX,
- browser sangat lama (IE/Edge Legacy).

## 2. Batasan Fungsional

### 2.1 Chatbot

1. **Pencocokan berbasis kata kunci**, bukan embedding/semantic search. Jika pengguna memakai sinonim yang tidak tercantum di `keywords`, FAQ bisa tidak cocok.
2. **Belum ada stemming/lemmatisasi Bahasa Indonesia.** Kata berimbuhan (“mencetak”, “pencetakan”) diperlakukan berbeda.
3. **Mode API bergantung pada pihak ketiga.** Bila API lambat/kuota habis, sistem jatuh ke FAQ. Kualitas jawaban AI tetap dibatasi knowledge base, tetapi tidak dapat dijamin 100% bebas halusinasi—instruksi sistem hanya mengurangi risikonya.
4. **Belum ada umpan balik otomatis** (“jawaban ini membantu?”) untuk memperbaiki FAQ.
5. Percakapan chatbot tidak bisa dilanjutkan oleh admin/teknisi; eskalasi dilakukan dengan membuat tiket.

### 2.2 Real-time

1. Reverb harus dijalankan sebagai proses terpisah. Tanpa Reverb, chat memakai **polling 5 detik**, sehingga ada jeda dan beban request lebih tinggi.
2. Presence berbasis heartbeat browser. Menutup browser tidak langsung menandai offline; status berubah setelah `TICKET_ONLINE_WINDOW` (default 120 detik) atau saat scheduler sinkronisasi berjalan.
3. Belum ada indikator “sedang mengetik” yang tersinkron lintas pengguna (indikator hanya lokal).

### 2.3 Penugasan

1. Algoritma mengandalkan data yang diisi admin: keahlian, jadwal, kapasitas, dan presence. Data yang salah menghasilkan penugasan yang salah.
2. **Belum ada estimasi durasi penyelesaian** atau prediksi beban ke depan; hanya beban saat ini dan jumlah penugasan hari ini.
3. Bila semua kandidat sudah dicoba, tiket tetap antre sampai ada perubahan (teknisi Ready/online atau jadwal baru) dan scheduler berjalan.
4. `lockForUpdate` hanya efektif pada database yang mendukung row lock (MySQL/PostgreSQL). Pada SQLite (pengujian) lock diabaikan; pengaman utama tetap unique index.
5. Belum ada aturan *skill level* (junior/senior) atau pembatasan kategori berdasarkan level.

### 2.4 Lampiran dan Berkas

1. Berkas disimpan di **disk `public`** agar mudah didemokan. Pada produksi, sebaiknya gunakan disk privat + signed URL.
2. **Belum ada pemindaian antivirus**, normalisasi gambar, atau penghapusan metadata.
3. Batas 3 berkas dan 5 MB per berkas; belum ada kuota total per tiket.
4. Lampiran tiket yang dihapus belum otomatis dibersihkan dari storage (tersedia `cleanupAttachments` tetapi belum dipanggil pada semua jalur).

### 2.5 Notifikasi

1. Hanya **in-app** (database + broadcast). Belum ada email, SMS, WhatsApp, atau push notification browser.
2. Preferensi notifikasi per pengguna belum tersedia.
3. Notifikasi lama tidak diarsipkan/dipangkas otomatis.

### 2.6 Laporan

1. Laporan menghitung berdasarkan `created_at` tiket dalam rentang tanggal; tiket yang dibuat di luar rentang tidak dihitung meskipun diselesaikan di dalam rentang.
2. PDF memakai DomPDF dengan font DejaVu Sans; tata letak sangat panjang dapat terpotong atau memakan memori.
3. Ekspor Excel memuat **seluruh** tiket pada filter (bisa besar). Halaman web membatasi tampilan 200 baris pertama.
4. Belum ada laporan SLA pelanggaran, tren rating per kategori, atau ekspor CSV terjadwal.

### 2.7 Keamanan

1. Sudah ada CSRF, escaping Blade, query parameter binding, validasi peran, policy kepemilikan, dan security headers dasar.
2. **Belum ada rate limit login** khusus (hanya throttle umum Laravel), 2FA, atau kebijakan password history.
3. **Belum ada enkripsi at-rest** untuk kolom sensitif.
4. Audit log menyimpan user agent dan IP; belum ada retensi/rotasi.
5. Registrasi publik sudah dinonaktifkan. Pembuatan dan pengelolaan akun hanya dapat dilakukan admin; akun baru diberikan password oleh admin.
6. Belum ada Content Security Policy ketat (hanya header dasar).

### 2.8 Operasional

1. Scheduler harus dijalankan (`schedule:work`/cron). Tanpa itu, realokasi kedaluwarsa bergantung pada fallback polling notifikasi.
2. Queue driver `database`, tetapi event broadcast memakai `ShouldBroadcastNow` sehingga tidak wajib worker. Pekerjaan berat di masa depan perlu `queue:work`.
3. Belum ada backup/restore otomatis, monitoring, health check produksi, atau logging terpusat.
4. Belum ada multi-tenant, multi-cabang, SSO/LDAP, atau integrasi tiket eksternal (Jira, Freshdesk).

### 2.9 Pengujian

1. Pengujian otomatis memakai SQLite in-memory; perilaku row lock MySQL tidak diuji secara nyata.
2. Belum ada **browser E2E** (Laravel Dusk/Playwright). Verifikasi UI dilakukan melalui HTTP smoke test dan inspeksi manual.
3. Belum ada pengujian beban (concurrency) untuk membuktikan unique constraint di bawah ratusan request simultan.
4. Belum ada pengujian aksesibilitas (WCAG) formal.

## 3. Asumsi

1. Zona waktu tunggal: **Asia/Jakarta**.
2. Satu organisasi, satu bahasa utama: **Indonesia**.
3. Teknisi memiliki satu akun dan satu profil teknisi.
4. Kategori tiket bersifat datar (tanpa sub-kategori).
5. Satu tiket hanya untuk satu pelapor dan satu teknisi aktif pada satu waktu.
6. Pengguna memiliki akses ke browser modern dengan JavaScript aktif.
7. Admin bertanggung jawab menjaga data keahlian, jadwal, dan FAQ.
8. Demo menggunakan akun dan password default; **wajib diganti** sebelum produksi.

## 4. Alternatif yang Disarankan untuk Pengembangan Lanjutan

| Area | Alternatif | Manfaat |
| --- | --- | --- |
| Pencarian FAQ | Embedding + vector database (pgvector, Qdrant) | Pencocokan semantik, lebih toleran sinonim. |
| Chatbot | RAG dengan sitasi wajib + evaluasi otomatis | Mengurangi halusinasi dan memudahkan audit jawaban. |
| Real-time | Reverb + Redis + Horizon | Skalabilitas broadcast dan worker. |
| Berkas | S3/MinIO privat + signed URL + antivirus | Keamanan dan skalabilitas penyimpanan. |
| Notifikasi | Email (Mailgun/SES), WhatsApp Business API, Web Push | Menjangkau pengguna di luar aplikasi. |
| Autentikasi | SSO/LDAP/Google Workspace + 2FA | Keamanan dan kemudahan akun korporat. |
| Penugasan | Optimasi berbobot + prediksi durasi + SLA | Keadilan dan kepatuhan SLA lebih baik. |
| Laporan | Dashboard BI (Metabase) / scheduled report | Analisis lebih dalam dan otomatis. |
| Audit | Centralized logging (ELK/Loki) + retensi | Investigasi insiden dan kepatuhan. |
| Pengujian | Dusk/Playwright + load test k6 | Validasi UI dan konkurensi. |
| Deployment | Docker + CI/CD + health check | Reproducibility dan operasional. |

## 5. Pernyataan Kejujuran

Semua fitur yang didokumentasikan sebagai “berfungsi” telah diuji melalui pengujian otomatis dan/atau smoke test HTTP pada lingkungan yang disebutkan. Fitur yang bergantung pada layanan eksternal (API AI, Reverb, cron) memerlukan konfigurasi tambahan dan tidak dijamin tersedia di setiap lingkungan. Batasan di atas bukan cacat tersembunyi, melainkan ruang lingkup yang disadari dan dapat dikembangkan lebih lanjut.
