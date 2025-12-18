<?php
// src/Auth/AuthService.php
namespace App\Auth;

use App\Validation\PhoneValidator;
use App\Validation\PasswordValidator;

class AuthService
{
    private UserRepository $users;

    public function __construct(?UserRepository $users = null)
    {
        $this->users = $users ?? new UserRepository();
    }

    /**
     * Регистрация
     *
     * Возвращает массив:
     *  - success: bool
     *  - errors: array (строки)
     *  - user_id?: int
     */
    public function register(string $phone, string $password): array
    {
        $errors = [];

        if (!PhoneValidator::isValid($phone)) {
            $errors[] = 'Некорректный формат телефона';
        }

        if (!PasswordValidator::isValid($password)) {
            $errors[] = 'Пароль не соответствует требованиям';
        }

        if ($this->users->findByPhone($phone)) {
            $errors[] = 'Пользователь с таким телефоном уже существует';
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $hash = PasswordValidator::hash($password);
        $id   = $this->users->create($phone, $hash);

        return ['success' => true, 'errors' => [], 'user_id' => $id];
    }

    /**
     * Аутентификация
     */
    public function authenticate(string $phone, string $password): array
    {
        $user = $this->users->findByPhone($phone);

        if (!$user) {
            return [
                'success' => false,
                'error'   => 'Пользователь не найден',
            ];
        }

        // Пароль чувствителен к регистру (password_verify)
        if (!PasswordValidator::verify($password, $user['password_hash'])) {
            return [
                'success' => false,
                'error'   => 'Неверный пароль',
            ];
        }

        return [
            'success' => true,
            'user'    => $user,
        ];
    }
}
