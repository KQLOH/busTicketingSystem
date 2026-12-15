<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trip_id'       => ['required', 'integer', 'exists:trips,id'],
            'customer_name' => ['required', 'string', 'min:2', 'max:100'],
            'seats'         => ['required', 'array', 'min:1', 'max:5'],
            'seats.*'       => ['required', 'string', 'regex:/^([1-9]|10)[A-D]$/', 'distinct'],
            'notes'         => ['nullable', 'string', 'max:2000'],
        ];
    }
}
