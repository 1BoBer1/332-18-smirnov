<?php
// src/Auth/UserRepository.php
namespace App\Auth;

use App\Database;
use App\Validation\PhoneValidator;
use PDO;

class UserRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function create(string $phone, string $passwordHash): int
    {
        $phone = PhoneValidator::normalizeForStorage($phone);

        $stmt = $this->pdo->prepare(
            'INSERT INTO users (phone, password_hash) VALUES (:phone, :password_hash)'
        );
        $stmt->execute([
            ':phone'         => $phone,
            ':password_hash' => $passwordHash,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function findByPhone(string $phone): ?array
    {
        $phone = PhoneValidator::normalizeForStorage($phone);

        $stmt = $this->pdo->prepare(
            'SELECT * FROM users WHERE phone = :phone LIMIT 1'
        );
        $stmt->execute([':phone' => $phone]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function clearAll(): void
    {
        $this->pdo->exec('DELETE FROM users');
    }
}
