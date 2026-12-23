<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TechnicianPresence extends Model
{
    protected $table = 'technician_presence';

    protected $fillable = ['technician_id', 'status', 'is_online', 'last_seen_at', 'ip_address'];

    protected $casts = ['is_online' => 'boolean', 'last_seen_at' => 'datetime'];

    public const STATUSES = ['ready' => 'Ready', 'busy' => 'Busy', 'offline' => 'Offline'];

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Technician::class);
    }

    public function isFresh(): bool
    {
        $window = (int) config('helpdesk.online_window', 120);

        return $this->is_online && $this->last_seen_at && $this->last_seen_at->gte(now()->subSeconds($window));
    }
}
