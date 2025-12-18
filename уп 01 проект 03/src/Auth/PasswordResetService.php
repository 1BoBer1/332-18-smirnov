<?php

namespace App\Auth;

use App\Database;
use App\Validation\PhoneValidator;
use App\Validation\PasswordValidator;
use PDO;

class PasswordResetService
{
    private PDO $pdo;
    private UserRepository $users;
    private int $codeLifetime; // в секундах

    public function __construct(?UserRepository $users = null)
    {
        $this->pdo   = Database::getConnection();
        $this->users = $users ?? new UserRepository();

        $config = $this->loadConfig();
        $this->codeLifetime = (int)($config['password_reset_lifetime'] ?? 900);
    }

    private function loadConfig(): array
    {
        $env = getenv('APP_ENV') ?: 'prod';

        if ($env === 'testing') {
            return require __DIR__ . '/../../config/test_config.php';
        }

        return require __DIR__ . '/../../config/config.php';
    }

    /**
     * Генерация кода для сброса пароля.
     * Возвращает строку-код или null, если пользователь не найден.
     */
    public function generateCode(string $phone): ?string
    {
        $phone = PhoneValidator::normalizeForStorage($phone);

        $user = $this->users->findByPhone($phone);
        if (!$user) {
            return null;
        }

        $code = (string)random_int(100000, 999999);

        // SQLite: используем DATETIME('now') для created_at
        $this->pdo->prepare(
            "INSERT INTO password_resets (phone, code, created_at)
             VALUES (:phone, :code, DATETIME('now'))"
        )->execute([
            ':phone' => $phone,
            ':code'  => $code,
        ]);

        return $code;
    }

    /**
     * Проверка кода.
     * true  — код существует и не просрочен
     * false — нет кода или он устарел
     */
    public function verifyCode(string $phone, string $code): bool
    {
        $phone = PhoneValidator::normalizeForStorage($phone);

        // Считаем актуальными только записи,
        // у которых created_at >= NOW - lifetime секунд.
        // Всё считаем на стороне SQLite, чтобы не было расхождений во времени.
        $interval = sprintf('-%d seconds', $this->codeLifetime);

        $stmt = $this->pdo->prepare(
            "SELECT * FROM password_resets
             WHERE phone = :phone
               AND code  = :code
               AND created_at >= DATETIME('now', :interval)
             ORDER BY created_at DESC
             LIMIT 1"
        );

        $stmt->execute([
            ':phone'    => $phone,
            ':code'     => $code,
            ':interval' => $interval,
        ]);

        $row = $stmt->fetch();

        return $row !== false;
    }

    /**
     * Сброс пароля.
     * Возвращает массив:
     *  - success: bool
     *  - errors: string[]
     */
    public function resetPassword(string $phone, string $code, string $newPassword): array
    {
        $errors = [];

        if (!PasswordValidator::isValid($newPassword)) {
            $errors[] = 'Пароль не соответствует требованиям';
        }

        if (!$this->verifyCode($phone, $code)) {
            $errors[] = 'Код недействителен или просрочен';
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $user = $this->users->findByPhone($phone);
        if (!$user) {
            return ['success' => false, 'errors' => ['Пользователь не найден']];
        }

        $hash = PasswordValidator::hash($newPassword);

        $this->pdo->prepare(
            "UPDATE users SET password_hash = :hash WHERE id = :id"
        )->execute([
            ':hash' => $hash,
            ':id'   => $user['id'],
        ]);

        return ['success' => true, 'errors' => []];
    }

    /**
     * Очистка таблицы password_resets (используется в тестах).
     */
    public function clearAll(): void
    {
        $this->pdo->exec("DELETE FROM password_resets");
    }
}
