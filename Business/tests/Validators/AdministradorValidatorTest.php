<?php
declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\AdministradorValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AdministradorValidatorTest extends TestCase
{
    private AdministradorValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new AdministradorValidator();
    }

    public function testAcceptsAValidAdministrator(): void
    {
        self::assertSame([], $this->validator->validate($this->validAdministrator()));
    }

    #[DataProvider('invalidFieldProvider')]
    public function testRejectsInvalidFields(string $field, mixed $value): void
    {
        $administrator = $this->validAdministrator();
        $administrator[$field] = $value;

        self::assertArrayHasKey($field, $this->validator->validate($administrator));
    }

    public static function invalidFieldProvider(): array
    {
        return [
            'missing full name' => ['nombre_completo', ''],
            'short full name' => ['nombre_completo', 'Ana Ruiz'],
            'username too short' => ['username', 'adm1'],
            'username with spaces' => ['username', 'admin uno1'],
            'short password' => ['password', 'Ab1#'],
            'password without number' => ['password', 'Clave####A'],
        ];
    }

    public function testRejectsMissingUsernameAndPassword(): void
    {
        $errors = $this->validator->validate(['nombre_completo' => 'Administrador General']);

        self::assertArrayHasKey('username', $errors);
        self::assertArrayHasKey('password', $errors);
    }

    public function testPartialUpdateOnlyAllowsTheName(): void
    {
        self::assertSame([], $this->validator->validate(['nombre_completo' => 'Administradora Principal'], true));
        self::assertArrayHasKey('body', $this->validator->validate(['password' => 'Clave123#'], true));
    }

    private function validAdministrator(): array
    {
        return [
            'nombre_completo' => 'Administrador General',
            'username' => 'admin2026',
            'password' => 'Admin123#',
        ];
    }
}
