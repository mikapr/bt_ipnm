<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BookAppointmentRequest extends FormRequest
{
    use NormalizesPhone;

    public function rules(): array
    {
        return [
            'slot_id' => ['required', 'integer'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^\+7\d{10}$/'],
            'code' => ['required', 'in:0000'],
        ];
    }
}
