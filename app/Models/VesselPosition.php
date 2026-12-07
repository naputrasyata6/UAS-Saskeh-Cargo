<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VesselPosition extends Model
{
    use HasFactory;

    protected $fillable = [
        'vessel_id',
        'latitude',
        'longitude',
        'speed_knots',
        'course',
        'heading',
        'nav_status',
        'destination_port',
        'data_source',
        'ais_provider',
        'recorded_at',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'speed_knots' => 'float',
        'course' => 'float',
        'heading' => 'integer',
        'recorded_at' => 'datetime',
    ];

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }
}
