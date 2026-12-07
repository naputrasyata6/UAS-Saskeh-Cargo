<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AisSyncLog extends Model
{
    protected $fillable = [
        'provider',
        'status',
        'vessels_received',
        'vessels_upserted',
        'message',
        'meta',
        'synced_at',
    ];

    protected $casts = [
        'vessels_received' => 'integer',
        'vessels_upserted' => 'integer',
        'meta' => 'array',
        'synced_at' => 'datetime',
    ];
}
