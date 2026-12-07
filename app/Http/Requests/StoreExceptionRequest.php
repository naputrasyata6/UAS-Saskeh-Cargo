<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOperator() ?? false;
    }

    public function rules(): array
    {
        $types = config('saskeh.exception_types', []);

        return [
            'shipment_id' => ['required', 'exists:shipments,id'],
            'exception_type' => ['required', Rule::in($types)],
            'severity' => ['required', 'in:LOW,MEDIUM,HIGH'],
            'detected_at' => ['nullable', 'date'],
            'notes' => ['required', 'string', 'max:1000'],
        ];
    }
}
