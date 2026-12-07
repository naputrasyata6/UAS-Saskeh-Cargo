<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vessel extends Model
{
    use HasFactory;

    protected $fillable = [
        'mmsi',
        'imo',
        'name',
        'callsign',
        'vessel_type',
        'ais_type_code',
        'flag_country',
        'flag_code',
        'latitude',
        'longitude',
        'speed_knots',
        'course',
        'heading',
        'nav_status',
        'ais_nav_status_code',
        'origin_port',
        'destination_port',
        'destination_locode',
        'eta',
        'draught',
        'length',
        'width',
        'region',
        'data_source',
        'ais_provider',
        'last_ais_at',
        'raw_payload',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'speed_knots' => 'float',
        'course' => 'float',
        'heading' => 'integer',
        'ais_type_code' => 'integer',
        'ais_nav_status_code' => 'integer',
        'draught' => 'float',
        'length' => 'integer',
        'width' => 'integer',
        'eta' => 'datetime',
        'last_ais_at' => 'datetime',
        'raw_payload' => 'array',
    ];

    public function positions(): HasMany
    {
        return $this->hasMany(VesselPosition::class)->orderBy('recorded_at', 'asc')->orderBy('id', 'asc');
    }

    public function recentPositions(): HasMany
    {
        return $this->hasMany(VesselPosition::class)->orderByDesc('recorded_at')->orderByDesc('id');
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    /**
     * Determine whether this vessel's AIS signal is stale based on configured threshold.
     */
    public function isStale(?int $staleMinutes = null): bool
    {
        if ($this->data_source === 'demonstration' || $this->data_source === 'historical') {
            return false;
        }

        if (!$this->last_ais_at) {
            return true;
        }

        $minutes = $staleMinutes ?? (int) config('services.ais.stale_minutes', 30);

        return $this->last_ais_at->lt(Carbon::now()->subMinutes($minutes));
    }

    /**
     * Honest data freshness state: live | stale | historical | demonstration.
     */
    public function freshnessStatus(?int $staleMinutes = null): string
    {
        if ($this->data_source === 'demonstration') {
            return 'demonstration';
        }

        if ($this->data_source === 'historical') {
            return 'historical';
        }

        return $this->isStale($staleMinutes) ? 'stale' : 'live';
    }

    /**
     * Never claim a vessel is actively underway unless it has fresh live AIS telemetry.
     */
    public function effectiveMovementState(?int $staleMinutes = null): string
    {
        $freshness = $this->freshnessStatus($staleMinutes);
        if ($freshness === 'stale') {
            return 'Stale Signal';
        }
        if ($freshness === 'demonstration') {
            return 'Demo Reference';
        }
        if ($freshness === 'historical') {
            return 'Historical Record';
        }

        $nav = strtolower((string) $this->nav_status);
        if (in_array($this->ais_nav_status_code, [1, 5], true)
            || str_contains($nav, 'moored')
            || str_contains($nav, 'anchor')
            || str_contains($nav, 'berth')
            || ($this->speed_knots !== null && $this->speed_knots <= 0.5)) {
            return 'In Port / Moored';
        }

        if ($this->speed_knots !== null && $this->speed_knots > 0.5) {
            return 'Underway';
        }

        return $this->nav_status ?: 'Unknown';
    }
}
