<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceRequest extends Model
{
    protected $fillable = [
        'tracking_code', 'user_id', 'product_id', 'name', 'phone', 'email', 'organization_name',
        'organization_type', 'city', 'user_count', 'services', 'current_setup', 'preferred_contact',
        'description', 'status', 'quoted_amount', 'admin_note', 'scheduled_at',
    ];

    protected function casts(): array
    {
        return ['services' => 'array', 'scheduled_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ServiceRequestEvent::class)->orderBy('id');
    }

    public function getStatusLabelAttribute(): string
    {
        return config('nexora.service_request_statuses.'.$this->status, $this->status);
    }

    public function getOrganizationTypeLabelAttribute(): string
    {
        return config('nexora.organization_types.'.$this->organization_type, $this->organization_type);
    }
}
