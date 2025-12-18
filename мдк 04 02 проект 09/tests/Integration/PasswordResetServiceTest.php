<?php
// tests/Integration/PasswordResetServiceTest.php
namespace Tests\Integration;

use App\Auth\AuthService;
use App\Auth\PasswordResetService;
use App\Auth\UserRepository;
use App\Database;
use PHPUnit\Framework\TestCase;

class PasswordResetServiceTest extends TestCase
{
    private UserRepository $users;
    private AuthService $auth;
    private PasswordResetService $resetService;

    protected function setUp(): void
    {
        Database::reset();
        $pdo = Database::getConnection();
        $pdo->exec('DELETE FROM users');
        $pdo->exec('DELETE FROM password_resets');

        $this->users        = new UserRepository();
        $this->auth         = new AuthService($this->users);
        $this->resetService = new PasswordResetService($this->users);

        $this->auth->register('+79991234567', 'OldPass1');
    }

    public function testGenerateAndVerifyCode()
    {
        $code = $this->resetService->generateCode('+7 999 123 45 67');
        $this->assertNotNull($code);

        $this->assertTrue(
            $this->resetService->verifyCode('+79991234567', $code)
        );
    }

    public function testResetPasswordSuccessfully()
    {
        $code = $this->resetService->generateCode('+79991234567');
        $this->assertNotNull($code);

        $result = $this->resetService->resetPassword('+79991234567', $code, 'NewPass1A');
        $this->assertTrue($result['success']);

        // проверяем аутентификацию с новым паролем
        $authResult = $this->auth->authenticate('+79991234567', 'NewPass1A');
        $this->assertTrue($authResult['success']);
    }

    public function testExpiredCode()
    {
        $code = $this->resetService->generateCode('+79991234567');
        $this->assertNotNull($code);

        // искусственно делаем код просроченным
        $pdo = Database::getConnection();
        $pdo->exec("UPDATE password_resets SET created_at = DATETIME('now', '-3600 seconds')");

        $this->assertFalse(
            $this->resetService->verifyCode('+79991234567', $code)
        );
    }

    public function testResetWithInvalidPassword()
    {
        $code = $this->resetService->generateCode('+79991234567');

        $result = $this->resetService->resetPassword('+79991234567', $code, 'short');
        $this->assertFalse($result['success']);
    }
}
