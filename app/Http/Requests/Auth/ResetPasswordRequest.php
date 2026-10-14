<?php

namespace App\Http\Requests\Auth;

use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends PasswordResetLinkRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'token' => ['required', 'string', 'max:255'], 'password' => ['required', 'confirmed', 'string', 'max:255', Password::min(12)->letters()->numbers()]];
    }
}
