# Revisi Lanjutan (23 Desember 2026)

## Ringkasan perubahan
| Fitur | Perubahan |
|---|---|
| Hapus chat | Pelapor dapat menghapus pesan/lampiran miliknya (mekanisme sama dengan teknisi). Admin tetap hanya memantau. Tiket yang ditutup/dibatalkan tidak bisa diubah chatnya. |
| Antrean | Prioritas efektif tertinggi dulu, lalu FIFO berdasarkan `tickets.queued_at`. Aging menaikkan satu tingkat per interval; prioritas asli tidak berubah. |
| Shift | Shift 1/2/3 dengan jam dari konfigurasi. Admin memilih teknisi dan hari. |
| Libur/Cuti | Bisa diedit (dengan konfirmasi); catatan yang bertentangan ditolak. |
| Tampilan jadwal | Dikelompokkan per shift, bisa melihat tanggal tertentu. |
| Tabel | Scroll di dalam container dengan header tetap. |

## Aturan antrean
- Tiket yang tidak punya teknisi sesuai dilewati dan tetap menunggu, tanpa menghambat tiket lain.
- Tiket yang kembali ke antrean (kirim ulang/buka ulang) mendapat waktu antre baru.
- Dengan `TICKET_AGING_MAX_BOOST=3`, tiket Rendah menjadi Mendesak setelah 3 interval, lalu menang FIFO atas tiket Mendesak yang lebih baru. Nilai di bawah 3 tidak menjamin bebas starvation.
- Waktu tunggu di luar jam kerja ikut dihitung.
- Penugasan manual oleh admin tetap boleh melewati urutan antrean.

## Konfigurasi (`.env`)
```
SHIFT_1_START=07:00
SHIFT_1_END=15:00
SHIFT_1_BREAK_START=12:00
SHIFT_1_BREAK_END=13:00
# SHIFT_2_* (15:00-23:00) dan SHIFT_3_* (23:00-07:00) serupa
TICKET_AGING_INTERVAL_MINUTES=60
TICKET_AGING_MAX_BOOST=3
```
Jika variabel tidak diisi, nilai di atas dipakai. Jam shift sebaiknya tidak saling bertumpuk.

## Data jadwal lama
Migration `2026_12_23_000001` memetakan `pagi`→Shift 1, `siang`→Shift 2, `malam`→Shift 3, dan jadwal
`custom` ke shift dengan irisan jam terbanyak. Nilai asli disimpan di `work_schedules.legacy_shift`,
kolom jam lama tidak dihapus, dan tabel pengecualian tidak diubah.

**Jam kerja lama per teknisi tidak lagi dipakai.** Contoh: teknisi yang dulu 08:00–16:00 menjadi
07:00–15:00. Bila kantor Anda memakai 08:00–16:00, isi `SHIFT_1_*` (dan sesuaikan shift lain) **sebelum** migrate.

## Instalasi / pembaruan (Laragon)
1. Backup database, `.env`, `public/uploads`, `storage/app`.
2. Ekstrak ke folder baru, salin `.env` Anda, tambahkan konfigurasi di atas bila perlu.
3. `composer install`
4. `php artisan migrate`
5. `php artisan optimize:clear`
6. `php artisan serve` dan, di terminal lain, `php artisan schedule:work`
7. Buka menu Jadwal Kerja dan periksa teknisi tiap shift, lalu tekan Ctrl+F5.

Instalasi baru: lihat [08-revisi.md](08-revisi.md).
