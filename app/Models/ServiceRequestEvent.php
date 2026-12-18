<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceRequestEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['service_request_id', 'user_id', 'status', 'note', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
