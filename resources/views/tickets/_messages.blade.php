@foreach($messages as $message)
    @php($mine = (int) $message->sender_id === (int) $currentUser->id)
    <div class="msg {{ $mine ? 'me' : '' }}" data-message-id="{{ $message->id }}">
        <div class="avatar">{{ $message->sender?->initials() ?? '?' }}</div>
        <div>
            <div class="bubble">
                @if($message->body)
                    <div style="white-space:pre-line;">{{ $message->body }}</div>
                @endif
                @foreach($message->attachments as $attachment)
                    @if($attachment->isImage())
                        <a href="{{ $attachment->url() }}" target="_blank"><img src="{{ $attachment->url() }}" alt="Pratinjau {{ $attachment->original_name }}" width="220" height="160" class="attachment-img" loading="lazy"></a>
                    @else
                        <a href="{{ $attachment->url() }}" target="_blank" class="attachment"><i class="bi bi-paperclip"></i>{{ $attachment->original_name }} · {{ $attachment->humanSize() }}</a>
                    @endif
                @endforeach
            </div>
            <div class="meta">
                {{ $message->sender?->name ?? 'Sistem' }}{{ $message->sender?->isTechnician() ? ' (Teknisi)' : '' }} · {{ $message->created_at?->format('d/m H:i') }}
                @if($mine)
                    <span class="read-status">· {{ $message->read_at ? 'Dibaca' : 'Terkirim' }}</span>
                @endif
                @if($mine && ! $currentUser->isAdmin() && \Illuminate\Support\Facades\Gate::forUser($currentUser)->allows('chat', $ticket))
                    <button type="button" class="btn btn-link btn-sm p-0 ms-1 text-danger delete-message" data-url="{{ route('tickets.messages.destroy', [$ticket, $message]) }}" aria-label="Hapus pesan" title="Hapus pesan"><i class="bi bi-trash"></i></button>
                @endif
            </div>
        </div>
    </div>
@endforeach
