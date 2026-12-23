<?php

use App\Models\Setting;

it('offers the callback form instead of direct contacts even with configured messengers', function (string $path) {
    Setting::put('phone', '+7 978 000 00 00');
    Setting::put('phone_raw', '+79780000000');
    Setting::put('email', 'leads@example.com');
    Setting::put('whatsapp', 'https://wa.me/79780000000');
    Setting::put('telegram', 'https://t.me/car_on_time');
    Setting::put('max', 'https://max.ru/car_on_time');
    Setting::put('vk', 'https://vk.com/car_on_time');

    $response = $this->get($path);

    $response->assertSee('href="'.route('page', 'kontakty').'#lead-form"', false)
        ->assertSee('id="callback-dialog"', false)
        ->assertSee('action="'.route('lead.store').'"', false)
        ->assertDontSee([
            'href="tel:', 'href="mailto:', 'href="https://wa.me/', 'href="https://t.me/',
            'href="https://max.ru/', 'href="https://vk.com/', 'data-wa-base', 'data-wa-link',
        ], false);
    expect(str($response->getContent())->after('<body')->toString())
        ->not->toContain('+7 978 000 00 00', '+79780000000', 'leads@example.com');
})->with(['/', '/faq', '/katalog', '/kabinet']);
