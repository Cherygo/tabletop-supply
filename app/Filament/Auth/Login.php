<?php

namespace App\Filament\Auth;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Support\Str;

class Login extends \Filament\Auth\Pages\Login
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')->label('Username or email')->required()->maxLength(255)->autocomplete('username')->autofocus();
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        $login = Str::lower(trim($data['email']));

        return [str_contains($login, '@') ? 'email' : 'username' => $login, 'password' => $data['password'], 'is_admin' => true];
    }
}
