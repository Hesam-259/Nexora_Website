<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    protected $fillable = ['ticket_number', 'user_id', 'product_id', 'category_id', 'subject', 'priority', 'status', 'assigned_to', 'last_reply_at'];

    protected function casts(): array
    {
        return ['last_reply_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'category_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->orderBy('id');
    }

    public function getStatusLabelAttribute(): string
    {
        return config('nexora.ticket_statuses.'.$this->status, $this->status);
    }

    public function getPriorityLabelAttribute(): string
    {
        return config('nexora.ticket_priorities.'.$this->priority, $this->priority);
    }
}
