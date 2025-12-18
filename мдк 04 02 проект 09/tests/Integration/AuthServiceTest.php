<?php
// tests/Integration/AuthServiceTest.php
namespace Tests\Integration;

use App\Auth\AuthService;
use App\Auth\UserRepository;
use App\Database;
use PHPUnit\Framework\TestCase;

class AuthServiceTest extends TestCase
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

        $this->auth->register('+79991234567', 'StrongPass1');
    }

    public function testSuccessfulAuthentication()
    {
        $result = $this->auth->authenticate('+7 999 123 45 67', 'StrongPass1');
        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('user', $result);
    }

    public function testAuthenticationWithWrongPassword()
    {
        $result = $this->auth->authenticate('+7 999 123 45 67', 'strongpass1');
        $this->assertFalse($result['success']);
        $this->assertSame('Неверный пароль', $result['error']);
    }

    public function testAuthenticationWithNonExistingUser()
    {
        $result = $this->auth->authenticate('+79990000000', 'StrongPass1');
        $this->assertFalse($result['success']);
        $this->assertSame('Пользователь не найден', $result['error']);
    }
}
