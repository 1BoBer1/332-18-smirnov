<?php
// tests/Unit/PasswordValidatorTest.php
namespace Tests\Unit;

use App\Validation\PasswordValidator;
use PHPUnit\Framework\TestCase;

class PasswordValidatorTest extends TestCase
{
    public function testValidPassword()
    {
        $this->assertTrue(PasswordValidator::isValid('Abcdef1g'));
        $this->assertTrue(PasswordValidator::isValid('Qwerty123!'));
    }

    public function testTooShortPassword()
    {
        $this->assertFalse(PasswordValidator::isValid('Abc1d')); // 5 символов
    }

    public function testTooLongPassword()
    {
        $long = str_repeat('A', 65) . '1a';
        $this->assertFalse(PasswordValidator::isValid($long));
    }

    public function testMissingUppercase()
    {
        $this->assertFalse(PasswordValidator::isValid('abcdefg1'));
    }

    public function testMissingLowercase()
    {
        $this->assertFalse(PasswordValidator::isValid('ABCDEFG1'));
    }

    public function testMissingDigit()
    {
        $this->assertFalse(PasswordValidator::isValid('Abcdefgh'));
    }

    public function testHashAndVerify()
    {
        $password = 'Abcdef1g';
        $hash = PasswordValidator::hash($password);

        $this->assertTrue(PasswordValidator::verify($password, $hash));
        $this->assertFalse(PasswordValidator::verify('wrongPass', $hash));
    }
}
