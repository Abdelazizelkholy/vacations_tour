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
            'package_id'      => ['required', 'integer', 'exists:packages,id'],
            'customer_name'   => ['required', 'string', 'min:2', 'max:255'],
            'phone_number'    => ['required', 'string', 'regex:/^([0-9\s\-\+\(\)]*)$/', 'min:8', 'max:20'],
            'email'           => ['nullable', 'email', 'max:255'],
            'room_type'       => ['nullable', 'string', 'max:255'],
            'trip_date'       => ['nullable', 'date'],
            'rooms_count'     => ['nullable', 'integer', 'min:1', 'max:20'],
            'adults_count'    => ['nullable', 'integer', 'min:0', 'max:50'],
            'children_count'  => ['nullable', 'integer', 'min:0', 'max:50'],
            'children_ages'   => ['nullable', 'array', 'max:50'],
            'children_ages.*' => ['integer', 'min:0', 'max:17'],
            'notes'           => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'package_id.exists'   => 'The selected vacation package is invalid.',
            'phone_number.regex'  => 'Please enter a valid phone number.',
        ];
    }
}
