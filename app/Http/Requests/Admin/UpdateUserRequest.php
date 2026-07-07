<?php

namespace App\Http\Requests\Admin;

use App\Rules\UniqueEncrypted;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('edit users')
            || $this->user()->can('edit own group users');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', (new UniqueEncrypted('users', 'email_hash'))->ignore($this->route('user')->id)],
            'password' => ['nullable', 'min:' . setting('password_min_length', 8), 'confirmed'],
            'group_id' => ['nullable', 'exists:groups,id'],
            'role' => ['required', 'exists:roles,name'],
            'willing_to_drive' => ['boolean'],
            'car_seats' => ['required_if:willing_to_drive,true', 'nullable', 'integer', 'min:1', 'max:' . setting('max_user_car_seats', 9)],
            'mpg' => ['required_if:willing_to_drive,true', 'nullable', 'numeric', 'min:' . setting('min_mpg', 10), 'max:' . setting('max_mpg_admin', 150)],
            'is_active' => ['boolean'],
        ];
    }
}
