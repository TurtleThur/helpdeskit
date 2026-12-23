@extends('layouts.app')
@section('title', $ticket->ticket_number)
@section('page_title', 'Detail Tiket')
@section('page_sub', $ticket->ticket_number . ' · dibuat ' . $ticket->created_at?->translatedFormat('d F Y H:i') . ' WIB')

@php
    $user = auth()->user();
    $isAdmin = $user->isAdmin();
    $isTechnician = $user->isTechnician();
    $isOwner = (int) $ticket->user_id === (int) $user->id;
    $canChat = \Illuminate\Support\Facades\Gate::allows('chat', $ticket);
    $initialMessages = $ticket->messages->sortBy('id')->values();
    $lastId = (int) ($ticket->messages->max('id') ?? 0);
    $workable = $isTechnician && in_array($ticket->status, \App\Support\TicketStatus::TECHNICIAN_WORKABLE, true);
@endphp

@section('content')
    <div class="page-head">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="{{ $isAdmin ? route('admin.tickets.index') : ($isTechnician ? route('technician.tickets.index') : route('user.tickets.index')) }}" class="btn btn-sm btn-light"><i class="bi bi-arrow-left"></i></a>
                <h1 class="mb-0">{{ $ticket->ticket_number }}</h1>
                <span class="badge badge-soft-{{ $ticket->statusBadge() }}">{{ $ticket->statusLabel() }}</span>
                <span class="badge badge-soft-{{ $ticket->priorityBadge() }}">{{ $ticket->priorityLabel() }}</span>
                @if($ticket->status === \App\Support\TicketStatus::WAITING_ASSIGNMENT)
                    <span class="badge badge-soft-warning"><i class="bi bi-hourglass-split me-1"></i>Antrean #{{ $ticket->queuePosition() }}</span>
                @endif
            </div>
            <p>{{ $ticket->subject }}</p>
        </div>
        <div class="d-flex gap-2 align-items-center">
            @if($ticket->source === 'chatbot')
                <span class="badge badge-soft-purple"><i class="bi bi-robot me-1"></i>Dari Chatbot</span>
            @endif
            @if($ticket->rating)
                <span class="badge badge-soft-warning"><i class="bi bi-star-fill me-1"></i>{{ $ticket->rating->rating }}/5</span>
            @endif
            <span class="badge badge-soft-secondary"><i class="bi bi-clock me-1"></i>{{ $ticket->created_at?->diffForHumans() }}</span>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header"><span><i class="bi bi-file-text me-1 text-primary"></i> Deskripsi Masalah</span><span class="badge badge-soft-{{ $ticket->priorityBadge() }}">{{ $ticket->priorityLabel() }}</span></div>
                <div class="card-body">
                    <div style="white-space:pre-line;font-size:.9rem;line-height:1.65;">{{ $ticket->description }}</div>
                    @if($ticket->attachments->isNotEmpty())
                        <hr>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($ticket->attachments as $attachment)
                                <a href="{{ $attachment->url() }}" target="_blank" class="attachment-chip">
                                    @if($attachment->isImage())
                                        <img src="{{ $attachment->url() }}" alt="Pratinjau {{ $attachment->original_name }}" width="40" height="40" style="width:40px;height:40px;object-fit:cover;border-radius:6px;">
                                    @else
                                        <i class="bi bi-file-earmark"></i>
                                    @endif
                                    {{ $attachment->original_name }} <span class="text-muted">{{ $attachment->humanSize() }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                    @if($ticket->status === \App\Support\TicketStatus::WAITING_ASSIGNMENT)
                        <div class="alert alert-warning mt-3 mb-0 py-2" style="font-size:.8rem;">
                            <i class="bi bi-hourglass-split me-1"></i>
                            Tiket sedang menunggu teknisi yang sesuai. Posisi antrean
                            <strong>#{{ $ticket->queuePosition() }}</strong> dari {{ $ticket->queueTotal() }} tiket.
                            Prioritas antrean: <strong>{{ $ticket->effectivePriorityLabel() }}</strong>@if($ticket->effectiveWeight() > $ticket->priority_weight) (naik dari {{ $ticket->priorityLabel() }} karena lama menunggu)@endif.
                            Urutan antrean memakai prioritas lebih dulu, lalu waktu masuk.
                        </div>
                    @endif
                    @if($ticket->cancel_reason)
                        <div class="alert alert-danger mt-3 mb-0 py-2" style="font-size:.8rem;"><strong>Alasan pembatalan:</strong> {{ $ticket->cancel_reason }}</div>
                    @endif
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">
                    <span><i class="bi bi-chat-square-dots me-1 text-primary"></i> Ruang Percakapan</span>
                    <span class="badge badge-soft-primary">{{ $ticket->messages->count() }} pesan</span>
                </div>
                <div class="card-body">
                    <div id="chatPanel"
                         data-ticket-id="{{ $ticket->id }}"
                         data-current-user-id="{{ $user->id }}"
                         data-messages-url="{{ route('tickets.messages', $ticket) }}"
                         data-store-url="{{ route('tickets.messages.store', $ticket) }}"
                         data-read-url="{{ route('tickets.messages.read', $ticket) }}"
                         data-last-id="{{ $lastId }}"
                         data-can-chat="{{ $canChat ? '1' : '0' }}">
                        <div class="chat-panel">
                            <div class="chat-scroll" id="chatScroll">
                                @if($initialMessages->isEmpty())
                                    <div class="empty-state py-4"><i class="bi bi-chat-dots"></i>Belum ada pesan. Mulai percakapan.</div>
                                @endif
                                @include('tickets._messages', ['messages' => $initialMessages, 'currentUser' => $user])
                            </div>

                            @if($canChat)
                                <div class="alert alert-danger mt-2 mb-0 d-none" id="chatError"></div>
                                <form id="chatForm" class="mt-2" enctype="multipart/form-data">
                                    <div class="d-flex gap-2 align-items-end">
                                        <div class="flex-grow-1">
                                            <label class="visually-hidden" for="chatInput">Tulis pesan</label>
                                            <textarea id="chatInput" class="form-control" rows="2" placeholder="Tulis pesan... (Enter untuk kirim, Shift+Enter baris baru)"></textarea>
                                            <label class="visually-hidden" for="chatFiles">Lampiran pesan</label>
                                            <input type="file" id="chatFiles" class="form-control form-control-sm mt-1" multiple accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.txt,.zip" data-file-preview="#chatFilePreview" data-max-files="3" data-max-size="5242880">
                                            <div class="form-text">Lampiran maks. 3 berkas, 5 MB per berkas.</div>
                                            <div class="file-preview-list" id="chatFilePreview"></div>
                                        </div>
                                        <button type="submit" class="btn btn-primary" style="height:44px;width:48px;"><i class="bi bi-send"></i></button>
                                    </div>
                                </form>
                            @else
                                <div class="alert alert-info mt-2 mb-0" style="font-size:.8rem;">
                                    <i class="bi bi-info-circle me-1"></i>
                                    @if($isAdmin)
                                        Mode pemantauan: admin hanya dapat membaca percakapan pelapor dan teknisi.
                                    @elseif(in_array($ticket->status, ['closed', 'cancelled']))
                                        Tiket sudah {{ strtolower($ticket->statusLabel()) }}, percakapan ditutup.
                                    @elseif($isOwner && !$ticket->assigned_technician_id)
                                        Percakapan tersedia setelah teknisi ditugaskan. Sistem sedang mencarikan teknisi.
                                    @else
                                        Anda tidak memiliki akses mengirim pesan pada tiket ini.
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><span><i class="bi bi-diagram-3 me-1 text-primary"></i> Penanganan & Status Tiket</span></div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <h6 class="fw-bold" style="font-size:.8rem;">Teknisi yang Menangani Tiket Ini</h6>
                            @forelse($ticket->handlingTechnicians() as $handler)
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="badge badge-soft-primary">{{ $handler->user?->initials() }}</span>
                                    <div style="font-size:.8rem;">
                                        <strong>{{ $handler->user?->name }}</strong>
                                        @if($handler->id === $ticket->assigned_technician_id)<span class="badge badge-soft-success">Penanggung jawab</span>@endif
                                        <div class="text-muted" style="font-size:.72rem;">{{ $handler->skillNames() }}</div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-muted" style="font-size:.8rem;">Belum ada teknisi yang menangani.</div>
                            @endforelse
                        </div>
                        <div class="col-md-6">
                            <h6 class="fw-bold" style="font-size:.8rem;">Riwayat Status</h6>
                            <div class="timeline">
                                @forelse($ticket->statusHistories as $history)
                                    <div class="timeline-item">
                                        <p><span class="badge badge-soft-{{ \App\Support\TicketStatus::badge($history->to_status) }}">{{ $history->toLabel() }}</span></p>
                                        <small>{{ $history->note }} · {{ $history->created_at?->format('d/m H:i') }}</small>
                                    </div>
                                @empty
                                    <div class="text-muted" style="font-size:.8rem;">Belum ada riwayat.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><span><i class="bi bi-info-circle me-1 text-primary"></i> Informasi Tiket</span></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted" style="font-size:.78rem;">Pelapor</span><strong style="font-size:.82rem;">{{ $ticket->user?->name }}</strong></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted" style="font-size:.78rem;">Kategori</span><strong style="font-size:.82rem;">{{ $ticket->category?->name }}</strong></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted" style="font-size:.78rem;">Teknisi</span><strong style="font-size:.82rem;">{{ $ticket->technician?->user?->name ?? 'Belum ditugaskan' }}</strong></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted" style="font-size:.78rem;">Sumber</span><strong style="font-size:.82rem;">{{ $ticket->source === 'chatbot' ? 'Chatbot' : 'Form Web' }}</strong></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted" style="font-size:.78rem;">Dibuka ulang</span><strong style="font-size:.82rem;">{{ $ticket->reopened_count }} kali</strong></div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted" style="font-size:.78rem;">Respons pertama</span><strong style="font-size:.78rem;">{{ $ticket->first_response_at?->diffForHumans() ?? '-' }}</strong></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted" style="font-size:.78rem;">Konfirmasi user</span><strong style="font-size:.78rem;">{{ $ticket->user_confirmed_at?->format('d/m/Y H:i') ?? '-' }}</strong></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted" style="font-size:.78rem;">Selesai</span><strong style="font-size:.78rem;">{{ $ticket->resolved_at?->format('d/m/Y H:i') ?? '-' }}</strong></div>
                </div>
            </div>

            @if($isAdmin)
                <div class="card mb-3">
                    <div class="card-header"><span><i class="bi bi-person-check me-1 text-primary"></i> Penugasan Manual</span></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.tickets.assign', $ticket) }}">
                            @csrf
                            <label class="form-label">Pilih teknisi</label>
                            <select name="technician_id" class="form-select mb-2" required>
                                <option value="">Pilih teknisi</option>
                                @foreach($technicians ?? [] as $tech)
                                    <option value="{{ $tech->id }}">
                                        {{ $tech->user?->name }} · {{ $tech->active_tickets_count }}/{{ $tech->max_active_tickets }} aktif
                                        · {{ $tech->on_duty ? 'on duty' : 'off duty' }}
                                        · {{ $tech->has_skill ? 'sesuai skill' : 'beda skill' }}
                                        · {{ $tech->availabilityLabel() }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="force" value="1" id="forceAssign">
                                <label class="form-check-label" for="forceAssign" style="font-size:.76rem;">Paksa meskipun di luar jadwal (spesialisasi & kapasitas tetap berlaku)</label>
                            </div>
                            @if($ticket->activeAssignment)
                                <div class="alert alert-warning py-2" style="font-size:.74rem;"><i class="bi bi-exclamation-triangle me-1"></i>Penugasan aktif akan dibatalkan dan dialihkan.</div>
                            @endif
                            <button class="btn btn-primary w-100">Tugaskan</button>
                        </form>
                        <hr>
                        <div class="text-muted" style="font-size:.72rem;">
                            Kandidat otomatis saat ini:
                            @if(isset($candidates) && $candidates->isNotEmpty())
                                {{ $candidates->map(fn($c) => $c->user?->name.' ('.$c->active_tickets_count.' aktif)')->implode(', ') }}
                            @else
                                tidak ada.
                            @endif
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header"><span><i class="bi bi-sliders me-1 text-primary"></i> Ubah Status</span></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.tickets.status', $ticket) }}">
                            @csrf
                            <select name="status" class="form-select mb-2">
                                @foreach(collect($statuses)->except('waiting_confirmation') as $value => $label)
                                    <option value="{{ $value }}" @selected($ticket->status === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <textarea name="note" class="form-control mb-2" rows="2" placeholder="Catatan perubahan status (opsional)"></textarea>
                            <button class="btn btn-outline-secondary w-100">Simpan Status</button>
                        </form>
                        <div class="d-flex gap-2 mt-2">
                            @if(!in_array($ticket->status, ['cancelled', 'closed']))
                                <button class="btn btn-outline-danger flex-grow-1" data-bs-toggle="modal" data-bs-target="#cancelTicketModal">Batalkan</button>
                            @endif
                            @if(in_array($ticket->status, ['resolved', 'closed']))
                                <form method="POST" action="{{ route('admin.tickets.reopen', $ticket) }}" class="flex-grow-1">@csrf<button class="btn btn-outline-primary w-100">Buka Ulang</button></form>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @if($isOwner && $ticket->status === 'waiting_user_confirmation')
                <div class="card mb-3 border-warning" style="border-color:#fde68a !important;">
                    <div class="card-header bg-transparent"><span class="text-warning"><i class="bi bi-patch-question me-1"></i> Konfirmasi Penyelesaian</span></div>
                    <div class="card-body">
                        <p style="font-size:.84rem;">Teknisi menyatakan masalah sudah selesai. Silakan periksa kembali, lalu konfirmasi.</p>
                        <div class="d-grid gap-2">
                            <form method="POST" action="{{ route('user.tickets.confirm', $ticket) }}" data-confirm="Konfirmasi bahwa masalah sudah benar-benar selesai?" data-confirm-title="Konfirmasi Selesai">
                                @csrf
                                <button class="btn btn-success w-100"><i class="bi bi-check2-circle me-1"></i> Ya, Masalah Sudah Selesai</button>
                            </form>
                            <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#disputeTicketModal"><i class="bi bi-x-circle me-1"></i> Belum Selesai</button>
                        </div>
                        <div class="form-text mt-2">Setelah Anda konfirmasi, tiket dianggap selesai dan ditutup otomatis dalam 24 jam.</div>
                    </div>
                </div>

                <div class="modal fade" id="disputeTicketModal" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <form class="modal-content" method="POST" action="{{ route('user.tickets.dispute', $ticket) }}">
                            @csrf
                            <div class="modal-header"><h5 class="modal-title">Masalah Belum Selesai</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <label class="form-label">Jelaskan bagian yang masih bermasalah <span class="text-danger">*</span></label>
                                <textarea name="note" rows="4" class="form-control" required minlength="5" placeholder="Contoh: koneksi masih terputus saat mencoba login."></textarea>
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-danger">Kirim ke Teknisi</button></div>
                        </form>
                    </div>
                </div>
            @endif

            @if($isOwner && !$isAdmin)
                <div class="card mb-3">
                    <div class="card-header"><span><i class="bi bi-gear me-1 text-primary"></i> Tindakan</span></div>
                    <div class="card-body d-grid gap-2">
                        @if(in_array($ticket->status, ['waiting_assignment', 'waiting_confirmation', 'assigned', 'in_progress', 'waiting_user']))
                            <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelTicketModal">Batalkan Tiket</button>
                        @endif
                        @if(in_array($ticket->status, ['resolved', 'closed']))
                            <form method="POST" action="{{ route('user.tickets.reopen', $ticket) }}">@csrf<button class="btn btn-outline-primary">Buka Ulang Tiket</button></form>
                        @endif
                        @if($ticket->status === 'cancelled')
                            <form method="POST" action="{{ route('user.tickets.resubmit', $ticket) }}">@csrf<button class="btn btn-primary"><i class="bi bi-arrow-repeat me-1"></i> Kirim Ulang Tiket</button></form>
                            <div class="form-text">Tiket lama dipakai lagi dan kembali masuk antrean tanpa membuat nomor baru.</div>
                        @endif
                        @if($ticket->rating)
                            <div class="alert alert-success mb-0">
                                <div class="fw-semibold mb-1">Rating Anda: {{ $ticket->rating->rating }}/5</div>
                                <div style="font-size:.8rem;">{{ $ticket->rating->review ?: 'Tanpa ulasan.' }}</div>
                            </div>
                        @endif
                    </div>
                </div>

                @if(in_array($ticket->status, ['resolved', 'closed']) && !$ticket->rating)
                    <div class="card mb-3">
                        <div class="card-header"><span><i class="bi bi-star me-1 text-warning"></i> Beri Rating Teknisi</span></div>
                        <div class="card-body">
                            <form method="POST" action="{{ route('user.tickets.rate', $ticket) }}">
                                @csrf
                                <div class="mb-2">
                                    @for($i = 1; $i <= 5; $i++)
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input" type="radio" name="rating" id="rating{{ $i }}" value="{{ $i }}" @checked($i === 5) required>
                                            <label class="form-check-label" for="rating{{ $i }}">{{ $i }} <i class="bi bi-star-fill text-warning"></i></label>
                                        </div>
                                    @endfor
                                </div>
                                <textarea name="review" rows="2" class="form-control mb-2" placeholder="Ulasan (opsional)"></textarea>
                                <button class="btn btn-primary w-100">Kirim Rating</button>
                            </form>
                        </div>
                    </div>
                @endif
            @endif

            @if($workable)
                <div class="card mb-3">
                    <div class="card-header"><span><i class="bi bi-wrench-adjustable me-1 text-primary"></i> Aksi Teknisi</span></div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            @if($ticket->status !== 'in_progress')
                                <form method="POST" action="{{ route('technician.tickets.status', $ticket) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="in_progress">
                                    <input type="hidden" name="note" value="Teknisi mulai menangani tiket.">
                                    <button class="btn btn-outline-primary w-100"><i class="bi bi-play-circle me-1"></i> Mulai Proses</button>
                                </form>
                            @endif
                            @if($ticket->status !== 'waiting_user')
                                <form method="POST" action="{{ route('technician.tickets.status', $ticket) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="waiting_user">
                                    <input type="hidden" name="note" value="Menunggu respons atau informasi tambahan dari pengguna.">
                                    <button class="btn btn-outline-secondary w-100"><i class="bi bi-hourglass-split me-1"></i> Menunggu Respons User</button>
                                </form>
                            @endif
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#resolveModal"><i class="bi bi-check2-circle me-1"></i> Ajukan Selesai</button>
                            <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#technicianCancelModal"><i class="bi bi-x-circle me-1"></i> Batalkan Tiket</button>
                        </div>
                    </div>
                </div>

                <div class="modal fade" id="resolveModal" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <form class="modal-content" method="POST" action="{{ route('technician.tickets.resolve', $ticket) }}">
                            @csrf
                            <div class="modal-header"><h5 class="modal-title">Ajukan Penyelesaian</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <p style="font-size:.82rem;">Pengguna akan diminta mengonfirmasi bahwa masalah sudah benar-benar selesai.</p>
                                <label class="form-label">Catatan penanganan <span class="text-danger">*</span></label>
                                <textarea name="note" rows="4" class="form-control" required placeholder="Tindakan yang dilakukan, penyebab masalah, dan hasil akhir..."></textarea>
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Ajukan Selesai</button></div>
                        </form>
                    </div>
                </div>
            @endif

            @if($workable)
                <div class="modal fade" id="technicianCancelModal" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <form class="modal-content" method="POST" action="{{ route('technician.tickets.cancel', $ticket) }}">
                            @csrf
                            <div class="modal-header"><h5 class="modal-title">Batalkan Tiket</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <p style="font-size:.82rem;">Pelapor dapat mengirim ulang tiket ini dengan nomor yang sama.</p>
                                <label class="form-label">Alasan pembatalan</label>
                                <textarea name="reason" rows="3" class="form-control" required maxlength="1000"></textarea>
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Kembali</button><button class="btn btn-danger">Batalkan Tiket</button></div>
                        </form>
                    </div>
                </div>
            @endif

            @if($isTechnician && $ticket->status === 'waiting_user_confirmation')
                <div class="card mb-3">
                    <div class="card-header"><span><i class="bi bi-hourglass-split me-1 text-warning"></i> Menunggu Konfirmasi User</span></div>
                    <div class="card-body">
                        <p class="mb-0" style="font-size:.82rem;">Pengajuan selesai sudah dikirim. Tiket akan menjadi selesai setelah pengguna mengonfirmasi.</p>
                    </div>
                </div>
            @endif

            @if($isAdmin)
                <div class="modal fade" id="cancelTicketModal" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <form class="modal-content" method="POST" action="{{ route('admin.tickets.cancel', $ticket) }}">
                            @csrf
                            <div class="modal-header"><h5 class="modal-title">Batalkan Tiket</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body"><label class="form-label">Alasan pembatalan</label><textarea name="reason" rows="3" class="form-control" required></textarea></div>
                            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-danger">Batalkan Tiket</button></div>
                        </form>
                    </div>
                </div>
            @elseif($isOwner)
                <div class="modal fade" id="cancelTicketModal" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <form class="modal-content" method="POST" action="{{ route('user.tickets.cancel', $ticket) }}">
                            @csrf
                            <div class="modal-header"><h5 class="modal-title">Batalkan Tiket</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body"><label class="form-label">Alasan pembatalan</label><textarea name="reason" rows="3" class="form-control" required></textarea></div>
                            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-danger">Batalkan Tiket</button></div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.getElementById('chatInput')?.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            document.getElementById('chatForm')?.requestSubmit();
        }
    });
</script>
@endpush
