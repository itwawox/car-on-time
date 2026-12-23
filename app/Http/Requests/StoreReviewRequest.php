<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        if ($this->filled('website')) {
            return [];
        }

        return [
            'author' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['nullable', 'string', 'max:32'],
            'city' => ['nullable', 'string', 'max:80'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['required', 'string', 'min:20', 'max:3000'],
            'car_id' => ['nullable', 'exists:cars,id'],
            'pd_consent' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'body.min' => 'Расскажите чуть подробнее — хотя бы пару предложений.',
            'pd_consent.accepted' => 'Нужно согласие на обработку данных и публикацию отзыва.',
        ];
    }

    public function attributes(): array
    {
        return ['author' => 'имя', 'rating' => 'оценка', 'body' => 'отзыв'];
    }
}
