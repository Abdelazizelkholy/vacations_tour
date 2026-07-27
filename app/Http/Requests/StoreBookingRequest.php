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
            'package_id'    => ['required', 'integer', 'exists:packages,id'],
            'customer_name' => ['required', 'string', 'min:2', 'max:255'],
            'phone_number'  => ['required', 'string', 'regex:/^([0-9\s\-\+\(\)]*)$/', 'min:8', 'max:20'],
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
