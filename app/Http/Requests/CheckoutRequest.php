<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function messages(): array
    {
        return ['postal_code.regex' => 'Enter a four-digit Bulgarian postal code.', 'country.in' => 'Delivery is available within Bulgaria only.', 'demo_acknowledged.accepted' => 'Confirm that you understand this is a demo order.'];
    }

    public function rules(): array
    {
        return [
            'checkout_key' => ['required', 'uuid'], 'email' => ['required', 'email', 'max:255'],
            'full_name' => ['required', 'string', 'max:120'], 'phone' => ['nullable', 'string', 'max:30'],
            'address_line_1' => ['required', 'string', 'max:180'], 'address_line_2' => ['nullable', 'string', 'max:180'],
            'city' => ['required', 'string', 'max:100'], 'postal_code' => ['required', 'regex:/^[0-9]{4}$/'],
            'country' => ['required', Rule::in([config('store.delivery_country')])],
            'payment_outcome' => ['sometimes', Rule::in(['approve', 'decline'])], 'demo_acknowledged' => ['accepted'],
        ];
    }
}
