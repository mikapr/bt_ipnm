<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateScheduleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'mode' => ['required', 'in:individual,group'],
            'capacity' => ['required_if:mode,group', 'integer', 'min:1', 'max:100'],
            'working_hours' => ['required', 'array', 'size:7'],
            'working_hours.*.enabled' => ['required', 'boolean'],
            'working_hours.*.start' => ['required', 'date_format:H:i'],
            'working_hours.*.end' => ['required', 'date_format:H:i', 'after:working_hours.*.start'],
        ];
    }
}
