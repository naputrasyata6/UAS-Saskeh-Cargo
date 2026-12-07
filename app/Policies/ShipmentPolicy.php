<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['admin', 'operator', 'customer'], true);
    }

    public function view(User $user, Shipment $shipment): bool
    {
        if ($user->isOperator()) {
            return true;
        }

        return (int) $shipment->customer_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isOperator();
    }

    public function update(User $user, Shipment $shipment): bool
    {
        return $user->isOperator();
    }

    public function delete(User $user, Shipment $shipment): bool
    {
        return $user->isOperator();
    }

    public function addTracking(User $user, Shipment $shipment): bool
    {
        return $user->isOperator();
    }

    public function manageException(User $user, Shipment $shipment): bool
    {
        return $user->isOperator();
    }
}
