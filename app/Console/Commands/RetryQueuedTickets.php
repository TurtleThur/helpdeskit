<?php

namespace App\Console\Commands;

use App\Services\TicketAssignmentService;
use Illuminate\Console\Command;

class RetryQueuedTickets extends Command
{
    protected $signature = 'tickets:retry-queued';

    protected $description = 'Coba tugaskan tiket yang masih menunggu teknisi';

    public function handle(TicketAssignmentService $service): int
    {
        $count = $service->retryQueuedTickets();
        $this->info("Tiket berhasil ditugaskan: {$count}");

        return self::SUCCESS;
    }
}
