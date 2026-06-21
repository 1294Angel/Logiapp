<?php

namespace App\Http\Requests\Admin;

use App\Rules\UniqueEncrypted;
use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create users');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', new UniqueEncrypted('users', 'email_hash')],
            'password' => ['required', 'min:8', 'confirmed'],
            'group_id' => ['nullable', 'exists:groups,id'],
            'role' => ['required', 'exists:roles,name'],
            'willing_to_drive' => ['boolean'],
            'car_seats' => ['required_if:willing_to_drive,true', 'nullable', 'integer', 'min:1', 'max:9'],
            'mpg' => ['required_if:willing_to_drive,true', 'nullable', 'numeric', 'min:10', 'max:150'],
        ];
    }
}
