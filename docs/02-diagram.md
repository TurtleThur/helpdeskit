# Diagram Sistem

Semua diagram ditulis dengan **Mermaid** sehingga dapat dirender di GitHub, GitLab, VS Code (ekstensi Markdown Preview Mermaid), atau [mermaid.live](https://mermaid.live).

## 1. Use Case Diagram

```mermaid
flowchart LR
    U(("Pengguna"))
    T(("Teknisi"))
    A(("Admin"))
    B(("Chatbot"))

    subgraph SIS["Sistem Helpdesk IT"]
        U1["Login & Kelola Akun oleh Admin"]
        U2["Membuat tiket"]
        U3["Melihat & memantau tiket sendiri"]
        U4["Chat pada tiket"]
        U5["Membatalkan / membuka ulang tiket"]
        U6["Memberi rating"]
        U7["Berkonsultasi dengan chatbot"]
        U8["Membuat tiket dari chatbot"]
        U9["Melihat notifikasi & profil"]

        T1["Melihat tiket yang ditugaskan"]
        T2["Menerima / menolak penugasan"]
        T3["Mengubah status pengerjaan"]
        T4["Menyelesaikan tiket"]
        T5["Mengatur presence Ready/Busy/Offline"]

        A1["Mengelola pengguna"]
        A2["Mengelola teknisi & keahlian"]
        A3["Mengelola kategori"]
        A4["Mengelola FAQ / knowledge base"]
        A5["Mengelola jadwal & pengecualian"]
        A6["Melihat & menugaskan semua tiket"]
        A7["Melihat laporan & ekspor PDF/Excel"]
        A8["Melihat audit log"]

        S1["Penugasan otomatis"]
        S2["Notifikasi"]
        S3["Kedaluwarsa & realokasi penugasan"]
    end

    U --> U1 & U2 & U3 & U4 & U5 & U6 & U7 & U8 & U9
    T --> U1 & T1 & T2 & T3 & T4 & T5 & U4 & U9
    A --> U1 & A1 & A2 & A3 & A4 & A5 & A6 & A7 & A8 & U9
    B --> U7 & U8

    U2 -.->|"memicu"| S1
    U8 -.->|"memicu"| S1
    T2 -.->|"memicu"| S3
    S1 -.-> S2
    S3 -.-> S2
    S2 --> U9
    S2 --> T1
```

## 2. Activity Diagram — Membuat Tiket dan Penugasan Otomatis

```mermaid
flowchart TD
    Start(["Mulai"]) --> Login["Pengguna login"]
    Login --> Form["Isi form tiket<br/>kategori, prioritas, deskripsi, lampiran"]
    Form --> Validate{"Validasi input<br/>berhasil?"}
    Validate -- Tidak --> Error["Tampilkan pesan kesalahan"] --> Form
    Validate -- Ya --> Save["Simpan tiket<br/>status = waiting_assignment"]
    Save --> NotifyAdmin["Notifikasi admin: tiket baru"]
    NotifyAdmin --> Lock["Buka transaksi + lock tiket"]

    Lock --> HasActive{"Sudah ada<br/>penugasan aktif?"}
    HasActive -- Ya --> Stop(["Selesai"])
    HasActive -- Tidak --> Candidates["Ambil kandidat teknisi"]

    Candidates --> Filter["Filter:<br/>akun aktif, keahlian kategori,<br/>Ready + online, jam kerja,<br/>tidak cuti/istirahat,<br/>beban &lt; kapasitas"]
    Filter --> Any{"Ada kandidat?"}

    Any -- Tidak --> Queue["Status tetap waiting_assignment<br/>notifikasi admin"]
    Queue --> Stop

    Any -- Ya --> Sort["Urutkan:<br/>1. beban aktif<br/>2. bobot prioritas<br/>3. penugasan hari ini<br/>4. last_assigned_at"]
    Sort --> Create["Buat ticket_assignment<br/>status = pending<br/>expires_at = now + 120s<br/>active_ticket_id = ticket"]
    Create --> Update["Update tiket:<br/>status = waiting_confirmation<br/>assigned_technician_id"]
    Update --> NotifyTech["Notifikasi teknisi & pengguna"]
    NotifyTech --> Stop
```

## 3. Activity Diagram — Konfirmasi, Penolakan, dan Kedaluwarsa

```mermaid
flowchart TD
    Start(["Penugasan pending"]) --> Tech{"Respons teknisi<br/>dalam batas waktu?"}

    Tech -- Terima --> Accept["assignment = accepted<br/>tiket = assigned<br/>first_response_at"]
    Accept --> Work["Teknisi mengerjakan<br/>in_progress / waiting_user"]
    Work --> Resolve["Tiket resolved"]
    Resolve --> Rate["Pengguna memberi rating"]
    Rate --> End(["Selesai"])

    Tech -- Tolak --> Reject["assignment = rejected<br/>catat alasan"]
    Tech -- Lewat waktu --> Expire["assignment = expired"]

    Reject --> Reset["Tiket kembali waiting_assignment<br/>lepaskan teknisi"]
    Expire --> Reset

    Reset --> Next["Cari kandidat berikutnya<br/>kecualikan teknisi sebelumnya"]
    Next --> Found{"Ada kandidat?"}
    Found -- Ya --> Assign["Buat penugasan baru"]
    Assign --> Tech
    Found -- Tidak --> Queue["Tiket antre<br/>notifikasi admin"]
    Queue --> Scheduler["Scheduler retry berkala"]
    Scheduler --> Next
```

## 4. Activity Diagram — Chatbot

```mermaid
flowchart TD
    Start(["Pengguna membuka chatbot"]) --> New["Buat sesi + pesan pembuka"]
    New --> Input["Pengguna menulis pertanyaan"]
    Input --> Token["Tokenisasi & buang stopword"]
    Token --> Score["Hitung skor FAQ:<br/>kata kunci x4, judul x2, jawaban x1"]

    Score --> Match{"Skor &ge; 3?"}
    Match -- Tidak --> NoAnswer["Katakan tidak menemukan<br/>tawarkan buat tiket<br/>(tidak mengarang)"]
    Match -- Ya --> Answer["Tampilkan judul + jawaban FAQ<br/>deteksi kategori"]
    Answer --> Increment["Tambahkan views FAQ"]

    NoAnswer --> Decision{"Pengguna memilih?"}
    Increment --> Decision

    Decision -- "Masalah selesai" --> Resolved["Sesi = resolved"]
    Decision -- "Hubungi teknisi" --> Escalate["Sesi = escalated"]
    Decision -- "Buat tiket" --> Form["Form tiket terisi ringkasan"]
    Escalate --> Form
    Form --> Ticket["TicketService::create(source=chatbot)"]
    Ticket --> Assign["Auto-assignment"]
    Assign --> Done(["Sesi terhubung ke tiket"])
    Resolved --> Done
```

## 5. Activity Diagram — Chat Tiket

```mermaid
flowchart TD
    Start(["Buka detail tiket"]) --> Auth{"Policy: boleh melihat?"}
    Auth -- Tidak --> Deny(["403 Forbidden"])
    Auth -- Ya --> Load["Muat pesan & lampiran"]
    Load --> Live["Coba Reverb WebSocket"]
    Live --> Poll["Fallback polling /messages?after=last_id"]
    Poll --> Send["Kirim pesan / berkas"]
    Send --> Validate{"Validasi isi & tipe berkas"}
    Validate -- Tidak --> Error["Tampilkan error"]
    Error --> Send
    Validate -- Ya --> Store["Simpan ticket_message<br/>+ lampiran"]
    Store --> Broadcast["Broadcast ke lawan bicara"]
    Broadcast --> Notify["Notifikasi in-app"]
    Notify --> Mark["Tandai pesan lawan dibaca"]
    Mark --> Poll
```

## 6. ERD (Entity Relationship Diagram)

```mermaid
erDiagram
    USERS ||--o| TECHNICIANS : "profil teknisi"
    USERS ||--o{ TICKETS : "melaporkan"
    USERS ||--o{ HELPDESK_NOTIFICATIONS : "menerima"
    USERS ||--o{ CHATBOT_SESSIONS : "memiliki"
    USERS ||--o{ AUDIT_LOGS : "melakukan"
    USERS ||--o{ TICKET_RATINGS : "menilai"

    CATEGORIES ||--o{ TICKETS : "mengelompokkan"
    CATEGORIES ||--o{ KNOWLEDGE_ARTICLES : "memuat"
    CATEGORIES }o--o{ TECHNICIANS : "technician_categories"

    TECHNICIANS ||--o{ WORK_SCHEDULES : "jadwal"
    TECHNICIANS ||--o{ SCHEDULE_EXCEPTIONS : "cuti / istirahat"
    TECHNICIANS ||--|| TECHNICIAN_PRESENCE : "status online"
    TECHNICIANS ||--o{ TICKET_ASSIGNMENTS : "ditugaskan"
    TECHNICIANS ||--o{ TICKETS : "menangani"
    TECHNICIANS ||--o{ TICKET_RATINGS : "dinilai"

    TICKETS ||--o{ TICKET_ASSIGNMENTS : "riwayat penugasan"
    TICKETS ||--o{ TICKET_STATUS_HISTORIES : "riwayat status"
    TICKETS ||--o{ TICKET_MESSAGES : "percakapan"
    TICKETS ||--o| TICKET_RATINGS : "rating"
    TICKETS ||--o| CHATBOT_SESSIONS : "eskalasi"
    TICKETS ||--o{ HELPDESK_NOTIFICATIONS : "konteks"
    TICKETS ||--o{ ATTACHMENTS : "lampiran tiket"

    TICKET_MESSAGES ||--o{ ATTACHMENTS : "lampiran pesan"
    CHATBOT_SESSIONS ||--o{ CHATBOT_MESSAGES : "percakapan bot"
    CHATBOT_MESSAGES }o--o| KNOWLEDGE_ARTICLES : "sumber FAQ"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string role "admin|technician|user"
        string phone
        string avatar
        boolean is_active
        timestamp last_login_at
    }
    TECHNICIANS {
        bigint id PK
        bigint user_id FK,UK
        string employee_code UK
        string specialization
        tinyint max_active_tickets
        string availability
        timestamp last_assigned_at
        int total_completed
    }
    TICKETS {
        bigint id PK
        string ticket_number UK
        bigint user_id FK
        bigint category_id FK
        bigint assigned_technician_id FK
        string subject
        longtext description
        string priority
        tinyint priority_weight
        string status
        string source
        timestamp assignment_expires_at
        timestamp first_response_at
        timestamp resolved_at
        timestamp closed_at
        timestamp cancelled_at
        text cancel_reason
        tinyint reopened_count
    }
    TICKET_ASSIGNMENTS {
        bigint id PK
        bigint ticket_id FK
        bigint technician_id FK
        bigint assigned_by FK
        string method "auto|manual|reopen"
        string status
        text reason
        smallint sequence
        timestamp assigned_at
        timestamp responded_at
        timestamp expires_at
        bigint active_ticket_id FK,UK
    }
    TICKET_MESSAGES {
        bigint id PK
        bigint ticket_id FK
        bigint sender_id FK
        string type "text|image|file|system"
        text body
        timestamp read_at
    }
    ATTACHMENTS {
        bigint id PK
        string attachable_type
        bigint attachable_id
        bigint uploaded_by FK
        string path
        string original_name
        string mime_type
        bigint size
    }
    CHATBOT_SESSIONS {
        bigint id PK
        bigint user_id FK
        bigint ticket_id FK
        bigint category_id FK
        string status
        longtext summary
    }
    CHATBOT_MESSAGES {
        bigint id PK
        bigint chatbot_session_id FK
        string role "user|bot"
        longtext content
        bigint matched_article_id FK
    }
    KNOWLEDGE_ARTICLES {
        bigint id PK
        bigint category_id FK
        string title
        text question
        longtext answer
        text keywords
        boolean is_active
        int views
    }
    WORK_SCHEDULES {
        bigint id PK
        bigint technician_id FK
        tinyint day_of_week
        string shift
        time start_time
        time end_time
        time break_start
        time break_end
        boolean is_active
    }
    SCHEDULE_EXCEPTIONS {
        bigint id PK
        bigint technician_id FK
        string type "holiday|leave|sick|break"
        date start_date
        date end_date
        time start_time
        time end_time
        text reason
    }
    TECHNICIAN_PRESENCE {
        bigint id PK
        bigint technician_id FK,UK
        string status "ready|busy|offline"
        boolean is_online
        timestamp last_seen_at
        string ip_address
    }
    HELPDESK_NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        bigint ticket_id FK
        string type
        string title
        text message
        string url
        json data
        boolean is_read
        timestamp read_at
    }
    TICKET_RATINGS {
        bigint id PK
        bigint ticket_id FK,UK
        bigint user_id FK
        bigint technician_id FK
        tinyint rating
        text review
    }
    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        string action
        text description
        string auditable_type
        bigint auditable_id
        json properties
        string ip_address
        string user_agent
    }
```

> Catatan: `HELPDESK_NOTIFICATIONS` dipetakan ke tabel fisik `notifications` agar tidak bertabrakan dengan tabel notifikasi bawaan Laravel.
