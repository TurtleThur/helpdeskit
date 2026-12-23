<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatbotSession extends Model
{
    protected $fillable = ['user_id', 'ticket_id', 'category_id', 'status', 'summary', 'guide_article_id', 'guide_step'];

    public const STATUSES = ['active', 'resolved', 'escalated', 'closed'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatbotMessage::class)->orderBy('id');
    }

    public function lastMessage(): ?ChatbotMessage
    {
        return $this->messages()->reorder()->latest('id')->first();
    }
}
