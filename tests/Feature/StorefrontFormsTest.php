<?php

use App\Models\Booking;
use App\Models\Lead;
use App\Models\Page;
use App\Models\Setting;

it('accepts a callback from the contacts page without JavaScript and confirms the request', function () {
    Page::query()->create(['slug' => 'kontakty', 'title' => 'Контакты', 'content' => '', 'is_published' => true]);
    Setting::put('lead_thanks', 'Спасибо, заявка получена.');
    $this->get('/kontakty')
        ->assertSeeInOrder(['id="lead-form"', 'action="'.route('lead.store').'"', 'value="callback"', 'name="phone"', 'name="pd_consent"', 'type="submit"', '</form>'], false)
        ->assertDontSee(['href="tel:', 'href="mailto:', 'href="https://wa.me/', 'href="https://vk.com/'], false);

    $response = $this->from('/kontakty')->post(route('lead.store'), [
        'type' => 'callback', 'phone' => '+7 (978) 000-11-22', 'pd_consent' => '1',
    ]);

    $response->assertRedirect('/kontakty#lead-form');
    $this->get('/kontakty')->assertSeeText('Спасибо, заявка получена.');
    $lead = Lead::query()->sole();
    expect($lead->phone)->toBe('+7 (978) 000-11-22')
        ->and($lead->consent_at)->not->toBeNull();
});

it('does not submit a callback without personal data consent', function () {
    $response = $this->postJson(route('lead.store'), ['type' => 'callback', 'phone' => '+79780001122']);

    $response->assertUnprocessable()->assertJsonValidationErrors('pd_consent');
    $this->assertDatabaseCount('leads', 0);
});

it('keeps customer contact preferences without exposing the booking phone', function () {
    $booking = Booking::query()->create([
        'phone' => '+7 (978) 000-11-22', 'status' => 'new', 'total' => 0, 'source' => 'card',
        'starts_at' => now()->addDay(), 'ends_at' => now()->addDays(3),
    ]);

    $this->get($booking->statusUrl())
        ->assertSee(['name="contact[]"', 'value="whatsapp"', 'value="telegram"', 'value="max"'], false)
        ->assertDontSee(['+7 (978) 000-11-22', '79780001122', 'href="https://wa.me/'], false);
});

it('shows only the last four digits in the cabinet and SMS prompt', function (string $sessionKey) {
    $this->withSession([$sessionKey => '79780001122'])->get('/kabinet')
        ->assertSeeText('•••• 1122')
        ->assertDontSee('79780001122');
})->with(['customer_phone', 'code_sent_to']);

it('keeps error pages free of direct contacts', function (int $status) {
    $this->view("errors.$status")
        ->assertSee('href="', false)
        ->assertDontSee(['tel:', 'mailto:', '+7 978 948 48 48'], false);
})->with([404, 500, 503]);
