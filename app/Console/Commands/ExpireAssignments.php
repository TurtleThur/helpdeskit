<?php

namespace App\Console\Commands;

use App\Services\TicketAssignmentService;
use Illuminate\Console\Command;

class ExpireAssignments extends Command
{
    protected $signature = 'tickets:expire-assignments';

    protected $description = 'Kedaluwarsakan penugasan yang tidak dikonfirmasi dan alihkan ke teknisi berikutnya';

    public function handle(TicketAssignmentService $service): int
    {
        $expired = $service->expireOverdue();
        $this->info("Penugasan kedaluwarsa diproses: {$expired}");

        $assigned = $service->retryQueuedTickets();
        if ($assigned > 0) {
            $this->info("Tiket antrean berhasil ditugaskan: {$assigned}");
        }

        return self::SUCCESS;
    }
}
