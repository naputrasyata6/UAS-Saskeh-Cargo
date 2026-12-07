<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected EtaService $etaService,
        protected AuditService $auditService,
        protected NotificationService $notificationService
    ) {}

    /**
     * Append a new chronological tracking event without ever overwriting prior events.
     */
    public function addEvent(Shipment $shipment, array $data, User $actor, ?string $ipAddress = null): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor, $ipAddress) {
            $targetStatus = strtoupper(trim($data['status']));

            // Enforce backend status transition rules
            $this->shipmentService->assertValidTransition($shipment, $targetStatus);

            $eventTime = !empty($data['event_time'])
                ? Carbon::parse($data['event_time'])
                : Carbon::now();

            // Enforce chronological ordering against latest event
            $latestEvent = $shipment->trackingEvents()->reorder('event_time', 'desc')->orderBy('id', 'desc')->first();
            if ($latestEvent && $eventTime->lt($latestEvent->event_time)) {
                throw ValidationException::withMessages([
                    'event_time' => "Event time ({$eventTime->toDateTimeString()}) cannot be earlier than the latest recorded event ({$latestEvent->event_time->toDateTimeString()}).",
                ]);
            }

            $location = !empty($data['location_id']) ? Location::find($data['location_id']) : null;
            $locationName = $data['location_name'] ?? $location?->name ?? 'Transit Waypoint';
            $latitude = $data['latitude'] ?? $location?->latitude;
            $longitude = $data['longitude'] ?? $location?->longitude;

            $event = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => $targetStatus,
                'transport_mode' => !empty($data['transport_mode']) ? strtoupper(trim((string) $data['transport_mode'])) : null,
                'location_id' => $location?->id,
                'location_name' => $locationName,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'event_time' => $eventTime,
                'description' => $data['description'],
                'is_exception' => (bool) ($data['is_exception'] ?? $targetStatus === 'EXCEPTION'),
                'created_by' => $actor->id,
            ]);

            $oldStatus = $shipment->current_status;
            $wasDelayed = (bool) $shipment->is_delayed;
            $oldShipmentValues = ['current_status' => $oldStatus, 'estimated_arrival' => $shipment->estimated_arrival?->toIso8601String()];

            $shipment->current_status = $targetStatus;
            if (in_array($targetStatus, ['PICKED_UP', 'IN_TRANSIT'], true) && !$shipment->actual_departure) {
                $shipment->actual_departure = $eventTime;
            }
            if ($targetStatus === 'DELIVERED') {
                $shipment->actual_arrival = $eventTime;
            }
            if (!empty($data['estimated_arrival'])) {
                $shipment->estimated_arrival = Carbon::parse($data['estimated_arrival']);
            }

            $delayEval = $this->etaService->applyDelayEvaluation($shipment, false);
            $shipment->save();

            $this->notificationService->notifyShipmentStakeholders(
                $shipment,
                "Tracking Update: {$shipment->shipment_number}",
                "Shipment {$shipment->shipment_number} reached {$locationName} with status {$targetStatus}.",
                $event->is_exception ? 'exception' : 'status_change',
                $actor->id
            );

            if (!$wasDelayed && $delayEval['is_delayed']) {
                $this->notificationService->notifyShipmentStakeholders(
                    $shipment,
                    "Delay Detected ({$delayEval['delay_severity']}): {$shipment->shipment_number}",
                    $delayEval['reason'],
                    'delay',
                    $actor->id
                );
            }

            $this->auditService->log(
                'ADD_TRACKING_EVENT',
                'TrackingEvent',
                $event->id,
                $oldShipmentValues,
                [
                    'status' => $targetStatus,
                    'location_name' => $locationName,
                    'event_time' => $eventTime->toDateTimeString(),
                ],
                $actor->id,
                $ipAddress
            );

            return $event->fresh(['location', 'creator']);
        });
    }
}
