<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBookingStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Unknown values are rejected by the service as an invalid transition (400).
    public function rules(): array
    {
        return ['status' => ['required', 'string']];
    }
}
