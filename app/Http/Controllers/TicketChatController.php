<?php

namespace App\Http\Controllers;

use App\Events\TicketMessageSent;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class TicketChatController extends Controller
{
    public function __construct(
        private NotificationService $notifications,
        private TicketService $ticketService,
    ) {}

    public function index(Request $request, Ticket $ticket): JsonResponse
    {
        Gate::authorize('view', $ticket);

        $after = (int) $request->query('after', 0);
        $messages = $ticket->messages()
            ->with(['sender', 'attachments'])
            ->where('id', '>', $after)
            ->orderBy('id')
            ->get();

        $html = view('tickets._messages', [
            'messages' => $messages,
            'ticket' => $ticket,
            'currentUser' => $request->user(),
        ])->render();

        return response()->json([
            'html' => $html,
            'last_id' => (int) ($ticket->messages()->max('id') ?? 0),
            'deleted_ids' => $ticket->messages()->onlyTrashed()->pluck('id'),
            'count' => $messages->count(),
            'can_chat' => Gate::allows('chat', $ticket),
        ]);
    }

    public function store(Request $request, Ticket $ticket): JsonResponse
    {
        Gate::authorize('chat', $ticket);

        $maxKb = (int) config('helpdesk.attachment.max_kb', 5120);
        $mimes = (string) config('helpdesk.attachment.mimes');

        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:5000'],
            'files' => ['nullable', 'array', 'max:3'],
            'files.*' => ['file', 'max:'.$maxKb, 'mimes:'.$mimes],
        ]);

        if (blank($data['body'] ?? null) && ! $request->hasFile('files')) {
            return response()->json(['ok' => false, 'message' => 'Tulis pesan atau lampirkan berkas.'], 422);
        }

        $message = $ticket->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $data['body'] ?? null,
            'type' => $request->hasFile('files') ? 'file' : 'text',
        ]);

        foreach ($request->file('files', []) as $file) {
            $this->ticketService->storeAttachment($message, $file, $request->user());
            if (str_starts_with((string) $file->getMimeType(), 'image/')) {
                $message->type = 'image';
                $message->save();
            }
        }

        $message->load(['sender', 'attachments']);

        if ($request->user()->isTechnician() && ! $ticket->first_response_at) {
            $ticket->update(['first_response_at' => now()]);
        }

        try {
            broadcast(new TicketMessageSent($message))->toOthers();
        } catch (\Throwable $e) {
            Log::debug('Broadcast chat gagal: '.$e->getMessage());
        }

        $this->notifyCounterpart($ticket, $message, $request->user());

        $html = view('tickets._messages', [
            'messages' => collect([$message]),
            'ticket' => $ticket,
            'currentUser' => $request->user(),
        ])->render();

        return response()->json([
            'ok' => true,
            'html' => $html,
            'message_id' => $message->id,
            'last_id' => $message->id,
        ]);
    }

    public function destroy(Request $request, Ticket $ticket, TicketMessage $message): JsonResponse
    {
        Gate::authorize('chat', $ticket);
        abort_unless(
            ! $request->user()->isAdmin()
                && (int) $message->ticket_id === (int) $ticket->id
                && (int) $message->sender_id === (int) $request->user()->id,
            403,
        );

        $this->ticketService->deleteMessage($ticket, $message);

        return response()->json(['ok' => true]);
    }

    public function markRead(Request $request, Ticket $ticket): JsonResponse
    {
        Gate::authorize('view', $ticket);

        // Pemantauan admin tidak boleh mengubah status baca percakapan.
        if ($request->user()->isAdmin()) {
            return response()->json(['ok' => true, 'updated' => 0]);
        }

        $updated = $ticket->messages()
            ->where('sender_id', '!=', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['ok' => true, 'updated' => $updated]);
    }

    private function notifyCounterpart(Ticket $ticket, TicketMessage $message, User $sender): void
    {
        $recipients = collect();

        if ($sender->isTechnician()) {
            $recipients->push($ticket->user);
        } elseif ($ticket->technician?->user) {
            $recipients->push($ticket->technician->user);
        }

        $recipients->filter()->unique('id')
            ->reject(fn (User $u) => (int) $u->id === (int) $sender->id)
            ->each(function (User $recipient) use ($ticket, $message, $sender) {
                $this->notifications->send(
                    $recipient,
                    'chat_message',
                    'Pesan baru pada tiket '.$ticket->ticket_number,
                    $sender->name.': '.$message->preview(),
                    $ticket,
                    $ticket->detailUrl($recipient).'#chat',
                    ['message_id' => $message->id],
                );
            });
    }
}
