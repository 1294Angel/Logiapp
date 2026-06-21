<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'willing_to_drive' => ['boolean'],
            'car_seats' => ['required_if:willing_to_drive,true', 'integer', 'min:1', 'max:9'],
            'mpg' => ['required_if:willing_to_drive,true', 'numeric', 'min:10', 'max:150'],
        ];
    }
}
