<?php

namespace App\Console\Commands;

use App\Models\TechnicianPresence;
use Illuminate\Console\Command;

class SyncPresence extends Command
{
    protected $signature = 'tickets:sync-presence';

    protected $description = 'Tandai teknisi yang heartbeat-nya kedaluwarsa sebagai offline';

    public function handle(): int
    {
        $window = (int) config('helpdesk.online_window', 120);
        $threshold = now()->subSeconds($window * 2);

        $count = TechnicianPresence::where('is_online', true)
            ->where(fn ($q) => $q->whereNull('last_seen_at')->orWhere('last_seen_at', '<', $threshold))
            ->update([
                'is_online' => false,
                'status' => 'offline',
                'updated_at' => now(),
            ]);

        $this->info("Presence teknisi ditandai offline: {$count}");

        return self::SUCCESS;
    }
}
