<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    public function __construct(
        protected EtaService $etaService,
        protected AuditService $auditService,
        protected NotificationService $notificationService
    ) {}

    public function canTransition(string $fromStatus, string $toStatus): bool
    {
        $transitions = config('saskeh.lifecycle.transitions', []);
        $allowed = $transitions[$fromStatus] ?? [];

        return in_array($toStatus, $allowed, true);
    }

    public function assertValidTransition(Shipment $shipment, string $toStatus): void
    {
        if ($shipment->isTerminal()) {
            throw ValidationException::withMessages([
                'status' => "Shipment {$shipment->shipment_number} is in terminal status {$shipment->current_status} and cannot transition to {$toStatus}.",
            ]);
        }

        if (!$this->canTransition($shipment->current_status, $toStatus)) {
            $allowed = config("saskeh.lifecycle.transitions.{$shipment->current_status}", []);
            $allowedText = empty($allowed) ? 'none' : implode(', ', $allowed);

            throw ValidationException::withMessages([
                'status' => "Invalid status transition from {$shipment->current_status} to {$toStatus}. Allowed next statuses: {$allowedText}.",
            ]);
        }
    }

    public function queryShipments(User $user, array $filters = []): Builder
    {
        $query = Shipment::with(['customer', 'carrier', 'vessel', 'origin', 'destination', 'latestTrackingEvent', 'openExceptions']);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $q) use ($search) {
                $q->where('shipment_number', 'like', "%{$search}%")
                    ->orWhere('cargo_type', 'like', "%{$search}%")
                    ->orWhereHas('customer', function (Builder $sub) use ($search) {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhere('company_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('carrier', function (Builder $sub) use ($search) {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('origin', function (Builder $sub) use ($search) {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhere('city', 'like', "%{$search}%")
                            ->orWhere('country', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('destination', function (Builder $sub) use ($search) {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhere('city', 'like', "%{$search}%")
                            ->orWhere('country', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        if (!empty($filters['shipment_number'])) {
            $num = trim($filters['shipment_number']);
            $query->where('shipment_number', 'like', "%{$num}%");
        }

        if (!empty($filters['status'])) {
            $query->where('current_status', $filters['status']);
        }

        if (!empty($filters['carrier_id'])) {
            $query->where('carrier_id', (int) $filters['carrier_id']);
        }

        if (!empty($filters['origin_id'])) {
            $query->where('origin_id', (int) $filters['origin_id']);
        }

        if (!empty($filters['destination_id'])) {
            $query->where('destination_id', (int) $filters['destination_id']);
        }

        if (isset($filters['delayed']) && $filters['delayed'] !== '' && $filters['delayed'] !== null) {
            $isDelayed = filter_var($filters['delayed'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isDelayed !== null) {
                $query->where('is_delayed', $isDelayed);
            }
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('expected_departure', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('expected_arrival', '<=', $filters['date_to']);
        }

        $allowedSorts = [
            'created_at',
            'shipment_number',
            'expected_departure',
            'expected_arrival',
            'estimated_arrival',
            'current_status',
            'delay_hours',
            'shipping_cost',
            'total_weight',
        ];
        $sortBy = in_array($filters['sort_by'] ?? '', $allowedSorts, true) ? $filters['sort_by'] : 'created_at';
        $sortDir = strtolower($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sortBy, $sortDir)->orderBy('id', 'desc');
    }

    public function paginateShipments(User $user, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return $this->queryShipments($user, $filters)->paginate($perPage)->withQueryString();
    }

    public function createShipment(array $data, User $actor, ?string $ipAddress = null): Shipment
    {
        return DB::transaction(function () use ($data, $actor, $ipAddress) {
            $origin = Location::findOrFail($data['origin_id']);
            $expectedDep = Carbon::parse($data['expected_departure']);
            $expectedArr = Carbon::parse($data['expected_arrival']);
            $estimatedArr = !empty($data['estimated_arrival'])
                ? Carbon::parse($data['estimated_arrival'])
                : $expectedArr->copy();

            $shipmentNumber = !empty($data['shipment_number'])
                ? strtoupper(trim($data['shipment_number']))
                : $this->generateShipmentNumber();

            $shipment = new Shipment([
                'shipment_number' => $shipmentNumber,
                'customer_id' => $data['customer_id'],
                'carrier_id' => $data['carrier_id'],
                'vessel_id' => $data['vessel_id'] ?? null,
                'origin_id' => $data['origin_id'],
                'destination_id' => $data['destination_id'],
                'cargo_type' => $data['cargo_type'],
                'transport_mode' => $data['transport_mode'] ?? 'Sea Freight',
                'total_packages' => $data['total_packages'] ?? 1,
                'total_weight' => $data['total_weight'],
                'total_volume' => $data['total_volume'] ?? round(((float) $data['total_weight']) * 0.0035, 2),
                'shipping_cost' => $data['shipping_cost'] ?? 0,
                'currency' => $data['currency'] ?? 'USD',
                'expected_departure' => $expectedDep,
                'expected_arrival' => $expectedArr,
                'estimated_arrival' => $estimatedArr,
                'current_status' => 'CREATED',
                'delay_threshold_hours' => $data['delay_threshold_hours'] ?? config('saskeh.delay.threshold_hours', 0),
                'delay_reason' => $data['delay_reason'] ?? null,
                'special_instructions' => $data['special_instructions'] ?? null,
                'created_by' => $actor->id,
            ]);

            $delayEval = $this->etaService->applyDelayEvaluation($shipment, false);
            $shipment->save();

            // Create shipment items if supplied, otherwise create primary item
            if (!empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $item) {
                    ShipmentItem::create([
                        'shipment_id' => $shipment->id,
                        'item_name' => $item['item_name'],
                        'description' => $item['description'] ?? null,
                        'quantity' => $item['quantity'] ?? 1,
                        'unit' => $item['unit'] ?? 'Cartons',
                        'weight' => $item['weight'] ?? 0,
                        'dimensions' => $item['dimensions'] ?? null,
                        'declared_value' => $item['declared_value'] ?? 0,
                        'hs_code' => $item['hs_code'] ?? null,
                    ]);
                }
            } else {
                ShipmentItem::create([
                    'shipment_id' => $shipment->id,
                    'item_name' => $shipment->cargo_type . ' Primary Consignment',
                    'description' => 'Consignment registered under SASKEH CARGO global freight.',
                    'quantity' => $shipment->total_packages,
                    'unit' => 'Cartons',
                    'weight' => $shipment->total_weight,
                    'dimensions' => '120x100x140 cm',
                    'declared_value' => round($shipment->shipping_cost * 2.5, 2),
                    'hs_code' => '8504.40.90',
                ]);
            }

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => 'CREATED',
                'location_id' => $origin->id,
                'location_name' => $origin->name,
                'latitude' => $origin->latitude,
                'longitude' => $origin->longitude,
                'event_time' => Carbon::now(),
                'description' => 'Shipment created and registered in SASKEH CARGO.',
                'is_exception' => false,
                'created_by' => $actor->id,
            ]);

            $this->notificationService->notifyShipmentStakeholders(
                $shipment,
                "Shipment Created: {$shipment->shipment_number}",
                "New shipment {$shipment->shipment_number} ({$shipment->cargo_type}) has been created.",
                'status_change',
                $actor->id
            );

            if ($delayEval['is_delayed']) {
                $this->notificationService->notifyShipmentStakeholders(
                    $shipment,
                    "Shipment Delay Alert: {$shipment->shipment_number}",
                    $delayEval['reason'],
                    'delay',
                    $actor->id
                );
            }

            $this->auditService->log(
                'CREATE_SHIPMENT',
                'Shipment',
                $shipment->id,
                null,
                $shipment->toArray(),
                $actor->id,
                $ipAddress
            );

            return $shipment->fresh(['customer', 'carrier', 'vessel', 'origin', 'destination', 'items', 'trackingEvents']);
        });
    }

    public function updateShipment(Shipment $shipment, array $data, User $actor, ?string $ipAddress = null): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor, $ipAddress) {
            $oldValues = $shipment->toArray();
            $wasDelayed = (bool) $shipment->is_delayed;
            $oldStatus = $shipment->current_status;

            if (isset($data['current_status']) && $data['current_status'] !== $shipment->current_status) {
                $this->assertValidTransition($shipment, $data['current_status']);
            } elseif ($shipment->isTerminal() && !empty($data)) {
                // Prevent mutating terminal status or arrival once delivered/cancelled
                if (isset($data['current_status']) && $data['current_status'] !== $shipment->current_status) {
                    $this->assertValidTransition($shipment, $data['current_status']);
                }
            }

            $updatable = collect($data)->only([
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
                'delay_threshold_hours',
                'delay_reason',
                'special_instructions',
            ])->toArray();

            $shipment->fill($updatable);

            if (isset($data['current_status']) && $data['current_status'] === 'DELIVERED' && !$shipment->actual_arrival) {
                $shipment->actual_arrival = Carbon::now();
            }

            $delayEval = $this->etaService->applyDelayEvaluation($shipment, false);
            $shipment->save();

            // Append immutable tracking event if status changed via shipment edit
            if ($oldStatus !== $shipment->current_status) {
                $loc = $shipment->current_status === 'DELIVERED'
                    ? $shipment->destination
                    : $shipment->origin;

                TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'status' => $shipment->current_status,
                    'location_id' => $loc?->id,
                    'location_name' => $loc?->name ?? 'Operations Center',
                    'latitude' => $loc?->latitude,
                    'longitude' => $loc?->longitude,
                    'event_time' => Carbon::now(),
                    'description' => "Shipment status updated from {$oldStatus} to {$shipment->current_status}.",
                    'is_exception' => $shipment->current_status === 'EXCEPTION',
                    'created_by' => $actor->id,
                ]);

                $this->notificationService->notifyShipmentStakeholders(
                    $shipment,
                    "Status Updated: {$shipment->shipment_number}",
                    "Shipment {$shipment->shipment_number} status changed from {$oldStatus} to {$shipment->current_status}.",
                    'status_change',
                    $actor->id
                );
            }

            if (!$wasDelayed && $delayEval['is_delayed']) {
                $this->notificationService->notifyShipmentStakeholders(
                    $shipment,
                    "Shipment Delayed ({$delayEval['delay_severity']}): {$shipment->shipment_number}",
                    $delayEval['reason'],
                    'delay',
                    $actor->id
                );
            }

            $this->auditService->log(
                'UPDATE_SHIPMENT',
                'Shipment',
                $shipment->id,
                $oldValues,
                $shipment->fresh()->toArray(),
                $actor->id,
                $ipAddress
            );

            return $shipment->fresh(['customer', 'carrier', 'vessel', 'origin', 'destination', 'items', 'trackingEvents', 'exceptions']);
        });
    }

    public function deleteShipment(Shipment $shipment, User $actor, ?string $ipAddress = null): void
    {
        DB::transaction(function () use ($shipment, $actor, $ipAddress) {
            $oldValues = $shipment->toArray();
            $id = $shipment->id;

            $shipment->delete();

            $this->auditService->log(
                'DELETE_SHIPMENT',
                'Shipment',
                $id,
                $oldValues,
                null,
                $actor->id,
                $ipAddress
            );
        });
    }

    public function generateShipmentNumber(): string
    {
        $prefix = 'SKH-' . date('Y') . '-';
        do {
            $number = $prefix . str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
        } while (Shipment::where('shipment_number', $number)->exists());

        return $number;
    }
}
