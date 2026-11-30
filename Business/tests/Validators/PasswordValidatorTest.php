<?php
declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\PasswordValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PasswordValidatorTest extends TestCase
{
    private PasswordValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new PasswordValidator();
    }

    public function testAcceptsAValidChange(): void
    {
        self::assertSame([], $this->validator->validateChange($this->validChange()));
    }

    #[DataProvider('invalidChangeProvider')]
    public function testRejectsInvalidChanges(string $field, mixed $value, string $expectedError): void
    {
        $change = $this->validChange();
        $change[$field] = $value;

        self::assertArrayHasKey($expectedError, $this->validator->validateChange($change));
    }

    public static function invalidChangeProvider(): array
    {
        return [
            'missing current password' => ['actual', '', 'actual'],
            'weak new password' => ['nueva', 'clave', 'nueva'],
            'new password without symbol' => ['nueva', 'Clave1234', 'nueva'],
            'confirmation does not match' => ['confirmacion', 'Otra123#', 'confirmacion'],
        ];
    }

    public function testNewPasswordMustBeDifferentFromCurrent(): void
    {
        $errors = $this->validator->validateChange([
            'actual' => 'Clave123#',
            'nueva' => 'Clave123#',
            'confirmacion' => 'Clave123#',
        ]);

        self::assertArrayHasKey('nueva', $errors);
    }

    public function testAcceptsAValidReset(): void
    {
        self::assertSame([], $this->validator->validateReset(['nueva' => 'Temporal1#']));
    }

    public function testRejectsAWeakReset(): void
    {
        self::assertArrayHasKey('nueva', $this->validator->validateReset(['nueva' => '12345678']));
    }

    private function validChange(): array
    {
        return [
            'actual' => 'Clave123#',
            'nueva' => 'NuevaClave1#',
            'confirmacion' => 'NuevaClave1#',
        ];
    }
}
