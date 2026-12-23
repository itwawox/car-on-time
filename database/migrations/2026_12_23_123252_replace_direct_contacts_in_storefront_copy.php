<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->replace('pages', 'seo_description', [
            'Телефон +7 978 948 48 48, стойка' => 'Стойка',
        ]);
        $this->replace('pages', 'content', [
            '*Документы отправлять на вотсап <a href="https://wa.me/79789484848">+7 978 948 48 48</a> или на почту <a href="mailto:info@car-on-time.ru">info@car-on-time.ru</a>.' => 'Документы можно загрузить на странице своей заявки.',
            ', телефон: +7 978 948 48 48' => '',
        ]);
        $this->replace('articles', 'content', [
            'Или просто позвоните — подберём машину по телефону.' => 'Или <a href="/kontakty#lead-form">оставьте заявку</a> — поможем с выбором.',
        ]);
        $this->replace('faqs', 'answer', [
            'напишите или позвоните до бронирования' => 'закажите обратный звонок до бронирования',
            'Просто позвоните или напишите нам.' => 'Оставьте запрос через форму на странице «Контакты».',
            'Напишите или позвоните заранее' => 'Запросите продление в личном кабинете заранее',
            'просто напишите нам' => 'оставьте сообщение через форму на странице «Контакты»',
            'заранее по телефону или в мессенджере' => 'заранее через форму на странице «Контакты»',
            'Позвоните нам' => 'Свяжитесь с прокатом по контактам из договора',
        ]);
    }

    /** @param array<string, string> $replacements */
    private function replace(string $table, string $field, array $replacements): void
    {
        foreach (DB::table($table)->select(['id', $field])->lazyById(50) as $row) {
            $value = strtr((string) $row->$field, $replacements);
            if ($value !== (string) $row->$field) {
                DB::table($table)->where('id', $row->id)->update([$field => $value, 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        // Сохраняем последующие правки редактора.
    }
};
