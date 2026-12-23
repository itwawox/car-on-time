# Локальная разработка

## Запуск

Сайт открывается сам на http://rentacar.test, пока запущен Laravel Herd. Админка — http://rentacar.test/admin.

Для локальной разработки используем PHP 8.5. Установите актуальный выпуск 8.5 в Herd и один раз закрепите его за сайтом из папки проекта:

```bash
cd ~/Herd/rentacar
herd isolate 8.5
herd php -v
```

Изоляция не меняет PHP других сайтов. Обычная команда `php` в терминале может запускать другую версию. Для команд проекта используйте `herd php` и `herd composer`:

```bash
herd composer install
herd composer check-platform-reqs
npm install
herd php artisan migrate
npm run dev        # пересобирает стили и скрипты при каждом сохранении; остановить — Ctrl+C
```

После обновления `composer.lock` выполните `herd composer install` из папки проекта. Команда `herd php artisan --version` покажет установленную версию Laravel. Для перехода на Laravel 13.49.0 вместе с фреймворком обновлён `laravel/prompts` до 0.3.29.

Если стили «не подхватились» — остановите `npm run dev` и выполните `npm run build`.

## Тесты

```bash
herd php vendor/bin/pest  # только тесты
herd composer check       # Pint, Larastan и Pest на версии PHP сайта
```

Перед каждым пушем все тесты должны пройти. В GitHub Actions проект проверяется на PHP 8.4 и 8.5. Тесты используют отдельную временную базу — ваши локальные данные не трогают. Что такое тесты и как их писать — раздел «Автотесты».

## Получить копию боевых данных к себе

Удобно, чтобы проверять правки на настоящих машинах и ценах.

```bash
# 1. на хостинге — свежая копия
ssh u1234567@server123.hosting.reg.ru "cd car-on-time && /opt/php/8.4/bin/php artisan backup:database"

# 2. скачать копии и фото
scp "u1234567@server123.hosting.reg.ru:car-on-time/storage/backups/db-*.sql.gz" ~/Downloads/
rsync -avz u1234567@server123.hosting.reg.ru:car-on-time/storage/app/public/ ~/Herd/rentacar/storage/app/public/

# 3. залить копию в ЛОКАЛЬНУЮ базу (локальные данные заменятся)
gunzip -c ~/Downloads/db-ДАТА.sql.gz | mysql -u root car_on_time
```

В копии — настоящие телефоны клиентов. Не пересылайте её никому и не кладите в GitHub.

**Сразу после заливки выключите интеграции**, иначе тестовые заявки уйдут в настоящий рабочий Telegram-чат:

```bash
herd php artisan integrations:disable
```

Подробно — раздел «Интеграции: как включать и выключать».

## Полезные команды

| Команда | Что делает |
|---|---|
| `herd php artisan migrate` | применить новые миграции |
| `herd php artisan migrate:status` | какие миграции применены |
| `herd php artisan optimize:clear` | сбросить все кэши, если изменения «не видны» |
| `herd php artisan route:list` | список адресов сайта |
| `herd php artisan user:owner email@…` | создать владельца админки |
| `herd php artisan integrations:status` | какие интеграции включены |
| `herd php artisan integrations:disable` | выключить все интеграции разом |
| `herd php artisan queue:work` | запустить фоновые задачи (Битрикс24, SMS) на компьютере |
| `herd php vendor/bin/pint` | выровнять оформление PHP-кода |
