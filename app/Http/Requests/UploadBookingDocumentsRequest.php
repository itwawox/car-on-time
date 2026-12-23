<?php

namespace App\Http\Requests;

use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;

class UploadBookingDocumentsRequest extends FormRequest
{
    public Booking $booking;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $this->booking = Booking::query()->where('public_token', $this->route('token'))->firstOrFail();
        abort_unless($this->booking->acceptsDocuments(), 422, 'Документы по этой заявке больше не принимаем.');

        $rules = ['documents_consent' => ['accepted']];
        foreach (array_keys(Booking::DOCUMENTS) as $type) {
            $rules['docs.'.$type] = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,heic,heif,pdf', 'max:10240'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'documents_consent.accepted' => 'Нужно согласие на обработку документов.',
            'docs.*.mimes' => 'Подойдёт фото (JPG, PNG, HEIC) или PDF.',
            'docs.*.max' => 'Файл больше 10 МБ — сфотографируйте ещё раз или сожмите.',
        ];
    }
}
