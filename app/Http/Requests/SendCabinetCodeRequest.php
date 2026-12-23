<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendCabinetCodeRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['phone' => ['required', 'string', 'min:10', 'max:32']];
    }

    public function messages(): array
    {
        return ['phone.required' => 'Укажите телефон, на который оформляли заявку.'];
    }
}
