<?php

namespace App\Http\Requests;

use App\Models\Lead;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreLeadRequest extends FormRequest
{
    /** @return array<string, list<string|Closure>> */
    public function rules(): array
    {
        if ($this->filled('website')) {
            return [];
        }

        return [
            'type' => ['required', 'in:callback,corporate,owner'],
            'phone' => ['required', 'string', 'min:10', 'max:32', function (string $attribute, mixed $value, Closure $fail): void {
                if (strlen(preg_replace('/\D/', '', (string) $value)) < 10) {
                    $fail('Проверьте номер телефона — не хватает цифр.');
                }
            }],
            'name' => ['nullable', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:160'],
            'inn' => ['nullable', 'string', 'max:20'],
            'message' => ['nullable', 'string', 'max:2000'],
            'details' => ['nullable', 'array'],
            'details.owner_kind' => ['nullable', 'in:'.implode(',', array_keys(Lead::OWNER_KINDS))],
            'details.city' => ['nullable', 'string', 'max:80'],
            'details.car' => ['nullable', 'string', 'max:120'],
            'details.year' => ['nullable', 'integer', 'between:1990,'.(now()->year + 1)],
            'details.gearbox' => ['nullable', 'in:at,mt'],
            'details.cars_count' => ['nullable', 'integer', 'between:1,500'],
            'pd_consent' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'pd_consent.accepted' => 'Отметьте согласие на обработку персональных данных.',
            'phone.required' => 'Укажите телефон — перезвоним на него.',
            'phone.min' => 'Проверьте номер телефона — не хватает цифр.',
            'details.year.between' => 'Проверьте год выпуска.',
        ];
    }
}
