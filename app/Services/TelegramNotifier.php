<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramNotifier
{
    /** Включён выключатель (по умолчанию — да, как было до его появления) и заполнены бот и чат. */
    public static function enabled(): bool
    {
        return ! config('mail.form_recipients') && (bool) Setting::get('telegram_enabled', true) && filled(Setting::get('telegram_bot_token')) && filled(Setting::get('telegram_chat_id'));
    }

    /** Сообщение в рабочий чат; без настроек бота или с выключателем «выкл» — тихо ничего не делает. */
    public function send(string $text, array $context = []): void
    {
        if (! self::enabled()) {
            return;
        }
        $token = Setting::get('telegram_bot_token');
        $chat = Setting::get('telegram_chat_id');

        try {
            Http::timeout(8)->post('https://api.telegram.org/bot'.$token.'/sendMessage', ['chat_id' => $chat, 'text' => $text]);
        } catch (Throwable $e) {
            Log::warning('telegram_notify_failed', [...$context, 'error' => $e->getMessage()]);
        }
    }
}
