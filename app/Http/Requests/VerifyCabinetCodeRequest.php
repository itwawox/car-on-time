<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyCabinetCodeRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['phone' => $this->session()->get('code_sent_to')]);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string'],
            'code' => ['required', 'digits:6'],
        ];
    }

    public function messages(): array
    {
        return ['phone.required' => 'Код устарел. Запросите новый.', 'code.digits' => 'Код — 6 цифр из SMS.'];
    }
}
