<?php
// tests/Unit/PhoneValidatorTest.php
namespace Tests\Unit;

use App\Validation\PhoneValidator;
use PHPUnit\Framework\TestCase;

class PhoneValidatorTest extends TestCase
{
    public function testValidRussianFormats()
    {
        $this->assertTrue(PhoneValidator::isValid('+79991234567'));
        $this->assertTrue(PhoneValidator::isValid('8 999 123-45-67'));
    }

    public function testValidInternationalFormats()
    {
        $this->assertTrue(PhoneValidator::isValid('+37360123456'));
        $this->assertTrue(PhoneValidator::isValid('+4915212345678'));
    }

    public function testInvalidPhones()
    {
        $this->assertFalse(PhoneValidator::isValid('12345'));
        $this->assertFalse(PhoneValidator::isValid('+7abc1234567'));
        $this->assertFalse(PhoneValidator::isValid('+0123456789')); // код страны не может начинаться с 0
    }

    public function testNormalizePhone()
    {
        $this->assertSame(
            '+79991234567',
            PhoneValidator::normalizeForStorage('8 (999) 123-45-67')
        );
    }
}
