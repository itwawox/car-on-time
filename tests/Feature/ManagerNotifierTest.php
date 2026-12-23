<?php

use App\Jobs\SendFormEmail;
use App\Mail\FormSubmission;
use App\Models\Booking;
use App\Models\Brand;
use App\Models\Car;
use App\Models\IntegrationLog;
use App\Models\Lead;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    config(['mail.form_recipients' => ['first@example.org', 'second@example.org']]);
});

it('sends each lead to both managers separately without forwarding to CRM or chat', function (string $type) {
    Setting::put('telegram_bot_token', 'test');
    Setting::put('telegram_chat_id', '123');
    Setting::put('bitrix_enabled', true);
    Setting::putSecret('bitrix_webhook_url', 'https://portal.test/rest/1/test/');
    Http::preventStrayRequests();
    Http::fake(['https://portal.test/*' => Http::response(), 'https://api.telegram.org/*' => Http::response()]);
    Mail::fake();

    $this->postJson(route('lead.store'), [
        'type' => $type, 'phone' => '+79780001122', 'name' => '<b>Имя</b>',
        'message' => 'Уточните даты', 'pd_consent' => '1', 'recipient' => 'third@example.org',
    ])->assertOk()->assertJson(['ok' => true]);

    expect(Lead::query()->sole()->type)->toBe($type);
    Http::assertNothingSent();
    Mail::assertSentCount(2);
    foreach (['first@example.org', 'second@example.org'] as $address) {
        Mail::assertSent(FormSubmission::class, fn (FormSubmission $mail) => $mail->hasTo($address)
            && count($mail->to) === 1 && str_contains($mail->submission, '+79780001122')
            && str_contains($mail->submission, 'Уточните даты'));
    }
    expect(IntegrationLog::query()->where('status', 'success')->where('event', 'lead.'.$type)->count())->toBe(2);
})->with(['callback', 'owner', 'corporate']);

it('escapes visitor input in the manager email', function () {
    $mail = new FormSubmission("Просят перезвонить\nИмя: <b>Имя</b>");
    $mail->assertSeeInHtml('&lt;b&gt;Имя&lt;/b&gt;', false);
    $mail->assertDontSeeInHtml('<b>Имя</b>', false);
});

it('queues the initial booking and the optional changes for each recipient', function () {
    Queue::fake([SendFormEmail::class]);
    $brand = Brand::query()->create(['name' => 'Kia', 'slug' => 'kia']);
    $car = Car::query()->create(['brand_id' => $brand->id, 'name' => 'Kia Rio', 'slug' => 'kia-rio', 'gearbox' => 'at', 'seats' => 5, 'status' => 'published', 'min_days' => 1]);
    $car->prices()->create(['price' => 2000, 'days_from' => 1]);
    $this->get('/avto/kia-rio')->assertOk()->assertDontSee(['data-wa-base', 'tel:', '+79789484848'], false);

    $this->post(route('booking.store'), [
        'car_id' => $car->id, 'phone' => '+79780001122', 'pd_consent' => '1',
        'starts_at' => '2030-06-01 10:00', 'ends_at' => '2030-06-03 10:00',
    ])->assertRedirect();
    $booking = Booking::query()->sole();
    $this->post(URL::signedRoute('booking.details', $booking), ['customer_name' => 'Пётр', 'contact' => ['call']])
        ->assertSessionHas('details_saved', true);

    Queue::assertPushed(SendFormEmail::class, 4);
    foreach (['first@example.org', 'second@example.org'] as $address) {
        Queue::assertPushed(SendFormEmail::class, fn (SendFormEmail $job) => $job->recipient === $address
            && $job->event === 'booking.created' && str_contains($job->text, 'Kia Rio') && str_contains($job->text, '4 000 ₽'));
        Queue::assertPushed(SendFormEmail::class, fn (SendFormEmail $job) => $job->recipient === $address
            && $job->event === 'booking.details' && str_contains($job->text, 'Пётр') && str_contains($job->text, 'звонок'));
    }
});

it('keeps bot submissions and rejected forms out of the mail queue', function () {
    Queue::fake([SendFormEmail::class]);
    $this->postJson(route('lead.store'), ['website' => 'spam'])->assertOk();
    $this->postJson(route('lead.store'), ['type' => 'owner'])->assertUnprocessable();
    $this->assertDatabaseCount('leads', 0);
    Queue::assertNotPushed(SendFormEmail::class);
});

it('records a transport failure without the submission body and lets the worker retry', function () {
    Mail::shouldReceive('to')->once()->with('first@example.org')->andThrow(new RuntimeException('SMTP unavailable'));
    $job = new SendFormEmail('first@example.org', 'private message', Lead::class, 1, 'lead.callback');

    expect(fn () => $job->handle())->toThrow(RuntimeException::class, 'SMTP unavailable');
    $log = IntegrationLog::query()->sole();
    expect($log->status)->toBe('failed')
        ->and($log->request)->toBe(['recipient' => 'first@example.org']);
});
