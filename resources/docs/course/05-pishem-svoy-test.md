# Пишем свой тест

## Правило «сначала красный»

Когда нашли баг, порядок такой:

1. **Пишем тест**, который воспроизводит баг. Запускаем — он **красный** (падает). Это доказывает, что тест правда ловит проблему.
2. **Исправляем** код.
3. Запускаем — тест **зелёный**. Баг исправлен, и тест не даст ему вернуться.

Если написать тест после исправления, непонятно, умеет ли он вообще падать.

## Пример проверки обратной связи

Старые телефоны и ссылки остаются в настройках. На главной посетитель должен видеть ссылку на форму.

Для нового проекта файл создаёт команда `php artisan make:test --pest MessengersTest`. В этом проекте уже есть `tests/Feature/MessengersTest.php`. Упрощённый вариант проверки выглядит так.

```php
use App\Models\Setting;

it('offers a form even when a company phone is set', function () {
    Setting::put('phone_raw', '+79780000000');

    $this->get('/')
        ->assertOk()
        ->assertSee('/kontakty#lead-form', false)
        ->assertDontSee('href="tel:', false);
});
```

Запустите `./vendor/bin/pest tests/Feature/MessengersTest.php`. Если в шапке осталась кнопка прямого звонка, последняя проверка упадёт. Замените кнопку ссылкой на форму и запустите тест ещё раз.

## Самые нужные проверки

| Запись | Что проверяет |
|---|---|
| `$this->get('/адрес')->assertOk()` | страница открывается |
| `->assertSee('текст')` / `->assertDontSee('текст')` | текст есть / нет на странице |
| `->assertForbidden()` | доступ запрещён (403) |
| `->assertNotFound()` | страницы нет (404) |
| `->assertRedirect('/куда')` | перенаправление |
| `$this->post('/zayavka', [...])` | отправили форму |
| `expect($x)->toBe(5)` | значение ровно 5 |
| `expect($x)->toContain('…')` | строка или список содержит |
| `expect($x)->toBeTrue()`, `->toBeNull()` | да / пусто |
| `$this->assertDatabaseHas('bookings', ['phone' => '+79780000000'])` | в базе есть такая запись |

Вход под сотрудником:

```php
$this->actingAs(User::factory()->create());                    // владелец
$this->actingAs(User::factory()->role('manager')->create());   // менеджер
```

## Подмены: тест не ходит в настоящие сервисы

### Внешний сервис — `Http::fake()`

Тест не должен отправлять настоящую сделку в Битрикс24. Подменяем интернет-запросы. Пример из `Bitrix24IntegrationTest.php` — «портал лежит, а заявка клиента всё равно принята»:

```php
Http::fake(fn () => throw new ConnectionException('portal is down'));   // любой запрос «падает»

$booking = $this->book();                                                // клиент оставил заявку

$this->assertNull($booking->crm_id);                                     // в CRM не попала…
$this->assertSame('failed', IntegrationLog::query()->sole()->status);    // …ошибка записана в журнал
```

А так проверяют, **что** ушло бы в Битрикс24:

```php
Http::assertSent(fn (Request $r) => str_ends_with($r->url(), 'crm.lead.add.json')
    && $r['fields']['NAME'] === 'Анна');
```

### Файлы — `Storage::fake()`

```php
Storage::fake('local');   // файлы пишутся во временную папку и потом исчезают
```

Так `BookingDocumentsTest.php` проверяет загрузку паспорта, не засоряя ваш диск.

### Время — `$this->travel()`

Многое зависит от времени: «заявка без ответа больше 15 минут», «документы удаляются через 30 дней». Ждать тест не может, поэтому «перематывает» часы:

```php
$this->travel(-20)->minutes();   // «сейчас» — 20 минут назад
// … создали заявку …
$this->travelBack();             // вернули время
```

Пример — `BookingWorkflowTest.php`, тест про просроченную заявку.

### Датасеты — один тест, много примеров

Из `tests/Unit/PhoneAndAttributionTest.php`:

```php
it('normalizes russian phone numbers to +7', function (string $input, string $expected) {
    expect(Phone::e164($input))->toBe($expected);
})->with([
    'with brackets' => ['+7 (978) 948-48-48', '+79789484848'],
    'starting with 8' => ['8 978 948 48 48', '+79789484848'],
    'ten digits' => ['9789484848', '+79789484848'],
]);
```

Pest запустит тест три раза — по разу на каждую строку.

## Старый стиль и Pest

Один и тот же тест в двух стилях:

```php
// Старый стиль (PHPUnit) — так написана часть наших тестов
class DocsTest extends TestCase
{
    public function test_docs_are_for_owner_only(): void
    {
        $this->actingAs(User::factory()->role('manager')->create());
        $this->get('/admin/docs')->assertForbidden();
    }
}

// Pest — так пишем новые
it('hides docs from managers', function () {
    $this->actingAs(User::factory()->role('manager')->create());
    $this->get('/admin/docs')->assertForbidden();
});
```

Работают оба, старые не переписываем.

## Частые ошибки

- **Тест проверяет «как устроено», а не «что видит пользователь».** Лучше проверять страницу, базу, отправленный запрос.
- **Тест зависит от ваших данных.** База в тестах пустая: всё нужное создавайте в самом тесте.
- **Тест ходит в интернет.** Всегда `Http::fake()`.
- **Забыли запустить все тесты**, а не только новый. Изменение могло сломать соседний.

## Попробуйте сами

Напишите тест: страница `/faq` открывается и на ней есть слово «Вопросы».

```bash
php artisan make:test --pest MyFirstTest
```

```php
it('opens the faq page', function () {
    $this->get('/faq')->assertOk()->assertSee('Вопросы');
});
```

```bash
./vendor/bin/pest tests/Feature/MyFirstTest.php
```

Потом удалите файл: он учебный, в проект его не добавляем.
