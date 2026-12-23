<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\KnowledgeArticle;
use App\Services\ChatbotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesHelpdeskFixtures;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    use CreatesHelpdeskFixtures, RefreshDatabase;

    private function article(Category $category): KnowledgeArticle
    {
        return KnowledgeArticle::create([
            'category_id' => $category->id,
            'title' => 'Tidak bisa login ke aplikasi',
            'question' => 'Mengapa saya tidak bisa login?',
            'answer' => 'Pastikan email dan password benar, lalu reset password jika lupa.',
            'keywords' => 'login, password, akun, terkunci',
            'is_active' => true,
        ]);
    }

    public function test_chatbot_answers_from_matching_faq_article(): void
    {
        $category = $this->makeCategory(['name' => 'Akun & Login']);
        $article = $this->article($category);
        $session = app(ChatbotService::class)->startSession($this->makeUser());

        $reply = app(ChatbotService::class)->ask($session, 'saya tidak bisa login, password selalu ditolak');

        $this->assertSame($article->id, $reply->matched_article_id);
        $this->assertStringContainsString('Tidak bisa login ke aplikasi', $reply->content);
        $this->assertStringContainsString('reset password', $reply->content);
        $this->assertSame($category->id, $session->fresh()->category_id);
        $this->assertSame(1, $article->fresh()->views);
    }

    public function test_chatbot_does_not_invent_an_answer_when_no_faq_matches(): void
    {
        $category = $this->makeCategory(['name' => 'Hardware']);
        $this->article($category);
        $session = app(ChatbotService::class)->startSession($this->makeUser());

        $reply = app(ChatbotService::class)->ask($session, 'warna lampu ruang server seharusnya apa');

        $this->assertNull($reply->matched_article_id);
        $this->assertStringContainsString('tidak akan mengarang jawaban', $reply->content);
        $this->assertStringContainsString('Hubungi Teknisi', $reply->content);
    }

    public function test_escalation_command_marks_session_and_allows_ticket_creation(): void
    {
        $this->makeCategory(['name' => 'Akun & Login']);
        $session = app(ChatbotService::class)->startSession($this->makeUser());

        $reply = app(ChatbotService::class)->ask($session, '__escalate__');

        $this->assertSame('escalated', $session->fresh()->status);
        $this->assertStringContainsString('Buat Tiket', $reply->content);
        $this->assertNull($session->fresh()->ticket_id);
    }

    public function test_resolve_command_marks_session_resolved(): void
    {
        $this->makeCategory(['name' => 'Akun & Login']);
        $session = app(ChatbotService::class)->startSession($this->makeUser());

        app(ChatbotService::class)->ask($session, 'sudah beres, terima kasih');

        $reply = app(ChatbotService::class)->ask($session, '__resolve__');

        $this->assertSame('resolved', $session->fresh()->status);
        $this->assertNotNull($session->fresh()->summary);
        $this->assertStringContainsString('ditandai selesai', $reply->content);
    }

    public function test_ticket_can_be_created_from_a_chatbot_session(): void
    {
        $category = $this->makeCategory(['name' => 'Akun & Login']);
        $article = $this->article($category);
        $user = $this->makeUser();
        $chatbot = app(ChatbotService::class);

        $session = $chatbot->startSession($user);
        $chatbot->ask($session, 'tidak bisa login ke email kantor');

        $ticket = $chatbot->createTicket($session, $user, 'Tidak bisa login', 'Sudah coba reset password tetapi gagal.', $category->id);

        $this->assertSame($user->id, $ticket->user_id);
        $this->assertSame('chatbot', $ticket->source);
        $this->assertSame($ticket->id, $session->fresh()->ticket_id);
        $this->assertSame('escalated', $session->fresh()->status);
        $this->assertDatabaseHas('chatbot_messages', [
            'chatbot_session_id' => $session->id,
            'role' => 'bot',
            'matched_article_id' => $article->id,
        ]);
        $this->assertStringContainsString($ticket->ticket_number, $session->messages()->reorder()->latest('id')->first()->content);
    }

    public function test_chatbot_offers_follow_up_suggestions_after_an_faq_answer(): void
    {
        $category = $this->makeCategory(['name' => 'Akun & Login']);
        $this->article($category);
        $session = app(ChatbotService::class)->startSession($this->makeUser());

        app(ChatbotService::class)->ask($session, 'saya tidak bisa login, password selalu ditolak');

        $suggestions = app(ChatbotService::class)->suggestions($session->fresh());
        $labels = array_column($suggestions, 'label');
        $texts = array_column($suggestions, 'text');

        $this->assertContains('Belum berhasil', $labels);
        $this->assertContains('__escalate__', $texts);
    }

    public function test_chatbot_message_endpoint_rejects_another_users_session(): void
    {
        $this->makeCategory(['name' => 'Akun & Login']);
        $owner = $this->makeUser();
        $intruder = $this->makeUser();
        $session = app(ChatbotService::class)->startSession($owner);

        $this->actingAs($intruder)
            ->postJson(route('user.chatbot.message', $session), ['message' => 'halo'])
            ->assertForbidden();
    }

    public function test_chatbot_message_endpoint_returns_bot_reply(): void
    {
        $category = $this->makeCategory(['name' => 'Akun & Login']);
        $this->article($category);
        $user = $this->makeUser();
        $session = app(ChatbotService::class)->startSession($user);

        $this->actingAs($user)
            ->postJson(route('user.chatbot.message', $session), ['message' => 'password saya terkunci'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status', 'active')
            ->assertJsonPath('can_create_ticket', true)
            ->assertJsonPath('suggestions.0.label', 'Belum berhasil');
    }
}
