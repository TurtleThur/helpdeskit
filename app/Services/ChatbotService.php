<?php

namespace App\Services;

use App\Models\Category;
use App\Models\ChatbotMessage;
use App\Models\ChatbotSession;
use App\Models\KnowledgeArticle;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ChatbotService
{
    private const STOPWORDS = [
        'yang', 'dan', 'di', 'ke', 'dari', 'ini', 'itu', 'saya', 'aku', 'kami', 'kita', 'anda',
        'tidak', 'tidak', 'ada', 'adalah', 'untuk', 'dengan', 'pada', 'bisa', 'dapat', 'apakah',
        'bagaimana', 'cara', 'mohon', 'tolong', 'bantu', 'masalah', 'kenapa', 'mengapa', 'sudah',
        'belum', 'nya', 'atau', 'juga', 'akan', 'sedang', 'kalau', 'jika', 'the', 'dan',
    ];

    public function __construct(private TicketService $tickets) {}

    public function startSession(User $user): ChatbotSession
    {
        $session = ChatbotSession::create([
            'user_id' => $user->id,
            'status' => 'active',
        ]);

        $session->messages()->create([
            'role' => 'bot',
            'content' => "Halo {$user->name}! Saya Asisten Helpdesk. Ceritakan kendala Anda (misalnya: tidak bisa login, printer tidak mencetak, WiFi terputus). Saya akan mencari solusi dari knowledge base. Jika belum selesai, saya bantu buatkan tiket ke teknisi.",
        ]);

        return $session;
    }

    private const SLANG = [
        'gk' => 'tidak', 'ga' => 'tidak', 'gak' => 'tidak', 'nggak' => 'tidak', 'enggak' => 'tidak', 'ndak' => 'tidak',
        'gabisa' => 'tidak bisa', 'gbs' => 'tidak bisa', 'gamau' => 'tidak mau', 'udah' => 'sudah', 'udh' => 'sudah',
        'blm' => 'belum', 'konek' => 'koneksi', 'inet' => 'internet', 'leptop' => 'laptop', 'lelet' => 'lambat',
        'lemot' => 'lambat lemot', 'ngeprint' => 'cetak printer', 'print' => 'cetak printer', 'pw' => 'password', 'sandi' => 'password',
    ];

    private const FOLLOW_UPS = [
        'jaringan' => 'Apakah perangkat lain di dekat Anda juga bermasalah, atau hanya perangkat Anda?',
        'printer' => 'Apakah ada lampu yang berkedip atau pesan di layar printer?',
        'hardware' => 'Perangkat apa yang bermasalah, dan sejak kapan? Apakah ada bunyi atau lampu yang tidak biasa?',
        'software' => 'Aplikasi apa yang bermasalah, dan apa bunyi pesan errornya?',
        'akun' => 'Akun atau aplikasi mana yang tidak bisa diakses, dan pesan apa yang muncul?',
    ];

    public function ask(ChatbotSession $session, string $text): ChatbotMessage
    {
        $command = in_array($text, ['__resolve__', '__escalate__'], true) ? $text : null;
        $session->messages()->create(['role' => 'user', 'content' => match ($command) {
            '__resolve__' => 'Masalah saya sudah selesai',
            '__escalate__' => 'Saya ingin menghubungi teknisi',
            default => $text,
        }]);

        if ($command === '__resolve__') {
            $session->update(['status' => 'resolved', 'guide_article_id' => null, 'summary' => $this->buildSummary($session)]);

            return $this->bot($session, 'Senang mendengar masalah Anda sudah selesai. Percakapan ditandai selesai. Jika kendala muncul lagi, Anda dapat membuka sesi chatbot baru atau membuat tiket.');
        }

        if ($command === '__escalate__') {
            $session->update(['status' => 'escalated', 'summary' => $this->buildSummary($session)]);

            return $this->bot($session, 'Baik, mari hubungkan Anda dengan teknisi. Klik tombol "Buat Tiket dari Percakapan" di bawah. Tiket akan otomatis diteruskan ke teknisi yang sesuai.');
        }

        $normalized = $this->normalize($text);
        $smallTalk = $this->smallTalk($session, $normalized);
        $stillFailing = $session->guide_article_id && preg_match('/\b(belum|gagal|masih|tidak berhasil|tetap|sama saja)\b/', $normalized);
        $article = $smallTalk || $stillFailing ? null : $this->findBestArticle($normalized);

        $category = $smallTalk ? null : $this->detectCategory($normalized, $article);
        if ($category) {
            $session->update(['category_id' => $category->id]);
            $session->setRelation('category', $category);
        }

        if ($article) {
            $article->increment('views');
        }

        if ($this->aiEnabled() && ($reply = $this->askAi($session, $article))) {
            if ($article) {
                $session->update(['guide_article_id' => $article->id, 'guide_step' => 1]);
            }

            return $this->bot($session, $reply, $article);
        }

        // Jalur cadangan tanpa API (atau saat API gagal).
        if ($smallTalk) {
            return $this->bot($session, $smallTalk);
        }
        if ($stillFailing) {
            return $this->bot($session, $this->nextStep($session));
        }
        if ($article) {
            $session->update(['guide_article_id' => $article->id, 'guide_step' => 1]);
            $steps = $this->steps($article);

            return $this->bot($session, "Oke, kita coba selesaikan bersama ya.\n\n**{$article->title}**\n\n"
                .'Langkah 1 dari '.count($steps).': '.$steps[0]
                ."\n\nSilakan dicoba dulu, lalu kabari saya hasilnya.", $article);
        }
        if ($session->guide_article_id) {
            return $this->bot($session, 'Terima kasih informasinya. Apakah langkah tadi sudah membantu? Pilih "Belum berhasil" untuk lanjut ke langkah berikutnya, atau "Hubungi teknisi".');
        }

        $followUp = $this->followUp($session->category);

        return $this->bot($session, 'Saya belum menemukan solusi yang yakin di knowledge base, jadi saya tidak akan mengarang jawaban. '
            .($followUp ?? 'Boleh ceritakan perangkat yang dipakai dan pesan error yang muncul?')
            ."\n\nAnda juga bisa menekan tombol **Hubungi Teknisi** untuk membuat tiket.");
    }

    private function bot(ChatbotSession $session, string $content, ?KnowledgeArticle $article = null): ChatbotMessage
    {
        return $session->messages()->create(['role' => 'bot', 'content' => $content, 'matched_article_id' => $article?->id]);
    }

    private function normalize(string $text): string
    {
        $words = preg_split('/[^a-z0-9]+/', Str::lower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return implode(' ', array_map(fn ($word) => self::SLANG[$word] ?? $word, $words));
    }

    private function smallTalk(ChatbotSession $session, string $text): ?string
    {
        $pick = fn (array $options) => $options[$session->messages()->count() % count($options)];
        $name = Str::before($session->user->name, ' ');
        $filler = '(?: (?:kak|min|bang|mas|mbak|pak|bu|bot|admin|ya|yah|dong|banyak|semua))*';

        if (preg_match('/^(halo|hallo|helo|hai|hay|hi|hello|pagi|siang|sore|malam|permisi|assalamualaikum|selamat (pagi|siang|sore|malam))'.$filler.'$/', $text)) {
            return $pick([
                "Halo {$name}! Ada kendala apa hari ini?",
                "Hai {$name}, senang bisa bantu. Perangkat atau aplikasi apa yang bermasalah?",
                'Halo! Ceritakan saja dengan santai, apa yang sedang terganggu?',
            ]);
        }
        if (preg_match('/\b(apa kabar|gimana kabar)/', $text)) {
            return 'Baik, terima kasih sudah bertanya! Kalau Anda, ada kendala IT yang bisa saya bantu?';
        }
        if (preg_match('/\b(siapa (kamu|anda)|kamu siapa|bisa apa|bantu apa)\b/', $text)) {
            return 'Saya Asisten Helpdesk. Saya bisa memandu troubleshooting jaringan, akun, printer, komputer, dan aplikasi, lalu membuatkan tiket jika perlu. Mulai dari mana?';
        }
        if (preg_match('/^(?:(?:sudah|berhasil|beres|bisa|aman|oke|ok|terima kasih|makasih|thanks|thank you)(?: |$))+'.$filler.'$/', $text)) {
            return $pick([
                'Sama-sama! Kalau masalahnya sudah beres, pilih "Masalah sudah selesai" ya. Ada hal lain?',
                'Dengan senang hati. Masih ada kendala lain yang ingin ditanyakan?',
            ]);
        }

        return null;
    }

    /** @return array<int, string> */
    private function steps(KnowledgeArticle $article): array
    {
        $parts = preg_split('/^\s*\d+[.)]\s*/m', $article->answer, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_filter(array_map('trim', $parts))) ?: [$article->answer];
    }

    private function nextStep(ChatbotSession $session): string
    {
        $article = KnowledgeArticle::find($session->guide_article_id);
        $steps = $article ? $this->steps($article) : [];
        $step = $session->guide_step;

        if ($step >= count($steps)) {
            return 'Semua langkah panduan sudah dicoba tetapi masalahnya belum selesai. Sebaiknya ditangani teknisi: tekan **Hubungi teknisi** lalu "Buat Tiket dari Percakapan".';
        }

        $session->update(['guide_step' => $step + 1]);

        return 'Baik, kita lanjut. Langkah '.($step + 1).' dari '.count($steps).': '.$steps[$step]."\n\nBagaimana hasilnya?";
    }

    private function followUp(?Category $category): ?string
    {
        $name = Str::lower((string) $category?->name);
        foreach (self::FOLLOW_UPS as $keyword => $question) {
            if (str_contains($name, $keyword)) {
                return $question;
            }
        }

        return null;
    }

    public function findBestArticle(string $query): ?KnowledgeArticle
    {
        $tokens = $this->tokens($query);
        if (! $tokens) {
            return null;
        }

        $best = null;
        $bestScore = 0;

        foreach (KnowledgeArticle::with('category')->where('is_active', true)->get() as $article) {
            $title = Str::lower($article->title.' '.$article->question);
            $keywords = Str::lower((string) $article->keywords);
            $answer = Str::lower($article->answer);

            $score = 0;
            foreach ($tokens as $token) {
                $score += substr_count($keywords, $token) * 4;
                $score += substr_count($title, $token) * 2;
                $score += substr_count($answer, $token);
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $article;
            }
        }

        return $bestScore >= 3 ? $best : null;
    }

    public function detectCategory(string $query, ?KnowledgeArticle $article = null): ?Category
    {
        if ($article?->category_id) {
            return $article->category;
        }

        $tokens = $this->tokens($query);
        $best = null;
        $bestScore = 0;

        foreach (Category::where('is_active', true)->get() as $category) {
            $haystack = Str::lower($category->name.' '.$category->description);
            $score = 0;
            foreach ($tokens as $token) {
                if (str_contains($haystack, $token)) {
                    $score += 2;
                }
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $category;
            }
        }

        return $bestScore >= 2 ? $best : null;
    }

    private function aiEnabled(): bool
    {
        return config('helpdesk.chatbot.mode') === 'api'
            && filled(config('helpdesk.chatbot.api_key'))
            && filled(config('helpdesk.chatbot.api_url'));
    }

    private function askAi(ChatbotSession $session, ?KnowledgeArticle $article): ?string
    {
        $context = KnowledgeArticle::where('is_active', true)
            ->when($article?->id ?? $session->guide_article_id, fn ($q, $id) => $q->where('id', $id))
            ->limit(8)
            ->get()
            ->map(fn ($a) => "Judul: {$a->title}\nQ: {$a->question}\nA: {$a->answer}")
            ->implode("\n\n");

        $system = 'Anda asisten helpdesk IT yang ramah. Jawab dalam Bahasa Indonesia yang natural, pahami bahasa sehari-hari, '
            .'balas sapaan dan obrolan ringan secara wajar, dan jangan mengulang kalimat yang sama. '
            .'Untuk masalah teknis, berikan satu atau dua langkah saja per balasan, lalu ajukan satu pertanyaan lanjutan sesuai konteks. '
            .'Solusi teknis hanya boleh berasal dari knowledge base berikut; jika tidak ada, katakan terus terang dan tawarkan tombol "Hubungi teknisi". '
            .'Jika masalah belum selesai setelah dicoba, arahkan membuat tiket. Jangan pernah meminta password atau kode OTP.'
            ."\n\nKNOWLEDGE BASE:\n".($context ?: '(kosong)');

        // Sertakan riwayat percakapan agar jawaban mengikuti konteks.
        $history = $session->messages()->reorder()->latest('id')->limit(12)->get()->reverse()
            ->map(fn (ChatbotMessage $m) => [
                'role' => $m->role === 'user' ? 'user' : 'assistant',
                'content' => $m->content,
            ])->values()->all();

        try {
            $response = Http::withToken((string) config('helpdesk.chatbot.api_key'))
                ->connectTimeout(5)
                ->timeout((int) config('helpdesk.chatbot.timeout', 20))
                ->post((string) config('helpdesk.chatbot.api_url'), [
                    'model' => config('helpdesk.chatbot.model'),
                    'temperature' => 0.6,
                    'messages' => [['role' => 'system', 'content' => $system], ...$history],
                ]);

            if ($response->successful()) {
                return trim((string) $response->json('choices.0.message.content')) ?: null;
            }

            Log::warning('Chatbot API gagal: '.$response->status());
        } catch (\Throwable $e) {
            Log::warning('Chatbot API error: '.$e->getMessage());
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function tokens(string $text): array
    {
        $text = Str::lower($text);
        $text = preg_replace('/[^a-z0-9\s]/', ' ', $text) ?? '';
        $words = preg_split('/\s+/', trim($text)) ?: [];

        $tokens = array_values(array_unique(array_filter($words, function ($w) {
            return strlen($w) >= 3 && ! in_array($w, self::STOPWORDS, true);
        })));

        return array_slice($tokens, 0, 20);
    }

    public function buildSummary(ChatbotSession $session): string
    {
        return $session->messages()->get()
            ->map(fn (ChatbotMessage $m) => ($m->role === 'user' ? 'User' : 'Bot').': '.$m->content)
            ->implode("\n");
    }

    /**
     * Pilihan balasan cepat yang ditampilkan setelah jawaban bot agar percakapan
     * tetap interaktif dan pengguna tidak perlu mengetik ulang.
     *
     * @return array<int, array{label: string, text: string}>
     */
    public function suggestions(ChatbotSession $session): array
    {
        $session->loadMissing(['ticket', 'category']);

        if (in_array($session->status, ['resolved', 'closed'], true)) {
            return [];
        }

        $escalate = ['label' => 'Hubungi teknisi', 'text' => '__escalate__'];

        if ($session->guide_article_id) {
            return [
                ['label' => 'Belum berhasil', 'text' => 'Langkah tadi belum berhasil'],
                ['label' => 'Masalah sudah selesai', 'text' => '__resolve__'],
                $escalate,
            ];
        }

        if ($session->category) {
            return [['label' => 'Jelaskan lebih detail', 'text' => 'Saya ingin menjelaskan kendala saya lebih detail'], $escalate];
        }

        return [
            ['label' => 'Tidak bisa login', 'text' => 'Saya tidak bisa login ke akun saya'],
            ['label' => 'WiFi terputus', 'text' => 'WiFi saya terputus dan tidak bisa terhubung'],
            ['label' => 'Printer tidak mencetak', 'text' => 'Printer saya tidak mau mencetak'],
            $escalate,
        ];
    }

    /** Keluhan pertama pengguna, melewati sapaan seperti "halo". */
    public function firstQuestion(ChatbotSession $session): string
    {
        return $session->messages()->where('role', 'user')->pluck('content')
            ->first(fn (string $content) => ! $this->smallTalk($session, $this->normalize($content)))
            ?? 'Kendala pengguna';
    }

    public function createTicket(ChatbotSession $session, User $user, ?string $subject = null, ?string $description = null, ?int $categoryId = null): Ticket
    {
        $session->loadMissing(['messages', 'category']);
        $firstQuestion = $this->firstQuestion($session);
        $summary = $this->buildSummary($session);

        $categoryId = $categoryId
            ?: $session->category_id
            ?: $this->detectCategory($summary)?->id
            ?: Category::where('is_active', true)->value('id');

        if (! $categoryId) {
            throw new \RuntimeException('Belum ada kategori aktif. Hubungi administrator.');
        }

        $ticket = $this->tickets->create($user, [
            'category_id' => $categoryId,
            'subject' => $subject ?: Str::limit('Bantuan: '.$firstQuestion, 170),
            'description' => $description ?: "Kendala yang dilaporkan melalui chatbot:\n\n".$summary,
            'priority' => 'medium',
        ], 'chatbot');

        $session->update([
            'ticket_id' => $ticket->id,
            'status' => 'escalated',
            'category_id' => $categoryId,
            'summary' => $summary,
        ]);

        $session->messages()->create([
            'role' => 'bot',
            'content' => "Tiket {$ticket->ticket_number} berhasil dibuat. Tim teknisi akan segera menindaklanjuti. Anda dapat memantau status dan berkomunikasi melalui halaman detail tiket.",
        ]);

        return $ticket;
    }
}
