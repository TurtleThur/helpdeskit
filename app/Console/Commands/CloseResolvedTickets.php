<?php

namespace App\Console\Commands;

use App\Services\TicketService;
use Illuminate\Console\Command;

class CloseResolvedTickets extends Command
{
    protected $signature = 'tickets:close-resolved';

    protected $description = 'Tutup otomatis tiket resolved yang sudah melewati 24 jam';

    public function handle(TicketService $ticketService): int
    {
        $hours = (int) config('helpdesk.auto_close_hours', 24);
        $closed = $ticketService->autoCloseResolved($hours);

        $this->info("Tiket ditutup otomatis: {$closed}");

        return self::SUCCESS;
    }
}
