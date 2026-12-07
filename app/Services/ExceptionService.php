<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public function __construct(
        protected AuditService $auditService,
        protected NotificationService $notificationService
    ) {}

    public function createException(Shipment $shipment, array $data, User $actor, ?string $ipAddress = null): ShipmentException
    {
        if ($shipment->isTerminal()) {
            throw ValidationException::withMessages([
                'shipment_id' => "Cannot log an exception on a shipment in terminal status {$shipment->current_status}.",
            ]);
        }

        return DB::transaction(function () use ($shipment, $data, $actor, $ipAddress) {
            $detectedAt = !empty($data['detected_at']) ? Carbon::parse($data['detected_at']) : Carbon::now();

            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'exception_type' => $data['exception_type'],
                'severity' => $data['severity'] ?? 'MEDIUM',
                'status' => 'OPEN',
                'detected_at' => $detectedAt,
                'notes' => $data['notes'],
                'created_by' => $actor->id,
            ]);

            if (!in_array($shipment->current_status, ['DELIVERED', 'CANCELLED'], true)) {
                $shipment->current_status = 'EXCEPTION';
                $shipment->save();

                $latestLoc = $shipment->latestTrackingEvent;
                TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'status' => 'EXCEPTION',
                    'location_id' => $latestLoc?->location_id ?? $shipment->origin_id,
                    'location_name' => $latestLoc?->location_name ?? $shipment->origin?->name ?? 'Transit Checkpoint',
                    'latitude' => $latestLoc?->latitude ?? $shipment->origin?->latitude,
                    'longitude' => $latestLoc?->longitude ?? $shipment->origin?->longitude,
                    'event_time' => $detectedAt,
                    'description' => "Exception [{$exception->exception_type} - {$exception->severity}]: {$exception->notes}",
                    'is_exception' => true,
                    'created_by' => $actor->id,
                ]);
            }

            $this->notificationService->notifyShipmentStakeholders(
                $shipment,
                "Exception Alert ({$exception->severity}): {$shipment->shipment_number}",
                "{$exception->exception_type} logged on {$shipment->shipment_number}: {$exception->notes}",
                'exception',
                $actor->id
            );

            $this->auditService->log(
                'CREATE_EXCEPTION',
                'ShipmentException',
                $exception->id,
                null,
                $exception->toArray(),
                $actor->id,
                $ipAddress
            );

            return $exception->fresh(['shipment', 'creator']);
        });
    }

    public function updateException(ShipmentException $exception, array $data, User $actor, ?string $ipAddress = null): ShipmentException
    {
        return DB::transaction(function () use ($exception, $data, $actor, $ipAddress) {
            $oldValues = $exception->toArray();
            $newStatus = $data['status'] ?? $exception->status;

            if ($exception->status === 'RESOLVED' && $newStatus !== 'RESOLVED') {
                throw ValidationException::withMessages([
                    'status' => 'A resolved exception cannot be reopened directly; log a new exception if needed.',
                ]);
            }

            $exception->status = $newStatus;
            if (!empty($data['severity'])) {
                $exception->severity = $data['severity'];
            }
            if (array_key_exists('notes', $data) && $data['notes'] !== null) {
                $exception->notes = $data['notes'];
            }
            if (array_key_exists('resolution_notes', $data)) {
                $exception->resolution_notes = $data['resolution_notes'];
            }

            if ($newStatus === 'RESOLVED') {
                $exception->resolved_at = !empty($data['resolved_at'])
                    ? Carbon::parse($data['resolved_at'])
                    : Carbon::now();
                $exception->resolved_by = $actor->id;

                // Resume shipment to IN_TRANSIT if no other open exceptions remain and currently EXCEPTION
                $shipment = $exception->shipment;
                if ($shipment && $shipment->current_status === 'EXCEPTION') {
                    $remainingOpen = $shipment->exceptions()
                        ->where('id', '!=', $exception->id)
                        ->where('status', '!=', 'RESOLVED')
                        ->count();

                    if ($remainingOpen === 0) {
                        $shipment->current_status = $shipment->is_delayed ? 'DELAYED' : 'IN_TRANSIT';
                        $shipment->save();
                    }
                }
            }

            $exception->save();

            $this->notificationService->notifyShipmentStakeholders(
                $exception->shipment,
                "Exception {$exception->status}: {$exception->shipment->shipment_number}",
                "Exception {$exception->exception_type} on {$exception->shipment->shipment_number} is now {$exception->status}.",
                'exception',
                $actor->id
            );

            $this->auditService->log(
                'UPDATE_EXCEPTION',
                'ShipmentException',
                $exception->id,
                $oldValues,
                $exception->fresh()->toArray(),
                $actor->id,
                $ipAddress
            );

            return $exception->fresh(['shipment', 'creator', 'resolver']);
        });
    }
}
