<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shipment = $this->route('shipment');
        return $shipment && ($this->user()?->can('update', $shipment) ?? false);
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'exists:users,id'],
            'carrier_id' => ['required', 'exists:carriers,id'],
            'vessel_id' => ['nullable', 'exists:vessels,id'],
            'origin_id' => ['required', 'exists:locations,id'],
            'destination_id' => ['required', 'different:origin_id', 'exists:locations,id'],
            'cargo_type' => ['required', 'string', 'max:150'],
            'transport_mode' => ['required', 'in:Sea Freight,Air Freight,Land Transport,Multimodal'],
            'total_packages' => ['required', 'integer', 'min:1'],
            'total_weight' => ['required', 'numeric', 'min:0.1'],
            'total_volume' => ['nullable', 'numeric', 'min:0'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'expected_departure' => ['required', 'date'],
            'expected_arrival' => ['required', 'date', 'after:expected_departure'],
            'estimated_arrival' => ['required', 'date', 'after:expected_departure'],
            'current_status' => ['required', 'string'],
            'delay_reason' => ['nullable', 'string', 'max:1000'],
            'special_instructions' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
