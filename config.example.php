<?php
// Скопируйте в config.php и заполните своими учётными данными Timeweb.
// ВАЖНО: этот файл — ШАБЛОН. Никогда не вносите сюда реальные пароли/ключи:
// config.example.php попадает в архивы дистрибутива.
return [
  'db' => [
    'host' => 'localhost',
    'name' => 'TIMEWEB_DB_NAME',
    'user' => 'TIMEWEB_DB_USER',
    'password' => 'CHANGE_ME',
    'charset' => 'utf8mb4',
  ],
  'site_url' => 'https://edarabota.ru',
  'admin_password_hash' => 'PASTE_PASSWORD_HASH_HERE',
  'telegram_bot_token' => '',
  'telegram_chat_id' => '',
  'yandex_metrika_id' => '',
  'yandex_verification' => '',
  // Публичные контакты. ИНН/ОГРН намеренно не публикуются — заполняйте только
  // те реквизиты, которые готовы показывать посетителям.
  'company_phone' => '',
  'company_email' => '',
  'company_address' => '',
  'company_legal_name' => '',
  'company_inn' => '',
  'company_ogrn' => '',
  // Версия текста согласия на обработку ПДн (обновлять при изменении текста).
  'consent_version' => '2026-11-24-v1',
];
