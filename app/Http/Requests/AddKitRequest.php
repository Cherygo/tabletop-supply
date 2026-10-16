<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddKitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['selections' => ['required', 'array', 'max:20'], 'selections.*' => ['required', 'integer', 'min:1']];
    }
}
