<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PickupLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
            'is_default' => ['boolean'],
        ];
    }
}
