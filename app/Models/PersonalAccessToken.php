<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PersonalAccessToken extends Model
{
    protected $fillable = [
        'tokenable_type',
        'tokenable_id',
        'name',
        'token',
        'abilities',
        'last_used_at',
        'expires_at',
    ];

    protected $casts = [
        'abilities' => 'array',
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    protected $hidden = [
        'token',
    ];

    public function tokenable(): MorphTo
    {
        return $this->morphTo();
    }

    public static function findToken(?string $bearerToken): ?self
    {
        if (!$bearerToken || !str_contains($bearerToken, '|')) {
            if ($bearerToken) {
                return static::where('token', hash('sha256', $bearerToken))->first();
            }
            return null;
        }

        [$id, $plainText] = explode('|', $bearerToken, 2);
        $instance = static::find($id);

        if (!$instance) {
            return null;
        }

        return hash_equals($instance->token, hash('sha256', $plainText)) ? $instance : null;
    }
}
