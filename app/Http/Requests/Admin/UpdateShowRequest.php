<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateShowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'                => ['required', 'string', 'max:255'],
            'location_name'       => ['required', 'string', 'max:255'],
            'location_address'    => ['required', 'string', 'max:255'],
            'start_date'          => ['required', 'date'],
            'end_date'            => ['required', 'date', 'after_or_equal:start_date'],
            'max_attendees'       => ['nullable', 'integer', 'min:1'],
            'public_from'         => ['required', 'date'],
            'auto_enrol_groups'    => ['boolean'],
            'is_active'            => ['boolean'],
            'sort_days_before'     => ['required', 'integer', 'min:1', 'max:365'],
            'reminder_days_before' => ['nullable', 'integer', 'min:1', 'max:365'],
            'applicable_groups'    => ['nullable', 'array'],
            'applicable_groups.*'  => ['exists:groups,id'],
        ];
    }
}
