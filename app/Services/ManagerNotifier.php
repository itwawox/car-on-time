<?php

namespace App\Services;

use App\Jobs\SendFormEmail;
use App\Models\Booking;
use App\Models\Lead;
use App\Models\Review;
use App\Support\Attribution;
use Illuminate\Contracts\Bus\Dispatcher;

class ManagerNotifier
{
    public function bookingCreated(Booking $booking): void
    {
        $this->send($this->bookingText($booking), $booking, 'booking.created');
    }

    public function bookingText(Booking $booking): string
    {
        $booking->loadMissing('car', 'pickupLocation', 'returnLocation');

        return implode("\n", array_filter([
            'Новая заявка №'.$booking->id,
            'Авто: '.($booking->car->name ?? '—'),
            'Телефон: '.$booking->phone,
            $booking->customer_name ? 'Имя: '.$booking->customer_name : null,
            'Даты: '.$booking->starts_at?->format('d.m.Y H:i').' — '.$booking->ends_at?->format('d.m.Y H:i'),
            'Выдача: '.($booking->pickupLocation->name ?? '—'),
            $booking->returnLocation && $booking->returnLocation->isNot($booking->pickupLocation) ? 'Возврат: '.$booking->returnLocation->name : null,
            $booking->extras ? 'Доп. услуги: '.implode(', ', array_column($booking->extras, 'name')) : null,
            $booking->promo_code ? 'Промокод: '.$booking->promo_code.($booking->discount ? ' (скидка '.number_format((int) $booking->discount, 0, ',', ' ').' ₽)' : ' — не подошёл') : null,
            'Итого: '.number_format((int) $booking->total, 0, ',', ' ').' ₽',
            'Источник: '.$booking->source,
            ($traffic = Attribution::label($booking->utm)) ? 'Трафик: '.$traffic : null,
        ]));
    }

    /** Клиент заполнил необязательный второй шаг на странице «Заявка принята». */
    public function bookingDetailsUpdated(Booking $booking, bool $prefersCall = false): void
    {
        $contact = array_keys(array_filter(['звонок' => $prefersCall, 'WhatsApp' => $booking->whatsapp, 'Telegram' => $booking->telegram, 'MAX' => $booking->max]));

        $this->send(implode("\n", array_filter([
            'Клиент дополнил заявку №'.$booking->id,
            $booking->customer_name ? 'Имя: '.$booking->customer_name : null,
            'Телефон: '.$booking->phone,
            $contact ? 'Удобно: '.implode(', ', $contact) : null,
            $booking->extras ? 'Доп. услуги: '.implode(', ', array_column($booking->extras, 'name')) : null,
            $booking->promo_code ? 'Промокод: '.$booking->promo_code.($booking->discount ? ' (скидка '.number_format((int) $booking->discount, 0, ',', ' ').' ₽)' : ' — не подошёл') : null,
            'Итого: '.number_format((int) $booking->total, 0, ',', ' ').' ₽',
        ])), $booking, 'booking.details');
    }

    public function reviewCreated(Review $review): void
    {
        $review->loadMissing('car');
        $this->send(implode("\n", array_filter([
            'Новый отзыв на модерации',
            str_repeat('★', $review->rating).str_repeat('☆', 5 - $review->rating),
            'Автор: '.$review->author.($review->city ? ', '.$review->city : ''),
            $review->phone ? 'Телефон: '.$review->phone : null,
            $review->car ? 'Авто: '.$review->car->name : null,
            $review->body,
        ])), $review, 'review.created');
    }

    public function leadCreated(Lead $lead): void
    {
        $this->send($this->leadText($lead), $lead, 'lead.'.$lead->type);
    }

    public function leadText(Lead $lead): string
    {
        return implode("\n", array_filter([
            ['corporate' => 'Заявка от компании', 'owner' => 'Хотят сдать авто'][$lead->type] ?? 'Просят перезвонить',
            'Телефон: '.$lead->phone,
            $lead->name ? 'Имя: '.$lead->name : null,
            $lead->company ? 'Компания: '.$lead->company : null,
            $lead->inn ? 'ИНН: '.$lead->inn : null,
            ...$lead->detailLines(),
            $lead->message,
            $lead->page ? 'Страница: '.parse_url($lead->page, PHP_URL_PATH) : null,
            ($traffic = Attribution::label($lead->utm)) ? 'Трафик: '.$traffic : null,
        ]));
    }

    public function send(string $text, Booking|Lead|Review $subject, string $event): void
    {
        $recipients = config('mail.form_recipients');
        if (! $recipients) {
            app(TelegramNotifier::class)->send($text);

            return;
        }

        foreach ($recipients as $recipient) {
            $job = new SendFormEmail($recipient, $text, $subject->getMorphClass(), $subject->getKey(), $event);
            rescue(fn () => app(Dispatcher::class)->dispatch($job->afterCommit()));
        }
    }
}
