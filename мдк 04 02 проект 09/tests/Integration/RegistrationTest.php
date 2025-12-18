<?php
// tests/Integration/RegistrationTest.php
namespace Tests\Integration;

use App\Auth\AuthService;
use App\Auth\UserRepository;
use App\Database;
use PHPUnit\Framework\TestCase;

class RegistrationTest extends TestCase
{
    private UserRepository $users;
    private AuthService $auth;

    protected function setUp(): void
    {
        Database::reset();
        $pdo = Database::getConnection();
        $pdo->exec('DELETE FROM users');
        $pdo->exec('DELETE FROM password_resets');

        $this->users = new UserRepository();
        $this->auth  = new AuthService($this->users);
    }

    public function testSuccessfulRegistration()
    {
        $result = $this->auth->register('+79991234567', 'StrongPass1');
        $this->assertTrue($result['success']);
        $this->assertNotEmpty($result['user_id']);

        $user = $this->users->findByPhone('+7 999 123 45 67');
        $this->assertNotNull($user);
    }

    public function testRegistrationWithInvalidPhone()
    {
        $result = $this->auth->register('12345', 'StrongPass1');
        $this->assertFalse($result['success']);
        $this->assertContains('Некорректный формат телефона', $result['errors']);
    }

    public function testRegistrationWithInvalidPassword()
    {
        $result = $this->auth->register('+79991234567', 'short1');
        $this->assertFalse($result['success']);
        $this->assertContains('Пароль не соответствует требованиям', $result['errors']);
    }

    public function testDuplicatePhoneRegistration()
    {
        $this->auth->register('+79991234567', 'StrongPass1');
        $result = $this->auth->register('+7 999 123 45 67', 'AnotherPass1');

        $this->assertFalse($result['success']);
        $this->assertContains('Пользователь с таким телефоном уже существует', $result['errors']);
    }
}
