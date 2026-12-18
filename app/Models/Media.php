<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    protected $fillable = ['user_id', 'disk', 'path', 'filename', 'original_name', 'mime', 'size', 'alt', 'title'];

    public function getUrlAttribute(): string
    {
        return asset('storage/'.$this->path);
    }

    public function getIsImageAttribute(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }
}
