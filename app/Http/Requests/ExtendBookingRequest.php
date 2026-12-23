<?php

namespace App\Http\Requests;

use App\Models\Booking;
use App\Support\CustomerSession;
use Illuminate\Foundation\Http\FormRequest;

class ExtendBookingRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        /** @var Booking $booking */
        $booking = $this->route('booking');
        abort_unless(CustomerSession::owns($booking), 404);
        abort_unless($booking->status === 'confirmed' && $booking->ends_at?->isFuture(), 422, 'Эту бронь продлить нельзя.');

        return ['ends_at' => ['required', 'date', 'after:'.$booking->ends_at->format('Y-m-d H:i')]];
    }

    public function messages(): array
    {
        return ['ends_at.after' => 'Новая дата возврата должна быть позже текущей.'];
    }
}
