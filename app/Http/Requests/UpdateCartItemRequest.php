<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('cartItem'));
    }

    public function rules(): array
    {
        return ['quantity' => ['required', 'integer', 'between:1,99']];
    }
}
