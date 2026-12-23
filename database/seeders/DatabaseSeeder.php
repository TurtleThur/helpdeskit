<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\ChatbotSession;
use App\Models\HelpdeskNotification;
use App\Models\KnowledgeArticle;
use App\Models\Technician;
use App\Models\Ticket;
use App\Models\TicketAssignment;
use App\Models\TicketMessage;
use App\Models\TicketRating;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Support\AssignmentStatus;
use App\Support\Priority;
use App\Support\TicketStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password123');

        $admin = User::updateOrCreate(['email' => 'admin@helpdesk.test'], [
            'name' => 'Admin Helpdesk',
            'password' => $password,
            'role' => 'admin',
            'phone' => '081200000001',
            'is_active' => true,
        ]);

        $technicianUsers = collect([
            ['name' => 'Andi Pratama', 'email' => 'andi@helpdesk.test', 'code' => 'TK-001', 'max' => 3, 'spec' => 'Jaringan & Hardware', 'shift' => 'shift1'],
            ['name' => 'Rina Wijaya', 'email' => 'rina@helpdesk.test', 'code' => 'TK-002', 'max' => 3, 'spec' => 'Software & Akun', 'shift' => 'shift2'],
            ['name' => 'Dedi Kurniawan', 'email' => 'dedi@helpdesk.test', 'code' => 'TK-003', 'max' => 3, 'spec' => 'Printer & Jaringan', 'shift' => 'shift3'],
        ])->map(function ($row, $index) use ($password) {
            $user = User::updateOrCreate(['email' => $row['email']], [
                'name' => $row['name'],
                'password' => $password,
                'role' => 'technician',
                'phone' => '08120000001'.($index + 2),
                'is_active' => true,
            ]);

            $technician = Technician::updateOrCreate(['user_id' => $user->id], [
                'employee_code' => $row['code'],
                'specialization' => $row['spec'],
                'max_active_tickets' => $row['max'],
            ]);

            WorkSchedule::where('technician_id', $technician->id)->delete();
            foreach (range(0, 6) as $day) {
                WorkSchedule::create([
                    'technician_id' => $technician->id,
                    'day_of_week' => $day,
                    'shift' => $row['shift'],
                    'start_time' => config('helpdesk.shifts.'.$row['shift'].'.start'),
                    'end_time' => config('helpdesk.shifts.'.$row['shift'].'.end'),
                    'is_active' => true,
                ]);
            }

            return $technician;
        });

        $categories = collect([
            ['Jaringan & Internet', 'bi-wifi', 'primary', 'Gangguan koneksi, WiFi, VPN, dan jaringan kantor.'],
            ['Hardware', 'bi-pc-display', 'success', 'Kerusakan komputer, laptop, dan perangkat keras.'],
            ['Software & Aplikasi', 'bi-window-stack', 'info', 'Instalasi aplikasi, error sistem operasi, dan lisensi.'],
            ['Akun & Login', 'bi-person-lock', 'warning', 'Reset password, akun terkunci, dan hak akses.'],
            ['Printer & Periferal', 'bi-printer', 'danger', 'Printer tidak mencetak, scanner, dan perangkat tambahan.'],
        ])->map(fn ($row) => Category::updateOrCreate(['name' => $row[0]], [
            'slug' => Str::slug($row[0]),
            'icon' => $row[1],
            'color' => $row[2],
            'description' => $row[3],
            'sla_hours' => 24,
            'is_active' => true,
        ]))->keyBy('name');

        $skills = [
            0 => ['Jaringan & Internet', 'Hardware'],
            1 => ['Software & Aplikasi', 'Akun & Login'],
            2 => ['Printer & Periferal', 'Jaringan & Internet', 'Hardware'],
        ];

        foreach ($technicianUsers->values() as $index => $technician) {
            $ids = collect($skills[$index])->map(fn ($name) => $categories[$name]->id)->all();
            $technician->categories()->sync($ids);
        }

        $articles = [
            ['Akun & Login', 'Tidak bisa login ke aplikasi', 'Mengapa saya tidak bisa login?', "1. Pastikan email dan password benar (perhatikan huruf besar/kecil).\n2. Coba gunakan fitur lupa password jika tersedia.\n3. Pastikan Caps Lock tidak aktif.\n4. Jika akun terkunci karena salah password berulang, hubungi administrator untuk membuka blokir.\n5. Jika masih gagal, buat tiket kategori Akun & Login.", 'login, password, akun, terkunci, tidak bisa masuk, lupa password'],
            ['Jaringan & Internet', 'WiFi terhubung tetapi tidak ada internet', 'WiFi terhubung tetapi internet tidak jalan', "1. Putuskan lalu sambungkan ulang WiFi.\n2. Lupakan jaringan lalu sambungkan kembali.\n3. Pastikan perangkat lain di jaringan yang sama juga bermasalah.\n4. Restart router/access point jika Anda memiliki akses.\n5. Jika jaringan kantor, hubungi teknisi karena gangguan mungkin pada uplink.", 'wifi, internet, jaringan, lambat, putus, koneksi'],
            ['Hardware', 'Komputer menyala tetapi layar hitam', 'Monitor tidak menampilkan gambar', "1. Periksa kabel daya monitor dan kabel video (HDMI/VGA/DisplayPort).\n2. Pastikan monitor dalam keadaan hidup dan input yang dipilih benar.\n3. Coba tekan tombol power CPU, dengarkan kipas berputar.\n4. Jika ada suara beep, catat polanya.\n5. Jika tetap gelap, buat tiket kategori Hardware untuk pemeriksaan teknisi.", 'monitor, layar, hitam, komputer, cpu, tidak menyala'],
            ['Printer & Periferal', 'Printer tidak mencetak', 'Printer antre tetapi tidak mengeluarkan kertas', "1. Pastikan printer menyala dan terhubung (USB/jaringan).\n2. Periksa tinta/toner dan kertas.\n3. Buka antrean cetak lalu hapus dokumen yang macet.\n4. Restart layanan Print Spooler (Windows) atau printer.\n5. Coba cetak halaman uji. Jika tetap gagal, buat tiket kategori Printer.", 'printer, cetak, kertas, macet, tinta, scanner'],
            ['Software & Aplikasi', 'Aplikasi tidak bisa dibuka atau error', 'Aplikasi crash saat dibuka', "1. Tutup aplikasi lalu buka kembali.\n2. Restart komputer.\n3. Periksa pembaruan aplikasi.\n4. Catat pesan error yang muncul.\n5. Jika error berulang, buat tiket kategori Software dengan menyertakan tangkapan layar.", 'aplikasi, error, crash, install, software, tidak bisa dibuka'],
            ['Jaringan & Internet', 'VPN tidak dapat terhubung', 'Koneksi VPN gagal', "1. Pastikan internet dasar berfungsi.\n2. Periksa kembali alamat server dan kredensial VPN.\n3. Restart aplikasi VPN.\n4. Coba jaringan lain untuk memastikan bukan blokir jaringan.\n5. Jika masih gagal, buat tiket kategori Jaringan.", 'vpn, remote, koneksi, server, gagal'],
            ['Akun & Login', 'Reset password akun kantor', 'Cara reset password', "1. Buka halaman login lalu pilih lupa password.\n2. Masukkan email kantor Anda.\n3. Ikuti tautan reset yang dikirim ke email.\n4. Buat password minimal 8 karakter berisi huruf dan angka.\n5. Jika email pemulihan tidak diterima, hubungi administrator.", 'reset, password, lupa, email, akun'],
            ['Hardware', 'Laptop lambat dan panas', 'Laptop sangat lambat', "1. Tutup aplikasi yang tidak digunakan melalui Task Manager.\n2. Pastikan ventilasi tidak tertutup dan bersihkan debu.\n3. Periksa penggunaan disk/RAM di Task Manager.\n4. Restart perangkat.\n5. Jika tetap lambat, buat tiket Hardware untuk pemeriksaan dan upgrade.", 'laptop, lambat, panas, lemot, ram, disk'],
        ];

        foreach ($articles as $row) {
            KnowledgeArticle::updateOrCreate(['title' => $row[1]], [
                'category_id' => $categories[$row[0]]->id,
                'question' => $row[2],
                'answer' => $row[3],
                'keywords' => $row[4],
                'is_active' => true,
            ]);
        }

        $budi = User::updateOrCreate(['email' => 'budi@helpdesk.test'], [
            'name' => 'Budi Santoso',
            'password' => $password,
            'role' => 'user',
            'phone' => '081300000001',
            'is_active' => true,
        ]);

        $siti = User::updateOrCreate(['email' => 'siti@helpdesk.test'], [
            'name' => 'Siti Aminah',
            'password' => $password,
            'role' => 'user',
            'phone' => '081300000002',
            'is_active' => true,
        ]);

        $andi = $technicianUsers[0];
        $rina = $technicianUsers[1];
        $dedi = $technicianUsers[2];

        Ticket::whereIn('user_id', [$budi->id, $siti->id])->delete();

        $resolved = $this->createTicket($budi, $categories['Printer & Periferal'], 'Printer ruang finance tidak mencetak', 'Printer HP LaserJet di ruang finance berkedip merah dan tidak mengeluarkan kertas meskipun antrean ada.', 'high', TicketStatus::RESOLVED, $andi, 3);
        DB::table('tickets')->where('id', $resolved->id)->update(['created_at' => now()->subDays(3), 'updated_at' => now()->subDays(3)]);
        $resolved->update(['first_response_at' => now()->subDays(3)->addMinutes(12), 'resolved_at' => now()->subDays(2)]);
        $resolved->refresh();
        $this->seedConversation($resolved, [
            [$budi, 'Selamat pagi, printer di ruang finance tidak mau mencetak. Lampu merah berkedip.'],
            [$andi->user, 'Baik Pak Budi, saya cek. Apakah ada pesan di layar printer?'],
            [$budi, 'Ada tulisan paper jam.'],
            [$andi->user, 'Sudah saya bersihkan sisa kertas di tray belakang dan printer kembali normal. Silakan coba cetak lagi.'],
            [$budi, 'Sudah bisa. Terima kasih!'],
        ]);
        TicketRating::create(['ticket_id' => $resolved->id, 'user_id' => $budi->id, 'technician_id' => $andi->id, 'rating' => 5, 'review' => 'Cepat dan jelas penjelasannya.']);

        $progress = $this->createTicket($budi, $categories['Jaringan & Internet'], 'WiFi lantai 2 sering terputus', 'Koneksi WiFi di lantai 2 terputus setiap 10 menit sejak pagi. Perangkat lain juga mengalami hal yang sama.', 'urgent', TicketStatus::IN_PROGRESS, $andi, 1);
        DB::table('tickets')->where('id', $progress->id)->update(['created_at' => now()->subHours(2), 'updated_at' => now()->subHours(2)]);
        $progress->update(['first_response_at' => now()->subHours(1)]);
        $progress->refresh();
        $this->seedConversation($progress, [
            [$budi, 'WiFi lantai 2 putus nyambung terus sejak pagi.'],
            [$andi->user, 'Saya sedang memeriksa access point lantai 2. Mohon tunggu sekitar 15 menit.'],
        ]);

        $waiting = $this->createTicket($siti, $categories['Software & Aplikasi'], 'Aplikasi absensi error saat submit', 'Muncul pesan "server timeout" ketika menyimpan absensi. Sudah dicoba tiga kali.', 'medium', TicketStatus::WAITING_ASSIGNMENT, null, 0);
        DB::table('tickets')->where('id', $waiting->id)->update(['created_at' => now()->subMinutes(40), 'updated_at' => now()->subMinutes(40)]);
        $waiting->refresh();

        $waitingConfirm = $this->createTicket($siti, $categories['Akun & Login'], 'Akun email terkunci', 'Email kantor tidak bisa dibuka, muncul pesan akun terkunci setelah beberapa kali salah password.', 'high', TicketStatus::ASSIGNED, $andi, 1);

        $closed = $this->createTicket($siti, $categories['Hardware'], 'Laptop lemot setelah update', 'Laptop kantor terasa sangat lambat sejak pembaruan sistem kemarin.', 'low', TicketStatus::CLOSED, $rina, 2);
        DB::table('tickets')->where('id', $closed->id)->update(['created_at' => now()->subDays(7), 'updated_at' => now()->subDays(7)]);
        $closed->update(['first_response_at' => now()->subDays(7)->addMinutes(30), 'resolved_at' => now()->subDays(6), 'closed_at' => now()->subDays(6)]);
        $closed->refresh();
        TicketRating::create(['ticket_id' => $closed->id, 'user_id' => $siti->id, 'technician_id' => $rina->id, 'rating' => 4, 'review' => 'Penjelasan baik, waktu penanganan cukup lama.']);

        HelpdeskNotification::whereIn('user_id', [$budi->id, $siti->id])->delete();
        HelpdeskNotification::create([
            'user_id' => $budi->id,
            'ticket_id' => $progress->id,
            'type' => 'ticket_status',
            'title' => 'Tiket sedang diproses',
            'message' => 'Teknisi Andi Pratama sedang menangani tiket '.$progress->ticket_number.'.',
            'url' => route('user.tickets.show', $progress),
            'is_read' => false,
        ]);
        HelpdeskNotification::create([
            'user_id' => $siti->id,
            'ticket_id' => $closed->id,
            'type' => 'ticket_resolved',
            'title' => 'Tiket telah selesai',
            'message' => 'Tiket '.$closed->ticket_number.' telah diselesaikan. Berikan rating Anda.',
            'url' => route('user.tickets.show', $closed),
            'is_read' => false,
        ]);

        $chatbotSession = ChatbotSession::create([
            'user_id' => $budi->id,
            'status' => 'active',
            'category_id' => $categories['Jaringan & Internet']->id,
        ]);
        $chatbotSession->messages()->create(['role' => 'user', 'content' => 'WiFi saya terhubung tapi tidak ada internet']);
        $chatbotSession->messages()->create([
            'role' => 'bot',
            'content' => 'Saya menemukan panduan untuk kategori Jaringan & Internet. Silakan restart koneksi WiFi dan pastikan perangkat lain juga bermasalah. Apakah masalah Anda berhasil diselesaikan?',
            'matched_article_id' => KnowledgeArticle::where('title', 'WiFi terhubung tetapi tidak ada internet')->value('id'),
        ]);

        foreach ([
            ['auth.login', 'Admin Helpdesk masuk ke sistem.'],
            ['ticket.created', 'Budi Santoso membuat tiket printer.'],
            ['assignment.accepted', 'Andi Pratama menerima tiket printer.'],
            ['ticket.status', 'Tiket printer diselesaikan.'],
        ] as $i => $log) {
            $entry = AuditLog::create([
                'user_id' => $admin->id,
                'action' => $log[0],
                'description' => $log[1],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Seeder',
            ]);
            DB::table('audit_logs')->where('id', $entry->id)->update(['created_at' => now()->subMinutes(30 - $i * 5)]);
        }

        $this->command->info('Seeder selesai. Akun demo: admin@helpdesk.test / andi@helpdesk.test / budi@helpdesk.test (password123).');
    }

    private function createTicket(User $user, Category $category, string $subject, string $description, string $priority, string $status, ?Technician $technician, int $sequence): Ticket
    {
        $ticket = Ticket::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'assigned_technician_id' => $technician?->id,
            'subject' => $subject,
            'description' => $description,
            'priority' => $priority,
            'priority_weight' => Priority::weight($priority),
            'status' => $status,
            'source' => 'web',
            'last_status_change_at' => now(),
        ]);

        $createdAt = now()->subHours(5);
        DB::table('tickets')->where('id', $ticket->id)->update(['created_at' => $createdAt, 'updated_at' => $createdAt]);
        $ticket->refresh();

        $history = $ticket->statusHistories()->create([
            'from_status' => null,
            'to_status' => TicketStatus::WAITING_ASSIGNMENT,
            'changed_by' => $user->id,
            'note' => 'Tiket dibuat melalui form web.',
        ]);
        DB::table('ticket_status_histories')->where('id', $history->id)->update(['created_at' => $createdAt, 'updated_at' => $createdAt]);

        if ($technician) {
            $assignment = TicketAssignment::create([
                'ticket_id' => $ticket->id,
                'technician_id' => $technician->id,
                'method' => 'auto',
                'status' => AssignmentStatus::ACCEPTED,
                'sequence' => $sequence,
                'assigned_at' => $ticket->created_at->copy()->addMinutes(5),
                'responded_at' => $ticket->created_at->copy()->addMinutes(6),
                'active_ticket_id' => in_array($status, [TicketStatus::RESOLVED, TicketStatus::CLOSED], true) ? null : $ticket->id,
            ]);

            $ticket->statusHistories()->create([
                'from_status' => TicketStatus::WAITING_ASSIGNMENT,
                'to_status' => TicketStatus::ASSIGNED,
                'changed_by' => null,
                'note' => 'Penugasan otomatis kepada '.$technician->user->name.'.',
            ]);

            if (in_array($status, [TicketStatus::RESOLVED, TicketStatus::CLOSED], true)) {
                $assignment->update(['status' => AssignmentStatus::COMPLETED, 'responded_at' => $ticket->created_at->copy()->addMinutes(6)]);
            }
        }

        return $ticket;
    }

    private function seedConversation(Ticket $ticket, array $messages): void
    {
        $time = $ticket->created_at->copy()->addMinutes(10);
        foreach ($messages as $message) {
            $created = TicketMessage::create([
                'ticket_id' => $ticket->id,
                'sender_id' => $message[0]->id,
                'type' => 'text',
                'body' => $message[1],
                'read_at' => $time,
            ]);
            DB::table('ticket_messages')->where('id', $created->id)->update(['created_at' => $time, 'updated_at' => $time]);
            $time->addMinutes(4);
        }
    }
}
