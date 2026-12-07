<?php

namespace App\Models;

use App\Services\EtaService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Shipment extends Model
{
    use HasFactory;

    protected $fillable = [
        'shipment_number',
        'customer_id',
        'carrier_id',
        'vessel_id',
        'origin_id',
        'destination_id',
        'cargo_type',
        'transport_mode',
        'total_packages',
        'total_weight',
        'total_volume',
        'shipping_cost',
        'currency',
        'expected_departure',
        'actual_departure',
        'expected_arrival',
        'estimated_arrival',
        'actual_arrival',
        'current_status',
        'is_delayed',
        'delay_hours',
        'delay_severity',
        'delay_threshold_hours',
        'delay_reason',
        'special_instructions',
        'created_by',
    ];

    protected $casts = [
        'expected_departure' => 'datetime',
        'actual_departure' => 'datetime',
        'expected_arrival' => 'datetime',
        'estimated_arrival' => 'datetime',
        'actual_arrival' => 'datetime',
        'is_delayed' => 'boolean',
        'total_packages' => 'integer',
        'total_weight' => 'float',
        'total_volume' => 'float',
        'shipping_cost' => 'float',
        'delay_hours' => 'integer',
        'delay_threshold_hours' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('event_time', 'asc')->orderBy('id', 'asc');
    }

    public function latestTrackingEvent(): HasOne
    {
        return $this->hasOne(TrackingEvent::class)->latestOfMany('event_time');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)->orderBy('detected_at', 'desc');
    }

    public function openExceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)->where('status', '!=', 'RESOLVED');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function isTerminal(): bool
    {
        return in_array($this->current_status, config('saskeh.lifecycle.terminal_statuses', ['DELIVERED', 'CANCELLED']), true);
    }

    public function checkAndApplyDelayRules(): void
    {
        app(EtaService::class)->applyDelayEvaluation($this);
    }
}
