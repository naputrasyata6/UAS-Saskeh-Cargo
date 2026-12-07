<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;

class NotificationService
{
    public function notify(
        User|int $user,
        string $title,
        string $message,
        string $type = 'system',
        ?int $shipmentId = null
    ): Notification {
        $userId = $user instanceof User ? $user->id : $user;

        return Notification::create([
            'user_id' => $userId,
            'shipment_id' => $shipmentId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'is_read' => false,
        ]);
    }

    public function notifyShipmentStakeholders(
        Shipment $shipment,
        string $title,
        string $message,
        string $type = 'status_change',
        ?int $actorId = null
    ): void {
        $recipientIds = collect([$shipment->customer_id]);

        $opsIds = User::whereIn('role', ['admin', 'operator'])->pluck('id');
        $recipientIds = $recipientIds->merge($opsIds)->filter()->unique();

        foreach ($recipientIds as $recipientId) {
            // Always notify customer; notify ops when triggered by others or for delays/exceptions
            if ($actorId && (int) $recipientId === (int) $actorId && (int) $recipientId !== (int) $shipment->customer_id) {
                continue;
            }

            $this->notify((int) $recipientId, $title, $message, $type, $shipment->id);
        }
    }
}
