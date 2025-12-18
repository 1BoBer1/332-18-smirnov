<?php
// src/Validation/PhoneValidator.php
namespace App\Validation;

class PhoneValidator
{
    /**
     * Допускаем:
     *  - +7XXXXXXXXXX
     *  - 8XXXXXXXXXX
     *  - международный формат +<код><номер> (до 15 цифр)
     */
    public static function isValid(string $phone): bool
    {
        $phone = trim($phone);

        // Убираем пробелы, дефисы, скобки
        $normalized = preg_replace('/[\s\-()]/', '', $phone);

        // +7xxxxxxxxxx (11 цифр после +7)
        if (preg_match('/^\+7\d{10}$/', $normalized)) {
            return true;
        }

        // 8xxxxxxxxxx (11 цифр всего)
        if (preg_match('/^8\d{10}$/', $normalized)) {
            return true;
        }

        // Международный формат: +цифра... максимум 15 цифр
        if (preg_match('/^\+[1-9]\d{7,14}$/', $normalized)) {
            return true;
        }

        return false;
    }

    public static function normalizeForStorage(string $phone): string
    {
        $normalized = preg_replace('/[\s\-()]/', '', $phone);

        // Для простоты всегда переводим +7 и 8 в формат +7...
        if (preg_match('/^8(\d{10})$/', $normalized, $m)) {
            return '+7' . $m[1];
        }

        return $normalized;
    }
}
