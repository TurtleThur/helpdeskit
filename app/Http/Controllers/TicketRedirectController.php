<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class TicketRedirectController extends Controller
{
    public function __invoke(Ticket $ticket): RedirectResponse
    {
        Gate::authorize('view', $ticket);

        return redirect($ticket->detailUrl());
    }
}
