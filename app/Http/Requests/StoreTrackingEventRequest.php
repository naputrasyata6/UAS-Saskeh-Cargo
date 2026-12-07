<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTrackingEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shipment = $this->route('shipment');
        return $shipment && ($this->user()?->can('addTracking', $shipment) ?? false);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'max:50'],
            'transport_mode' => ['nullable', 'in:SEA,LAND,AIR'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'location_name' => ['required', 'string', 'max:150'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'event_time' => ['nullable', 'date'],
            'estimated_arrival' => ['nullable', 'date'],
            'description' => ['required', 'string', 'max:1000'],
            'is_exception' => ['nullable', 'boolean'],
        ];
    }
}
