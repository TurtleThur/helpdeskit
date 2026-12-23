# Revisi

Daftar masalah yang diketahui pada project Helpdesk ini. File ini dipakai sebagai acuan saat melakukan perbaikan. Tandai status berubah hanya setelah perbaikan diverifikasi.

Update terakhir: 2026-12-03.

## Status saat ini

- `php artisan test`: 49 passed, 153 assertions.
- `php artisan view:cache`: sukses.
- `vendor/bin/pint --dirty --format agent`: passed.
- `composer validate --no-check-publish`: valid.
- OPcache aktif di PHP 8.3 Laragon, termasuk untuk SAPI `cli-server`.
- TTFB `/login` turun dari 1,38 sampai 1,59 detik menjadi 117 sampai 147 ms setelah cache hangat.
- Sidebar memakai cache 30 detik dan satu query notifikasi, dari sebelumnya empat query per halaman.
- Server berjalan di `http://0.0.0.0:8000` dan bisa diakses dari perangkat lain lewat `http://192.168.43.139:8000`.
- Scheduler menjalankan `tickets:close-resolved` setiap 5 menit, bukan lagi tiap jam.
- Reverb tidak aktif di port 8080. Broadcast sekarang masuk queue, jadi request tidak lagi menunggu koneksi Reverb.
- Delivery Gate antislop: **FAIL**. Temuan 1 sudah diperbaiki, temuan 2 sampai 18 masih terbuka.
- Belum ada commit. Semua perubahan masih berada di working tree.

## Revisi dari owner

| No | Permintaan | Status | Catatan |
| --- | --- | --- | --- |
| 1 | Sistem bisa diakses dari perangkat lain di jaringan lokal | Selesai | Server bind ke `0.0.0.0:8000`, `APP_URL` diarahkan ke IP LAN, aset mengikuti host request. |
| 2 | Pratinjau lampiran sebelum kirim, bisa hapus atau pertahankan | Selesai | Input lampiran tiket dan chat memakai `data-file-preview`; pratinjau gambar, tombol hapus, dan validasi 3 berkas / 5 MB di sisi klien. |
| 3 | Halaman reload otomatis saat ada tiket atau notifikasi baru | Selesai | Feed mengirim `latest_id`, polling dipercepat, toast muncul, dan halaman daftar/dashboard reload otomatis. |
| 4 | Distribusi otomatis bergiliran ke teknisi 1, 2, 3 | Selesai | Kandidat diurutkan berdasarkan beban aktif, total penugasan, lalu waktu penugasan terakhir sehingga terjadi rotasi. |
| 5 | Tiket masuk ke teknisi sesuai kategori | Selesai | Kandidat tetap difilter dengan keahlian kategori. Ada test routing kategori. |
| 6 | User konfirmasi masalah selesai, tiket selesai dalam 1 x 24 jam | Selesai | Status baru `waiting_user_confirmation`, aksi konfirmasi/tolak dari user, dan penutupan otomatis setelah 24 jam lewat scheduler atau fallback polling. |

### Rincian perbaikan

#### Revisi 1: akses dari jaringan lokal

- Server dijalankan dengan host `0.0.0.0` pada port 8000.
- Script baru `composer serve-lan` menjalankan `php artisan serve --host=0.0.0.0 --port=8000`.
- `APP_URL` di `.env` diubah menjadi `http://192.168.43.139:8000`.
- `reverbHost` di `resources/views/layouts/app.blade.php` memakai `request()->getHost()`, jadi aset dan konfigurasi klien tetap memakai host yang sedang dibuka, bukan `127.0.0.1`.
- Bukti: `GET http://192.168.1.5:8000/login` mengembalikan 200, `assets/app.css` mengembalikan 200 dengan ukuran 18005 byte, dan halaman login memuat `href="http://192.168.1.5:8000/assets/app.css"`.
- Bukti login lintas host: login berhasil diarahkan ke `http://192.168.1.5:8000/admin/dashboard`, aset dan `reverbHost` sama-sama memakai `192.168.1.5`.

#### Revisi 2: pratinjau lampiran

- Komponen pratinjau dipasang lewat atribut `data-file-preview` pada input berkas, dipakai di form tiket baru dan form lampiran chat.
- Pratinjau menampilkan thumbnail untuk gambar, ikon untuk berkas lain, nama, ukuran, tombol lihat, dan tombol hapus.
- Tombol hapus membersihkan berkas dari `input.files` memakai `DataTransfer`, jadi berkas yang dihapus benar-benar tidak ikut terkirim.
- Validasi klien: maksimal 3 berkas dan maksimal 5 MB per berkas.
- Setelah chat berhasil dikirim, pratinjau dibersihkan otomatis.
- Lampiran pada halaman detail tiket dan pesan chat juga menampilkan thumbnail gambar.
- Bukti browser: unggah `preview-test.png` menampilkan satu item dengan thumbnail, nama, ukuran `70 B`, tombol `Pratinjau` dan `Hapus`; setelah tombol hapus ditekan, jumlah item menjadi 0 dan `input.files` juga 0.

#### Revisi 3: reload otomatis dan notifikasi

- `NotificationController::feed` sekarang mengirim `latest_id` dan `type` untuk setiap notifikasi.
- `public/assets/app.js` membandingkan `latest_id` dengan nilai terakhir, lalu menampilkan toast dan memicu reload saat `autoRefresh` aktif.
- Reload otomatis hanya berjalan di halaman daftar dan dashboard, bukan di form atau halaman chat, supaya input user tidak hilang.
- Polling notifikasi memakai batas bawah 4 detik, dan langsung berjalan lagi saat tab kembali terlihat.
- Heartbeat teknisi dipindah ke `app.js` supaya berjalan di semua halaman terautentikasi.
- `NotificationCreated` dan `TicketMessageSent` diubah dari `ShouldBroadcastNow` menjadi `ShouldBroadcast`, sehingga request tidak menunggu koneksi Reverb yang tidak berjalan.
- Bukti: feed notifikasi merespons 200 dalam sekitar 0,44 detik, sebelumnya sempat tertahan sekitar 37 detik. `autoRefresh` bernilai `true` di dashboard admin, heartbeat terdeteksi di dashboard teknisi.

#### Revisi 4: distribusi teknisi bergiliran

- `TicketAssignmentService::candidates()` mengurutkan kandidat dengan urutan: beban tiket aktif, total penugasan seumur hidup, waktu penugasan terakhir, kode karyawan, lalu id.
- Efeknya penugasan berputar ke teknisi yang paling sedikit memegang tiket aktif, sehingga tiket baru tidak menumpuk di satu orang.
- Filter kapasitas dan status kesiapan teknisi tetap berlaku sebelum pengurutan.
- Kolom agregat yang tidak lagi dipakai (`weighted_load`, `today_assignments_count`) dihapus dari query agar lebih ringan.
- Test baru: `test_tickets_are_distributed_in_rotation_across_available_technicians` memastikan tiga tiket pertama jatuh ke tiga teknisi berbeda.

#### Revisi 5: routing berdasarkan kategori

- `candidates()` tetap memfilter teknisi berdasarkan keahlian kategori tiket.
- Test baru: `test_ticket_is_routed_to_a_technician_with_the_matching_category_skill` membuat kategori Jaringan dan Printer, lalu memastikan tiket Jaringan masuk ke teknisi Jaringan dan tiket Printer masuk ke teknisi Printer.
- Test lama `test_technician_skill_must_match_ticket_category` tetap dipertahankan.

#### Revisi 6: konfirmasi penyelesaian oleh user

- Status baru `waiting_user_confirmation` dengan label "Menunggu Konfirmasi User", terpisah dari `waiting_confirmation` yang berarti menunggu konfirmasi teknisi.
- Migrasi baru `2026_12_03_202608_add_user_confirmed_at_to_tickets_table` menambah kolom `user_confirmed_at`.
- `TicketService::submitForConfirmation` mengubah status tiket menjadi `waiting_user_confirmation` dan mengirim notifikasi `ticket_awaiting_confirmation` ke user.
- `TicketService::confirmResolution` mengubah status menjadi `resolved`, mengisi `resolved_at` dan `user_confirmed_at`, serta menandai penugasan menjadi `completed`.
- `TicketService::disputeResolution` mengembalikan tiket ke `in_progress` dengan teknisi yang sama dan mengembalikan penugasan menjadi `accepted`.
- `TicketService::autoCloseResolved` menutup tiket `resolved` yang sudah lewat 24 jam, mengisi `closed_at`, dan mengirim notifikasi `ticket_closed`.
- Route baru: `user.tickets.confirm` dan `user.tickets.dispute`. Hanya pemilik tiket yang boleh mengonfirmasi atau menolak.
- UI: teknisi mendapat tombol "Ajukan Selesai", user mendapat panel "Konfirmasi Penyelesaian" dengan pilihan "Ya, Masalah Sudah Selesai" dan "Belum Selesai".
- Penutupan otomatis berjalan lewat command `tickets:close-resolved` yang dijadwalkan setiap 5 menit, ditambah fallback di feed notifikasi setiap 5 menit bila scheduler tidak aktif.
- Test baru di `tests/Feature/TicketCompletionTest.php`: pengajuan teknisi menunggu konfirmasi, konfirmasi user menutup penugasan, penolakan mengembalikan ke `in_progress`, user lain ditolak 403, dan tiket `resolved` lama ditutup otomatis setelah 25 jam.

### Verifikasi akhir

- `php artisan test --compact`: 48 passed, 147 assertions.
- `vendor/bin/pint --dirty --format agent`: passed.
- `php artisan view:cache`: Blade berhasil di-cache.
- `php artisan schedule:list`: empat command terjadwal, termasuk `tickets:close-resolved` setiap 5 menit.
- Smoke check LAN: login 200, CSS 200, dashboard admin 200, dashboard user 200, dashboard teknisi 200, chatbot 200, dan feed notifikasi 200.
- `composer validate --no-check-publish`: valid.
- Perbaikan kecil tampilan: `.stat-icon` diberi `display: inline-grid` supaya ikon di chatbot dan halaman lain tidak turun ke baris baru.

### Cara akses dari perangkat lain

1. Pastikan HP atau laptop lain terhubung ke WiFi atau hotspot yang sama dengan laptop server.
2. Jalankan MySQL dan server. Jika memakai Laragon, klik Start All. Jika lewat terminal, jalankan `php artisan serve --host=0.0.0.0 --port=8000` atau `composer serve-lan`.
3. Buka `http://192.168.43.139:8000` dari perangkat lain. Jangan memakai `127.0.0.1` atau `localhost` karena itu menunjuk ke perangkat itu sendiri.
4. Login dengan akun yang berbeda. Sesi disimpan per browser atau perangkat, jadi admin, teknisi, dan user bisa login bersamaan di perangkat berbeda.
5. Windows Firewall sudah memiliki aturan `CLI` yang mengizinkan `C:\laragon\bin\php\php-8.3.26-win32-vs16-x64\php.exe` pada profil Public, jadi akses seharusnya sudah diizinkan. Coba dulu dari perangkat lain. Jika masih ditolak, buka PowerShell sebagai Administrator lalu jalankan:

   ```powershell
   New-NetFirewallRule -DisplayName "Helpdesk LAN 8000" -Direction Inbound -Protocol TCP -LocalPort 8000 -Action Allow -Profile Any
   ```

   Jaringan saat ini berstatus Public, jadi aturan harus mencakup profil Public atau `Any`.
6. Jika IP LAN berubah, sesuaikan `APP_URL` di `.env` lalu jalankan `php artisan config:clear`, atau restart server.
7. Jika perangkat lain mendapat "Unable to connect", periksa alamat bind server lebih dulu:

   ```powershell
   Get-NetTCPConnection -LocalPort 8000 -State Listen | Select-Object LocalAddress,LocalPort,OwningProcess
   ```

   Alamat harus `0.0.0.0`, bukan `127.0.0.1`. Perintah `php artisan serve` tanpa `--host=0.0.0.0` hanya bisa diakses dari laptop server sendiri. Jalankan dari folder proyek yang benar, yaitu `C:\Users\Sabiq Wafa\helpdesk`, bukan salinan lama di `C:\laragon\www\helpdesk`.

Akun demo:

| Peran | Email | Password |
| --- | --- | --- |
| Admin | `admin@helpdesk.test` | `password123` |
| Teknisi | `andi@helpdesk.test` | `password123` |
| Teknisi | `rina@helpdesk.test` | `password123` |
| Teknisi | `dedi@helpdesk.test` | `password123` |
| User | `budi@helpdesk.test` | `password123` |
| User | `siti@helpdesk.test` | `password123` |

Akun baru hanya bisa dibuat oleh admin lewat menu Pengguna. Tidak ada pendaftaran publik.

## Daftar masalah

### 1. Navigasi antarhalaman lambat beberapa detik

Prioritas: HIGH. Status: sudah diperbaiki.

Gejala awal: saat berpindah halaman, ada jeda beberapa detik sebelum halaman dan asetnya selesai tampil.

Bukti awal:

- `GET /login` membutuhkan 1,38 sampai 1,59 detik sampai bytes pertama. Halaman ini ringan dan tidak memakai sidebar atau broadcast.
- Aset statis membutuhkan 5 sampai 12 ms jika diminta sendiri. Saat bersamaan dengan request halaman, log server menunjukkan 511 sampai 514 ms.
- `php artisan --version` membutuhkan sekitar 932 ms, sedangkan PHP mentah sekitar 117 ms.
- `php artisan config:cache` tidak memperbaiki angka tersebut, jadi masalah utamanya bukan pembacaan config.

Penyebab dan tindakan:

1. OPcache nonaktif. `zend_extension=opcache`, `opcache.enable=1`, dan `opcache.enable_cli=1` masih berupa komentar di `php.ini` Laragon. Ketiganya sudah diaktifkan, ditambah `opcache.memory_consumption=192` dan `opcache.max_accelerated_files=20000`. Backup `php.ini` disimpan sebagai `php.ini.bak-helpdesk-20261205`.
2. `php artisan serve` bersingle-threaded. Untuk demo lokal satu server, ini masih dipakai karena halaman sekarang selesai dalam ratusan milidetik. Apache atau Nginx bawaan Laragon tetap disarankan jika nanti dipakai banyak pengguna bersamaan.
3. Polling berjalan terus. `public/assets/app.js` sekarang memantau status koneksi Pusher/Reverb. Saat koneksi `connected`, polling notifikasi dan chat berhenti. Saat `disconnected`, `unavailable`, atau `failed`, polling aktif lagi sebagai fallback. Karena Reverb belum berjalan, polling tetap dipakai di environment ini.
4. Empat query sidebar per halaman terautentikasi. Hitungan tiket menunggu dan penugasan pending sekarang di-cache 30 detik lewat `SIDEBAR_CACHE_SECONDS`. Pengecekan notifikasi belum dibaca dan hitungnya digabung menjadi satu query. Per halaman tersisa satu query sidebar yang tidak di-cache.
5. Session memakai driver `database`. Ini belum diubah karena bukan penyebab utama dan database session masih aman untuk kebutuhan saat ini.

Hasil pengukuran setelah perbaikan:

- OPcache terverifikasi aktif pada SAPI `cli-server` lewat `opcache_get_status()`.
- `GET /login` setelah cache hangat: 117 sampai 147 ms, dari sebelumnya 1,38 sampai 1,59 detik.
- `GET /login` lewat LAN `192.168.43.139:8000`: 126 sampai 147 ms.
- Dashboard admin: 365 sampai 858 ms, mayoritas 400 sampai 500 ms.
- Halaman user, teknisi, notifikasi, feed, dan chatbot merespons 200 dengan waktu 335 sampai 893 ms.
- Request pertama setelah server baru dijalankan masih lebih lambat karena OPcache mengompilasi file untuk pertama kali.

Catatan: `php artisan serve` tetap dipakai untuk pengembangan. Jika ingin concurrency lebih tinggi, arahkan Apache atau Nginx Laragon ke folder `public` dan aktifkan OPcache yang sama.

### 2. Alur penyelesaian tiket tidak sinkron

Prioritas: HIGH. Status: sudah diperbaiki.

Alur baru:

1. Teknisi menekan "Ajukan Selesai" pada `technician.tickets.resolve`.
2. `TicketService::submitForConfirmation` mengubah status menjadi `waiting_user_confirmation` dan memberi notifikasi ke user.
3. User memilih "Ya, Masalah Sudah Selesai" (`user.tickets.confirm`) atau "Belum Selesai" (`user.tickets.dispute`).
4. Konfirmasi mengubah status menjadi `resolved`, mengisi `user_confirmed_at`, dan menandai penugasan `completed`. Tiket ditutup otomatis setelah 24 jam.
5. Penolakan mengembalikan tiket ke `in_progress` dengan teknisi yang sama.

Label `waiting_confirmation` tetap berarti "Menunggu Konfirmasi Teknisi" untuk penerimaan penugasan. Status konfirmasi penyelesaian memakai label terpisah "Menunggu Konfirmasi User".

### 3. Broadcast sinkron ke Reverb yang tidak berjalan

Prioritas: HIGH. Status: sudah diperbaiki.

`NotificationCreated` dan `TicketMessageSent` sekarang memakai `ShouldBroadcast`, jadi event masuk queue dan request tidak lagi menunggu koneksi Reverb. Dengan `QUEUE_CONNECTION=database`, jalankan `php artisan queue:work` jika ingin broadcast real-time lewat WebSocket. Tanpa worker, notifikasi tetap muncul lewat polling.

Dampak sebelumnya: lag sekitar 2 detik setiap kali membuat notifikasi, mengirim chat, atau mengubah status. Feed notifikasi juga sempat memblokir sekitar 37 detik karena memproses penugasan kedaluwarsa sambil menunggu broadcast. Setelah perubahan ini, feed selesai sekitar 0,44 detik pada smoke check.

### 4. Temuan audit antislop yang masih terbuka

Prioritas sesuai audit. Status: temuan 1 fixed, sisanya belum disetujui untuk dikerjakan.

Rincian lengkap ada di `anti-slop/audit-001-2026-11-30.md`. Ringkasan:

| No | Prioritas | Rule | Masalah singkat |
| --- | --- | --- | --- |
| 1 | HIGH | R-02 | Em dash di 30 lokasi Blade. Sudah diperbaiki. |
| 2 | HIGH | R-25 | Beberapa pasangan teks dan latar di bawah kontras 4,5:1. |
| 3 | HIGH | R-03 | Target sentuh di bawah 44 px pada tombol ikon dan `.btn-sm`. |
| 4 | HIGH | R-27 | Tidak ada state loading dan error pada feed notifikasi, polling chat, dan halaman data. |
| 5 | HIGH | R-26 | URL notifikasi nullable dan jatuh ke `href="#"`. |
| 6 | HIGH | R-23 | Logo `bi-headset` dipakai tanpa arah brand atau label placeholder. |
| 7 | HIGH | R-32, R-39 | Fokus keyboard, nama aksesibel, label, landmark, pointer, dan reduced motion belum lengkap. |
| 8 | HIGH | R-40 | Gambar lampiran tidak punya `width` dan `height`. |
| 9 | HIGH | R-37 | Tidak ada `DESIGN.md`, dial ENERGY/RHYTHM/MOTION, atau label draft. |
| 10 | HIGH | R-35 | Belum ada catatan klik elemen per elemen dan log console. |
| 11 | MEDIUM | R-01, R-13 | Gradien biru ungu dan glow dipakai sebagai perlakuan default tanpa alasan tertulis. |
| 12 | MEDIUM | R-07 | Grid latar 44 px tanpa tujuan identitas yang ditulis. |
| 13 | MEDIUM | R-04 | Ikon robot dipakai sebagai ikon fitur umum. |
| 14 | MEDIUM | R-06 | Label uppercase dengan tracking lebar tanpa alasan tipografi. |
| 15 | MEDIUM | R-14 | Kartu berukuran identik dipakai sebagai komposisi default. |
| 16 | LOW | R-05 | Landing page mengikuti pola hero plus grid empat kartu. |
| 17 | LOW | R-29 | Palet warna melebihi tiga warna inti plus satu aksen. |
| 18 | LOW | R-31 | Keputusan visual besar tidak punya alasan satu baris. |

Aturan kerja: perbaiki hanya nomor yang disetujui owner. Setelah itu jalankan ulang test, `view:cache`, smoke check HTTP, dan Delivery Gate.

### 5. Utang teknis lain

Prioritas: MEDIUM. Status: belum ditangani.

- `composer audit` melaporkan 5 advisory keamanan pada 3 package. Detail lengkap belum berhasil diambil karena request ke packagist timeout.
- Ada request `GET /health` tiap sekitar 31 detik di log server, tetapi tidak ada route `/health` di `routes`. Pengirimnya belum diidentifikasi. Kemungkinan dari editor atau tooling.
- Belum ada file arah desain. Banyak keputusan visual bergantung pada preferensi owner.
- Semua perubahan kode dan DB masih belum di-commit.

### 6. Tiket baru tidak terdeteksi oleh teknisi

Prioritas: HIGH. Status: sudah diperbaiki.

Gejala: tiket dibuat dari laptop lain, tetapi teknisi di laptop lain tidak melihat tiket tersebut.

Penyebab:

1. Saat tiket dibuat, tidak ada teknisi yang memenuhi semua syarat: online, status ready, keahlian kategori cocok, sedang dalam jam kerja, dan kapasitas masih tersedia. Tiket seperti ini masuk ke `waiting_assignment`, bukan langsung ditugaskan. Teknisi tidak melihatnya karena daftar teknisi hanya menampilkan tiket yang sudah ditugaskan.
2. Tiket antrean hanya dicoba ulang oleh scheduler `tickets:retry-queued` setiap 5 menit. `php artisan serve` tidak menjalankan scheduler, jadi tiket bisa menunggu terus walaupun teknisi yang cocok kemudian online.

Perbaikan:

- `NotificationController::feed` sekarang menjalankan `retryQueuedTickets()` setiap 20 detik sebagai fallback. Begitu teknisi yang cocok online, tiket langsung ditugaskan dan notifikasinya masuk tanpa menunggu cron.
- Test baru `test_queued_ticket_is_assigned_when_matching_technician_comes_online` memastikan tiket antrean ditugaskan setelah teknisi yang cocok online.

Bukti: tiket `HD-20261207-00012` kategori Software & Aplikasi awalnya `waiting_assignment`. Setelah Rina online, tiket berubah menjadi `waiting_confirmation` dengan penugasan ke teknisi 2 pada 21:00:01.

Jadwal dan keahlian teknisi saat ini:

| Teknisi | Jam kerja | Kategori |
| --- | --- | --- |
| Andi (`TK-001`) | 07:00 sampai 15:00 | Jaringan & Internet, Hardware |
| Rina (`TK-002`) | 15:00 sampai 23:00 | Software & Aplikasi, Akun & Login |
| Dedi (`TK-003`) | 23:00 sampai 07:00 | Printer & Periferal, Jaringan & Internet, Hardware |

Jadi saat membuat tiket, sesuaikan kategori dengan teknisi yang sedang bertugas. Kalau tidak ada teknisi yang cocok, tiket akan menunggu di antrean admin.

### 7. Revisi dosen 2026-12-14

Prioritas: HIGH. Status: sudah diperbaiki.

1. Foto lampiran tidak bisa dibuka.
   Penyebab: file tiket 9 dan 11 tersimpan di salinan lama `C:\laragon\www\helpdesk\storage\app\public\uploads`, bukan di proyek aktif. URL juga bergantung pada symlink `public/storage`.
   Perbaikan: disk baru `uploads` dengan root `public/uploads` di `config/filesystems.php`, `TicketService::storeAttachment` menyimpan ke disk itu, dan `Attachment::url()` memakai `asset($path)`. File lama disalin ke `public/uploads`.
   Bukti: `GET /uploads/tickets/9/...jpg` dan lampiran tiket 11 mengembalikan 200 `image/jpeg`.

2. Antrean saat tiket melebihi kapasitas teknisi.
   Perbaikan: antrean diurutkan prioritas tertinggi lalu waktu masuk (`Ticket::scopeWaitingQueue`), `retryQueuedTickets` memakai urutan yang sama, posisi antrean tampil di detail tiket dan daftar admin, dan `TicketService::changeStatus` menarik tiket antrean begitu tiket selesai, ditutup, atau dibatalkan membebaskan kapasitas.

3. Kirim ulang tiket yang dibatalkan tanpa membuat tiket baru.
   Perbaikan: `TicketService::resubmit`, route `user.tickets.resubmit`, dan tombol Kirim Ulang di halaman tiket. Status kembali `waiting_assignment`, lalu langsung dicoba ditugaskan. Nomor tiket tetap.

4. Chatbot kurang interaktif.
   Perbaikan: `ChatbotService::suggestions` mengirim pilihan balasan cepat sesuai konteks (FAQ cocok, kategori terdeteksi, atau contoh kendala), endpoint pesan mengembalikan `suggestions`, `category`, dan `article`, tampilan menampilkan tombol saran dan jeda indikator mengetik.

Bukti tes: 54 passed, 178 assertions (sebelumnya 49 passed, 153 assertions).

## Rencana perbaikan

- [x] Folder upload foto publik dan URL lampiran langsung.
- [x] Antrean tiket berprioritas dan pengisian otomatis saat kapasitas terbuka.
- [x] Kirim ulang tiket batal tanpa membuat tiket baru.
- [x] Saran balasan cepat pada chatbot.
- [x] Alur konfirmasi penyelesaian tiket dari user.
- [x] Distribusi teknisi bergiliran dan routing berdasarkan kategori.
- [x] Pratinjau lampiran sebelum kirim.
- [x] Reload otomatis dan toast saat notifikasi baru masuk.
- [x] Akses sistem dari jaringan lokal.
- [x] Pindahkan broadcast ke queue agar tidak memblokir request.
- [x] Aktifkan OPcache pada PHP 8.3 yang dipakai Laragon, lalu ukur ulang waktu `/login`.
- [x] Cache hitungan sidebar dan kurangi query notifikasi per halaman.
- [x] Hentikan polling saat koneksi WebSocket aktif, dengan fallback saat koneksi putus.
- [x] Penugasan ulang tiket antrean lewat polling agar tidak bergantung pada scheduler.
- [ ] Jalankan Reverb dan queue worker jika ingin notifikasi real-time tanpa polling.
- [ ] Pindahkan serving ke Apache atau Nginx jika pengguna bersamaan bertambah banyak.
- [ ] Perbaiki temuan antislop yang disetujui, satu nomor atau beberapa nomor sesuai persetujuan.
- [ ] Tangani advisory Composer setelah daftar lengkap tersedia.
- [ ] Identifikasi pengirim request `/health`.
- [ ] Buat catatan arah desain dan dial jika diminta.
- [ ] Commit perubahan setelah verifikasi akhir.

## Riwayat

- 2026-11-30: audit AFTER selesai, 18 temuan, Delivery Gate FAIL. Temuan 1 diperbaiki dan diverifikasi. Laporan di `anti-slop/followup-001-2026-11-30.md`.
- 2026-12-01: pengukuran lag navigasi selesai. File `Revisi.md` dibuat sebagai daftar kerja.
- 2026-12-03: revisi owner nomor 1 sampai 6 selesai. Test menjadi 48 passed, 147 assertions. Feed notifikasi turun dari sekitar 37 detik menjadi sekitar 0,44 detik setelah broadcast dipindah ke queue. Akses LAN diverifikasi lewat `http://192.168.1.5:8000`, pratinjau lampiran diverifikasi langsung di browser, dan scheduler penutupan otomatis diubah menjadi setiap 5 menit.
- 2026-12-05: masalah lag navigasi diperbaiki. OPcache diaktifkan di PHP 8.3 Laragon, query sidebar dikurangi dan di-cache 30 detik, polling berhenti saat WebSocket tersambung, dan TTFB `/login` turun menjadi 117 sampai 147 ms setelah cache hangat.
- 2026-12-07: IP LAN berubah menjadi `192.168.43.139`. Tiket antrean sekarang dicoba ulang setiap 20 detik lewat feed notifikasi, jadi tiket otomatis ditugaskan saat teknisi yang cocok online tanpa menunggu scheduler. Test menjadi 49 passed, 153 assertions.
- 2026-12-08: URL `http://192.168.43.139:8000` tidak bisa dibuka dari laptop lain walaupun WiFi sama. Penyebab: server dijalankan dengan `php artisan serve` tanpa `--host=0.0.0.0`, sehingga hanya listen di `127.0.0.1:8000`. IP LAN tidak berubah. Server dihentikan dan dijalankan ulang dari `C:\Users\Sabiq Wafa\helpdesk` dengan `--host=0.0.0.0 --port=8000`. Bukti: listen di `0.0.0.0:8000`, `http://127.0.0.1:8000/login` dan `http://192.168.43.139:8000/login` sama-sama mengembalikan 200.
- 2026-12-14: revisi dosen nomor 1 sampai 4 selesai. Foto lampiran pindah ke `public/uploads` dan bisa diakses (200 image/jpeg). Antrean tiket diurutkan berdasarkan prioritas, posisi antrean tampil, dan otomatis diisi saat kapasitas terbuka. Tiket batal bisa dikirim ulang tanpa nomor baru. Chatbot menampilkan saran balasan cepat. Test menjadi 54 passed, 178 assertions.
