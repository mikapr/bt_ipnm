<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ShowCalendarRequest extends FormRequest
{
    public function rules(): array
    {
        return ['month' => ['nullable', 'date_format:Y-m']];
    }
}
