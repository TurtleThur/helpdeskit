@extends('layouts.app')
@section('title', 'Chatbot · Sesi #'.$session->id)
@section('page_title', 'Asisten Chatbot')
@section('page_sub', 'Sesi #'.$session->id.' · '.$session->created_at?->translatedFormat('d F Y H:i'))

@section('content')
    @php
        $badge = ['active' => 'success', 'resolved' => 'primary', 'escalated' => 'warning', 'closed' => 'secondary'];
        $label = ['active' => 'Aktif', 'resolved' => 'Selesai', 'escalated' => 'Dieskalasi', 'closed' => 'Ditutup'];
    @endphp

    <div class="page-head">
        <div>
            <h1>Percakapan Chatbot</h1>
            <p>Sesi #{{ $session->id }} · <span id="sessionStatus" class="badge badge-soft-{{ $badge[$session->status] ?? 'secondary' }}">{{ $label[$session->status] ?? $session->status }}</span></p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('user.chatbot.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Riwayat</a>
            <form action="{{ route('user.chatbot.start') }}" method="POST">
                @csrf
                <button class="btn btn-outline-primary"><i class="bi bi-plus-lg me-1"></i> Sesi Baru</button>
            </form>
        </div>
    </div>

    @if($session->ticket)
        <div class="alert alert-info d-flex align-items-center gap-2">
            <i class="bi bi-ticket-perforated"></i>
            <div class="flex-grow-1">Percakapan ini terhubung ke tiket <strong>{{ $session->ticket->ticket_number }}</strong>, {{ $session->ticket->subject }}.</div>
            <a href="{{ $session->ticket->detailUrl(auth()->user()) }}" class="btn btn-sm btn-primary">Buka Tiket</a>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card chat-panel chatbot-panel">
                <div class="card-header bg-white">
                    <span><i class="bi bi-robot me-1 text-primary"></i> Asisten Helpdesk</span>
                    <span class="muted" id="typingIndicator" style="display:none;font-size:.72rem;"><i class="bi bi-three-dots"></i> sedang mengetik...</span>
                </div>
                <div class="card-body d-flex flex-column">
                    <div class="chatbot-list" id="botList">
                        @foreach($session->messages as $message)
                            <div class="bot-bubble {{ $message->role === 'user' ? 'user' : '' }}">
                                <div class="bot-text">{!! preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', e($message->content)) !!}</div>
                                @if($message->article)
                                    <div class="mt-1 small text-muted"><i class="bi bi-journal-text me-1"></i>Sumber FAQ: {{ $message->article->title }}</div>
                                @endif
                                <small>{{ $message->role === 'user' ? 'Anda' : 'Asisten' }} · {{ $message->created_at?->format('H:i') }}</small>
                            </div>
                        @endforeach
                    </div>

                    <div id="botError" class="alert alert-danger mt-2 mb-0 d-none"></div>

                    <form id="botForm" class="mt-3">
                        @csrf
                        <div class="input-group">
                            <input type="text" id="botInput" class="form-control" placeholder="Tulis pertanyaan atau kendala Anda..." maxlength="2000" autocomplete="off" @disabled($session->status === 'resolved')>
                            <button class="btn btn-primary" id="botSend" type="submit" @disabled($session->status === 'resolved')><i class="bi bi-send"></i></button>
                        </div>
                    </form>
                    <div id="botSuggestions" class="d-flex flex-wrap gap-2 mt-2"></div>
                    <a href="{{ route('user.chatbot.ticket.form', $session) }}" id="createTicketBtn" class="btn btn-sm btn-success mt-2 align-self-start {{ $session->ticket_id || $session->status === 'resolved' ? 'd-none' : '' }}">
                        <i class="bi bi-ticket-perforated me-1"></i> Buat Tiket dari Percakapan
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><span><i class="bi bi-info-circle me-1 text-primary"></i> Informasi Sesi</span></div>
                <div class="card-body" style="font-size:.82rem;">
                    <div class="d-flex justify-content-between mb-2"><span class="muted">Status</span><span class="fw-semibold">{{ $label[$session->status] ?? $session->status }}</span></div>
                    <div class="d-flex justify-content-between mb-2"><span class="muted">Kategori terdeteksi</span><span class="fw-semibold" id="sessionCategory">{{ $session->category?->name ?? '-' }}</span></div>
                    <div class="d-flex justify-content-between mb-2"><span class="muted">Jumlah pesan</span><span class="fw-semibold">{{ $session->messages->count() }}</span></div>
                    <div class="d-flex justify-content-between"><span class="muted">Dibuat</span><span class="fw-semibold">{{ $session->created_at?->format('d/m/Y H:i') }}</span></div>
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <div class="stat-icon soft-primary mb-2"><i class="bi bi-lightbulb"></i></div>
                    <h6 class="fw-bold">Tips</h6>
                    <ul class="text-muted ps-3 mb-0" style="font-size:.78rem;">
                        <li class="mb-1">Sebutkan perangkat dan pesan error.</li>
                        <li class="mb-1">Jawab pertanyaan bot agar solusi lebih tepat.</li>
                        <li class="mb-1">Gunakan "Hubungi teknisi" jika belum selesai.</li>
                        <li>Tiket akan otomatis ditugaskan ke teknisi yang sesuai.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const list = document.getElementById('botList');
        const form = document.getElementById('botForm');
        const input = document.getElementById('botInput');
        const sendBtn = document.getElementById('botSend');
        const errorBox = document.getElementById('botError');
        const typing = document.getElementById('typingIndicator');
        const statusBadge = document.getElementById('sessionStatus');
        const ticketBtn = document.getElementById('createTicketBtn');
        const csrf = document.querySelector('meta[name="csrf-token"]').content;
        const url = @json(route('user.chatbot.message', $session));
        const badgeMap = { active: 'success', resolved: 'primary', escalated: 'warning', closed: 'secondary' };
        const labelMap = { active: 'Aktif', resolved: 'Selesai', escalated: 'Dieskalasi', closed: 'Ditutup' };
        const suggestionsBox = document.getElementById('botSuggestions');
        const categoryLabel = document.getElementById('sessionCategory');
        const initialSuggestions = @json($suggestions ?? []);

        function scrollDown() { list.scrollTop = list.scrollHeight; }
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        function format(text) {
            return escapeHtml(text).replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
        }
        function addBubble(text, isUser) {
            const el = document.createElement('div');
            el.className = 'bot-bubble' + (isUser ? ' user' : '');
            const time = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            el.innerHTML = '<div class="bot-text">' + format(text) + '</div><small>' + (isUser ? 'Anda' : 'Asisten') + ' · ' + time + '</small>';
            list.appendChild(el);
            scrollDown();
        }
        function setBusy(busy) {
            sendBtn.disabled = busy;
            input.disabled = busy;
            typing.style.display = busy ? 'inline' : 'none';
        }
        function showError(message) {
            errorBox.textContent = message;
            errorBox.classList.remove('d-none');
        }
        function wait(ms) { return new Promise((resolve) => setTimeout(resolve, ms)); }
        function renderSuggestions(items) {
            suggestionsBox.innerHTML = '';
            (items || []).forEach((item) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-sm btn-outline-secondary';
                button.textContent = item.label;
                button.addEventListener('click', () => send(item.text, item.text.startsWith('__') ? item.label : null));
                suggestionsBox.appendChild(button);
            });
        }

        async function send(text, label) {
            if (!text.trim()) return;
            errorBox.classList.add('d-none');
            addBubble(label || text, true);
            input.value = '';
            setBusy(true);
            const startedAt = Date.now();
            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ message: text }),
                });
                const data = await response.json();
                if (!response.ok) {
                    throw new Error(data.message || 'Gagal mengirim pesan.');
                }
                const remaining = 550 - (Date.now() - startedAt);
                if (remaining > 0) await wait(remaining);
                addBubble(data.reply, false);
                renderSuggestions(data.suggestions);
                if (data.category && categoryLabel) {
                    categoryLabel.textContent = data.category;
                }
                if (data.status) {
                    statusBadge.textContent = labelMap[data.status] || data.status;
                    statusBadge.className = 'badge badge-soft-' + (badgeMap[data.status] || 'secondary');
                }
                if (!data.can_create_ticket) {
                    ticketBtn.classList.add('d-none');
                } else {
                    ticketBtn.classList.remove('d-none');
                }
            } catch (error) {
                showError(error.message);
                addBubble('Maaf, terjadi gangguan koneksi. Silakan coba lagi.', false);
            } finally {
                setBusy(false);
                input.focus();
            }
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            send(input.value);
        });

        renderSuggestions(initialSuggestions);
        scrollDown();
    })();
</script>
@endpush
