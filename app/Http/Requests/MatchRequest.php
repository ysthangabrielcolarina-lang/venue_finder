<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// Checks the "Find my best match" form. Every box is optional.
class MatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'guests' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['integer', 'exists:amenities,id'],
            'barangays' => ['nullable', 'array'],
            'barangays.*' => ['integer', 'exists:barangays,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'guests.min' => 'Enter at least 1 guest.',
            'guests.max' => 'No venue in the list holds more than 5,000 guests.',
            'budget.min' => 'The budget cannot be negative.',
        ];
    }
}