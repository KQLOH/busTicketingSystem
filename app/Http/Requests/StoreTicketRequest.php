<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'       => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'priority'    => ['nullable', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'category'    => ['nullable', Rule::in(['billing', 'technical', 'account', 'other'])],
            'user_id'     => ['required', 'integer', 'exists:users,id'],
        ];
    }
}