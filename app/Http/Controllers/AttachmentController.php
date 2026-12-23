<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class AttachmentController extends Controller
{
    public function show(Attachment $attachment): Response
    {
        $owner = $attachment->attachable;
        $ticket = match (true) {
            $owner instanceof Ticket => $owner,
            $owner instanceof TicketMessage => $owner->ticket,
            default => null,
        };
        abort_unless($ticket, 404);
        Gate::authorize('view', $ticket);

        // Disk publik hanya dipakai untuk lampiran lama yang belum dipindahkan.
        foreach (['local', 'uploads', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($attachment->path)) {
                return Storage::disk($disk)->response(
                    $attachment->path,
                    $attachment->original_name,
                    ['Cache-Control' => 'private, max-age=300'],
                    $attachment->isImage() ? 'inline' : 'attachment',
                );
            }
        }

        abort(404);
    }
}
