<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBookingDetailsRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'customer_name' => ['nullable', 'string', 'max:120'],
            'contact' => ['nullable', 'array'],
            'contact.*' => ['in:call,whatsapp,telegram,max'],
            'extras' => ['nullable', 'array'],
            'extras.*' => ['integer', 'exists:extras,id'],
            'promo_code' => ['nullable', 'string', 'max:40'],
        ];
    }
}
