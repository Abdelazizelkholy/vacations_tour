<?php

namespace App\Http\Requests;

use App\Models\PackageHotel;
use App\Support\PaymentOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'package_hotel_id' => ['nullable', 'integer', Rule::exists('package_hotels', 'id')->where('package_id', $this->input('package_id'))],
            'package_departure_id' => ['nullable', 'integer', Rule::exists('package_departures', 'id')->where('package_id', $this->input('package_id'))],
            'customer_name'   => ['required', 'string', 'min:2', 'max:255'],
            'phone_number'    => ['required', 'string', 'regex:/^([0-9\s\-\+\(\)]*)$/', 'min:8', 'max:20'],
            'email'           => ['nullable', 'email', 'max:255'],
            'room_type'       => ['nullable', 'string', 'max:255'],
            'occupancy'       => ['nullable', Rule::in([PackageHotel::OCCUPANCY_DOUBLE, PackageHotel::OCCUPANCY_SINGLE])],
            'trip_date'       => ['nullable', 'date'],
            'rooms_count'     => ['nullable', 'integer', 'min:1', 'max:20'],
            'adults_count'    => ['nullable', 'integer', 'min:0', 'max:50'],
            'children_count'  => ['nullable', 'integer', 'min:0', 'max:50'],
            'children_ages'   => ['nullable', 'array', 'max:50'],
            'children_ages.*' => ['integer', 'min:0', 'max:17'],
            'extra_ids'       => ['nullable', 'array', 'max:50'],
            'extra_ids.*'     => ['integer', 'distinct', Rule::exists('package_extras', 'id')->where('package_id', $this->input('package_id'))],
            'notes'           => ['nullable', 'string', 'max:1000'],
            'payment_method'  => [Rule::requiredIf(fn () => PaymentOptions::enabled() !== []), 'nullable', Rule::in(PaymentOptions::enabled())],
        ];
    }

    public function messages(): array
    {
        return [
            'package_id.exists'   => 'The selected vacation package is invalid.',
            'phone_number.regex'  => 'Please enter a valid phone number.',
            'package_hotel_id.exists' => __('برجاء اختيار فندق من فنادق الرحلة.'),
            'package_departure_id.exists' => __('برجاء اختيار موعد من مواعيد الرحلة.'),
            'payment_method.required' => __('برجاء اختيار طريقة الدفع.'),
            'payment_method.in' => __('برجاء اختيار طريقة الدفع.'),
        ];
    }
}
