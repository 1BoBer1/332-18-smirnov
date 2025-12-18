<?php
// src/Validation/PasswordValidator.php
namespace App\Validation;

class PasswordValidator
{
    /**
     * Правила:
     * - длина 8–64 символа
     * - хотя бы одна строчная
     * - хотя бы одна заглавная
     * - хотя бы одна цифра
     */
    public static function isValid(string $password): bool
    {
        $length = strlen($password);
        if ($length < 8 || $length > 64) {
            return false;
        }

        if (!preg_match('/[a-z]/u', $password)) {
            return false;
        }

        if (!preg_match('/[A-Z]/u', $password)) {
            return false;
        }

        if (!preg_match('/\d/', $password)) {
            return false;
        }

        return true;
    }

    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT);
    }

    public static function verify(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}
