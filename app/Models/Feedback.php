<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Feedback extends Model
{
    protected $table = 'feedbacks';

    protected $fillable = [
        'tracking_code', 'user_id', 'product_id', 'type', 'subject', 'body', 'attachments', 'status',
        'admin_note', 'reply', 'is_useful', 'name', 'email', 'ip',
    ];

    protected function casts(): array
    {
        return ['attachments' => 'array', 'is_useful' => 'boolean'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return config('nexora.feedback_types.'.$this->type, $this->type);
    }

    public function getStatusLabelAttribute(): string
    {
        return config('nexora.feedback_statuses.'.$this->status, $this->status);
    }
}
