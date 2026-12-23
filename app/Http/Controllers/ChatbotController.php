<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ChatbotSession;
use App\Services\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatbotController extends Controller
{
    public function __construct(private ChatbotService $chatbot) {}

    public function index(Request $request): View
    {
        $sessions = $request->user()->chatbotSessions()
            ->with(['ticket', 'category'])
            ->latest()
            ->paginate(10);

        return view('chatbot.index', compact('sessions'));
    }

    public function start(Request $request): RedirectResponse
    {
        $session = $this->chatbot->startSession($request->user());

        return redirect()->route('user.chatbot.show', $session);
    }

    public function show(Request $request, ChatbotSession $session): View
    {
        abort_unless((int) $session->user_id === (int) $request->user()->id, 403);

        $session->load(['messages.article', 'ticket', 'category']);

        return view('chatbot.show', [
            'session' => $session,
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'suggestions' => $this->chatbot->suggestions($session),
        ]);
    }

    public function message(Request $request, ChatbotSession $session): JsonResponse
    {
        abort_unless((int) $session->user_id === (int) $request->user()->id, 403);

        $data = $request->validate(['message' => ['required', 'string', 'max:2000']]);
        $bot = $this->chatbot->ask($session, $data['message']);
        $session->refresh()->load('category');
        $bot->loadMissing('article');

        return response()->json([
            'ok' => true,
            'reply' => $bot->content,
            'status' => $session->status,
            'category' => $session->category?->name,
            'article' => $bot->article?->title,
            'suggestions' => $this->chatbot->suggestions($session),
            'ticket_url' => $session->ticket ? $session->ticket->detailUrl($request->user()) : null,
            'can_create_ticket' => ! $session->ticket_id && $session->status !== 'resolved',
        ]);
    }

    public function createTicketForm(Request $request, ChatbotSession $session): View|RedirectResponse
    {
        abort_unless((int) $session->user_id === (int) $request->user()->id, 403);

        if ($session->ticket_id) {
            return redirect()->route('user.chatbot.show', $session)->with('error', 'Sesi ini sudah terhubung ke tiket.');
        }

        $session->load(['messages', 'category']);
        $summary = $this->chatbot->buildSummary($session);
        $firstQuestion = $this->chatbot->firstQuestion($session);

        return view('chatbot.ticket-form', [
            'session' => $session,
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'suggestedSubject' => str('Bantuan: '.$firstQuestion)->limit(170)->toString(),
            'suggestedDescription' => "Kendala yang dilaporkan melalui chatbot:\n\n".$summary,
        ]);
    }

    public function createTicket(Request $request, ChatbotSession $session): RedirectResponse
    {
        abort_unless((int) $session->user_id === (int) $request->user()->id, 403);

        if ($session->ticket_id) {
            return redirect()->route('user.tickets.show', $session->ticket_id);
        }

        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'subject' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'min:10', 'max:10000'],
        ]);

        $ticket = $this->chatbot->createTicket(
            $session,
            $request->user(),
            $data['subject'],
            $data['description'],
            (int) $data['category_id'],
        );

        return redirect()->route('user.tickets.show', $ticket)
            ->with('success', 'Tiket '.$ticket->ticket_number.' berhasil dibuat dari percakapan chatbot.');
    }
}
