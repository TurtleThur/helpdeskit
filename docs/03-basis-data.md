# Basis Data

Database: **MySQL 8.4**, charset `utf8mb4`, collation `utf8mb4_unicode_ci`. Nama database contoh: `helpdesk`.

Migrasi berada di `database/migrations` dan dijalankan berurutan:

| Berkas | Isi |
| --- | --- |
| `0001_01_01_000000_create_users_table.php` | Tabel `users`, `password_reset_tokens`, `sessions`. |
| `0001_01_01_000001_create_cache_table.php` | Cache & cache locks (dipakai fallback expiry). |
| `0001_01_01_000002_create_jobs_table.php` | Queue & failed jobs. |
| `2026_01_01_000101_extend_users_table.php` | `role`, `phone`, `avatar`, `is_active`, `last_login_at`. |
| `2026_01_01_000102_create_helpdesk_master_tables.php` | Kategori, teknisi, keahlian, jadwal, pengecualian, presence. |
| `2026_01_01_000103_create_ticket_tables.php` | Tiket, penugasan, riwayat status, pesan, lampiran, rating. |
| `2026_01_01_000104_create_chatbot_notification_tables.php` | FAQ, sesi/pesan chatbot, notifikasi, audit, settings. |

## 1. Daftar Tabel

### 1.1 `users`
Akun semua peran.

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint PK | |
| `name` | string(255) | |
| `email` | string(255) UK | Login. |
| `password` | string | Hash bcrypt. |
| `role` | string(20), index | `admin`, `technician`, `user`; default `user`. |
| `phone` | string(30) nullable | |
| `avatar` | string nullable | |
| `is_active` | boolean, index | Akun nonaktif tidak bisa login dan tidak masuk kandidat. |
| `last_login_at` | timestamp nullable | |

### 1.2 `categories`
Kategori masalah sekaligus penghubung keahlian teknisi dan FAQ.

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `name` | string(100) UK | |
| `slug` | string(120) UK | |
| `description` | text nullable | |
| `icon`, `color` | string | Ikon Bootstrap & warna badge. |
| `sla_hours` | smallint | Target SLA (dokumentatif). |
| `is_active` | boolean, index | Hanya kategori aktif yang bisa dipilih. |

### 1.3 `technicians`
Profil teknisi, relasi 1–1 ke `users`.

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `user_id` | FK UK | Cascade delete. |
| `employee_code` | string(30) UK | |
| `specialization` | string(120) nullable | Deskripsi keahlian. |
| `max_active_tickets` | tinyint | Kapasitas paralel. |
| `availability` | string(20), index | Status administratif. |
| `last_assigned_at` | timestamp nullable | Dasar tie-break keadilan. |
| `total_completed` | int | Statistik. |

### 1.4 `technician_categories`
Pivot many-to-many keahlian teknisi–kategori. Unique (`technician_id`, `category_id`).

### 1.5 `work_schedules`
Jadwal kerja mingguan per teknisi.

| Kolom | Catatan |
| --- | --- |
| `day_of_week` | 0 = Minggu … 6 = Sabtu. |
| `shift` | `pagi`, `siang`, `malam`, `custom`. |
| `start_time`, `end_time` | `end_time <= start_time` berarti melewati tengah malam. |
| `break_start`, `break_end` | Nullable; istirahat rutin. |
| `is_active` | Jadwal nonaktif diabaikan. |

Indeks: (`technician_id`, `day_of_week`).

### 1.6 `schedule_exceptions`
Cuti, libur, sakit, atau istirahat tambahan.

- `type`: `holiday`, `leave`, `sick`, `break`.
- `start_date`–`end_date`: rentang tanggal.
- `start_time`–`end_time`: opsional, untuk pembatasan jam (istirahat).
- `created_by`: FK `users` nullable.

### 1.7 `technician_presence`
Satu baris per teknisi (unique `technician_id`).

- `status`: `ready`, `busy`, `offline`.
- `is_online` + `last_seen_at`: heartbeat; kandidat hanya dianggap online bila `last_seen_at >= now - online_window` (default 120 detik).

### 1.8 `tickets`

| Kolom | Catatan |
| --- | --- |
| `ticket_number` | string(60) UK, dihasilkan otomatis `HD-YYYYMMDD-#####`. |
| `user_id` | FK pelapor, restrict delete. |
| `category_id` | FK, restrict delete. |
| `assigned_technician_id` | FK nullable, null on delete. |
| `subject`, `description` | Judul & detail. |
| `priority` | `low`, `medium`, `high`, `urgent`. |
| `priority_weight` | 1–4, disalin saat create untuk agregasi beban. |
| `status` | Lihat `TicketStatus`. |
| `source` | `web` atau `chatbot`. |
| `assignment_expires_at` | Deadline konfirmasi teknisi. |
| `first_response_at`, `resolved_at`, `closed_at`, `cancelled_at` | Jejak waktu metrik. |
| `cancel_reason` | Alasan pembatalan. |
| `reopened_count` | Berapa kali dibuka ulang. |
| `last_status_change_at` | |

Indeks: (`user_id`,`status`), (`assigned_technician_id`,`status`), (`status`,`created_at`).

### 1.9 `ticket_assignments`
Riwayat seluruh penugasan (tidak pernah dihapus saat realokasi).

| Kolom | Catatan |
| --- | --- |
| `ticket_id`, `technician_id` | FK. |
| `assigned_by` | FK user nullable (null = sistem). |
| `method` | `auto`, `manual`, `reopen`. |
| `status` | `pending`, `accepted`, `rejected`, `expired`, `cancelled`, `completed`. |
| `reason` | Alasan tolak/realokasi. |
| `sequence` | Urutan percobaan (1, 2, …). |
| `assigned_at`, `responded_at`, `expires_at` | |
| `active_ticket_id` | **Unik & nullable**; diisi hanya saat `pending`/`accepted`. |

**Kunci integritas:** karena `active_ticket_id` unik, database menolak dua penugasan aktif untuk tiket yang sama, bahkan jika ada dua request bersamaan.

### 1.10 `ticket_status_histories`
Audit perubahan status: `from_status`, `to_status`, `changed_by`, `note`, timestamps.

### 1.11 `ticket_messages`
Pesan chat: `ticket_id`, `sender_id`, `type` (`text`/`image`/`file`/`system`), `body`, `read_at`.

Indeks: (`ticket_id`,`id`), (`ticket_id`,`read_at`).

### 1.12 `attachments`
Polymorphic: dapat menempel ke `tickets` atau `ticket_messages`.

- `path` relatif di disk `public` (`storage/app/public`).
- `original_name`, `mime_type`, `size`, `uploaded_by`.

### 1.13 `ticket_ratings`
Satu rating per tiket (unique `ticket_id`): `user_id`, `technician_id`, `rating` 1–5, `review`.

### 1.14 `knowledge_articles`
FAQ: `category_id`, `title`, `question`, `answer`, `keywords`, `is_active`, `views`.

### 1.15 `chatbot_sessions` & `chatbot_messages`
- Sesi: `user_id`, `ticket_id` (nullable), `category_id` (nullable), `status` (`active`/`resolved`/`escalated`/`closed`), `summary`.
- Pesan: `chatbot_session_id`, `role` (`user`/`bot`), `content`, `matched_article_id` (nullable).

### 1.16 `notifications` (model `HelpdeskNotification`)
Tabel fisik bernama `notifications` agar sesuai kebutuhan, tetapi model eksplisit memetakan `protected $table = 'notifications'` dan **bukan** menggunakan notifikasi bawaan Laravel.

Kolom: `user_id`, `ticket_id`, `type`, `title`, `message`, `url`, `data` (JSON), `is_read`, `read_at`.

### 1.17 `audit_logs`
`user_id`, `action`, `description`, `auditable_type`, `auditable_id`, `properties` (JSON), `ip_address`, `user_agent`.

### 1.18 `settings`
Key–value untuk konfigurasi yang dapat diubah admin (disiapkan untuk pengembangan lanjutan).

## 2. Relasi Ringkas

```
users 1─1 technicians 1─* work_schedules
                        1─* schedule_exceptions
                        1─1 technician_presence
                        1─* ticket_assignments *─1 tickets
users 1─* tickets 1─* ticket_messages 1─* attachments
                    1─* ticket_assignments
                    1─* ticket_status_histories
                    1─0..1 ticket_ratings
                    1─0..1 chatbot_sessions 1─* chatbot_messages
categories 1─* tickets
categories *─* technicians (technician_categories)
categories 1─* knowledge_articles
users 1─* notifications
users 1─* audit_logs
```

## 3. Strategi Penugasan di Tingkat Data

1. `TicketService::create` menyimpan tiket dengan status `waiting_assignment` di dalam transaksi.
2. `TicketAssignmentService::assign` membuka transaksi baru, lalu:
   - `SELECT * FROM tickets WHERE id = ? FOR UPDATE` — mengunci baris tiket.
   - Memeriksa status final dan penugasan aktif.
   - Menghitung kandidat dengan agregasi `COUNT` dan `SUM(priority_weight)`.
   - Membatalkan sisa penugasan aktif (defense-in-depth).
   - Menyisipkan baris `ticket_assignments` dengan `active_ticket_id`.
   - Memperbarui tiket dan `last_assigned_at`.
3. Bila tidak ada kandidat, tiket tetap `waiting_assignment`; scheduler/`retryQueuedTickets` mencoba lagi.
4. Pada MySQL, unique index `active_ticket_id` menjadi pengaman terakhir terhadap duplikasi.

> Pada SQLite (lingkungan pengujian) `lockForUpdate` diabaikan, tetapi unique index tetap diuji. Pada MySQL, row lock + unique index bekerja bersama.

## 4. Query Kandidat (Ringkas)

```php
Technician::query()
    ->whereHas('user', fn ($q) => $q->where('is_active', true))
    ->whereHas('categories', fn ($q) => $q->where('categories.id', $ticket->category_id))
    ->whereHas('presence', fn ($q) => $q
        ->where('status', 'ready')
        ->where('is_online', true)
        ->where('last_seen_at', '>=', now()->subSeconds($onlineWindow)))
    ->withCount(['tickets as active_tickets_count' => fn ($q) => $q->whereIn('status', TicketStatus::ACTIVE)])
    ->withSum(['tickets as weighted_load' => fn ($q) => $q->whereIn('status', TicketStatus::ACTIVE)], 'priority_weight')
    ->withCount(['assignments as today_assignments_count' => fn ($q) => $q->whereDate('assigned_at', now())])
    ->get()
    ->filter(fn ($t) => $t->active_tickets_count < $t->max_active_tickets)
    ->filter(fn ($t) => $eligibility->onDuty($t))
    ->sortBy(fn ($t) => [
        $t->active_tickets_count,
        $t->weighted_load ?? 0,
        $t->today_assignments_count,
        $t->last_assigned_at?->getTimestamp() ?? 0,
    ]);
```

## 5. Normalisasi dan Alasan Desain

- **Riwayat penugasan terpisah** dari tiket agar realokasi tidak menghilangkan jejak.
- **`priority_weight` disalin** ke tiket supaya agregasi beban tidak perlu join ke tabel konfigurasi.
- **Presence terpisah** dari teknisi agar heartbeat sering diperbarui tanpa menyentuh data master.
- **Pivot keahlian** memungkinkan satu teknisi menangani banyak kategori.
- **Polymorphic attachment** menghindari duplikasi tabel lampiran tiket vs lampiran pesan.
- **`active_ticket_id` unik** adalah constraint paling kuat dan paling murah untuk mencegah double assignment.
