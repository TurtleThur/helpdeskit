# Revisi Shift, Libur Massal, dan Kode Teknisi

## Perubahan
- **Teknisi baru** tidak diberi jadwal. Statusnya *Belum Terjadwal* sampai admin mengatur shift, dan tidak menerima penugasan otomatis.
- **Satu teknisi satu shift.** Ditolak di aplikasi (dengan pesan) dan oleh trigger database. Untuk pindah shift: keluarkan dari shift lama (tombol ×), lalu tambahkan ke shift baru. Untuk menambah hari: tombol pensil.
- **Libur untuk semua teknisi:** pilih *Semua Teknisi* pada form catatan. Disimpan sebagai satu baris (`all_technicians`) dan berlaku juga untuk teknisi yang dibuat kemudian.
- **Kode teknisi** otomatis (`TK-001`, mengikuti format proyek), dilanjutkan dari nomor terbesar, tidak bisa diubah, dan tidak dipakai ulang.

## Catatan
- Libur berlaku per tanggal kalender. Shift 3 yang mulai sebelum libur terblokir setelah pukul 00.00; shift yang mulai pada hari libur terakhir aktif lagi setelah pukul 00.00.
- Libur tidak memindahkan tiket yang sudah dipegang teknisi.
- Data lama yang memiliki lebih dari satu shift tidak diubah. Halaman Jadwal Kerja menampilkan peringatannya.
- *Paksa* pada penugasan manual admin tetap dapat melewati jadwal, termasuk libur.

## Pembaruan (Laragon)
1. Backup database, `.env`, `public/uploads`, `storage/app`.
2. Ekstrak ke folder baru, salin `.env` Anda.
3. `composer install`, `php artisan migrate`, `php artisan optimize:clear`
4. `php artisan serve` dan `php artisan schedule:work`

Jika belum menjalankan revisi sebelumnya, baca dulu bagian jam shift di [10-revisi-lanjutan.md](10-revisi-lanjutan.md).

Migration ketiga membuat trigger. Dengan user `root` bawaan Laragon biasanya langsung jalan. Jika muncul error 1419
(user database terbatas), jalankan sekali sebagai root: `SET GLOBAL log_bin_trust_function_creators = 1;`
lalu ulangi `php artisan migrate`.

## Migration baru
- `2026_12_24_000001` libur untuk semua teknisi
- `2026_12_24_000002` urutan kode teknisi
- `2026_12_24_000003` trigger satu shift
