<?php
declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\ClienteValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ClienteValidatorTest extends TestCase
{
    private ClienteValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new ClienteValidator();
    }

    public function testAcceptsAValidClient(): void
    {
        self::assertSame([], $this->validator->validate($this->validClient()));
    }

    public function testAcceptsADimex(): void
    {
        $client = $this->validClient();
        $client['cedula'] = '501234567812';

        self::assertSame([], $this->validator->validate($client));
    }

    public function testPhoneIsOptional(): void
    {
        $client = $this->validClient();
        $client['telefono'] = '';

        self::assertSame([], $this->validator->validate($client));
    }

    #[DataProvider('invalidFieldProvider')]
    public function testRejectsInvalidFields(string $field, mixed $value): void
    {
        $client = $this->validClient();
        $client[$field] = $value;

        self::assertArrayHasKey($field, $this->validator->validate($client));
    }

    public static function invalidFieldProvider(): array
    {
        return [
            'short id number' => ['cedula', '12345'],
            'name with numbers' => ['nombre_completo', 'Andrea 123 Castro'],
            'invalid birth date' => ['fecha_nacimiento', 'no-es-fecha'],
            'future birth date' => ['fecha_nacimiento', '2999-01-01'],
            'uppercase username' => ['username', 'Cliente01'],
            'password without uppercase' => ['password', 'clave123#'],
            'phone without dash' => ['telefono', '88887777'],
        ];
    }

    public function testPartialUpdateIgnoresMissingFields(): void
    {
        self::assertSame([], $this->validator->validate(['nombre_completo' => 'Andrea Fernández Castro'], true));
    }

    public function testPartialUpdateRequiresAtLeastOneEditableField(): void
    {
        self::assertArrayHasKey('body', $this->validator->validate(['username' => 'otro12345'], true));
    }

    private function validClient(): array
    {
        return [
            'cedula' => '701230456',
            'nombre_completo' => 'Andrea Fernández Castro',
            'fecha_nacimiento' => '1998-04-12',
            'username' => 'cliente01',
            'password' => 'Cliente123#',
            'telefono' => '8777-2001',
        ];
    }
}
