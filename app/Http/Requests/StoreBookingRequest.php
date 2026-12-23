<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'car_id' => ['required', 'exists:cars,id'],
            'phone' => ['required', 'string', 'min:10', 'max:20', 'regex:/^(?:[^0-9]*[0-9]){10,15}[^0-9]*$/'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'telegram' => ['nullable', 'boolean'],
            'max' => ['nullable', 'boolean'],
            'whatsapp' => ['nullable', 'boolean'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'pickup_location_id' => ['nullable', 'exists:locations,id'],
            'return_location_id' => ['nullable', 'exists:locations,id'],
            'extras' => ['nullable', 'array'],
            'extras.*' => ['integer', 'exists:extras,id'],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'pd_consent' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'pd_consent.accepted' => 'Нужно согласие на обработку персональных данных — без него мы не можем принять заявку.',
            'phone.required' => 'Укажите телефон — по нему подтвердим наличие машины.',
            'phone.regex' => 'Проверьте номер телефона.',
            'phone.min' => 'Проверьте номер телефона — не хватает цифр.',
            'ends_at.after' => 'Дата возврата должна быть позже даты выдачи.',
        ];
    }
}
