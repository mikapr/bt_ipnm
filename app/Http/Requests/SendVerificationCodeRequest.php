<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendVerificationCodeRequest extends FormRequest
{
    use NormalizesPhone;

    public function rules(): array
    {
        return ['phone' => ['required', 'string', 'regex:/^\+7\d{10}$/']];
    }
}
