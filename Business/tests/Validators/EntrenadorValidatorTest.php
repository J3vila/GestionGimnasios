<?php
declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\EntrenadorValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EntrenadorValidatorTest extends TestCase
{
    private EntrenadorValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new EntrenadorValidator();
    }

    public function testAcceptsAValidTrainer(): void
    {
        self::assertSame([], $this->validator->validate($this->validTrainer()));
    }

    public function testPhoneIsOptional(): void
    {
        $trainer = $this->validTrainer();
        unset($trainer['telefono']);

        self::assertSame([], $this->validator->validate($trainer));
    }

    #[DataProvider('invalidFieldProvider')]
    public function testRejectsInvalidFields(string $field, mixed $value): void
    {
        $trainer = $this->validTrainer();
        $trainer[$field] = $value;

        self::assertArrayHasKey($field, $this->validator->validate($trainer));
    }

    public static function invalidFieldProvider(): array
    {
        return [
            'non-positive specialty' => ['especialidad_id', 0],
            'invalid full name' => ['nombre_completo', 'Ana'],
            'missing certification' => ['certificacion', ''],
            'invalid username characters' => ['username', 'trainer_01'],
            'password without a symbol' => ['password', 'Clave123'],
            'invalid phone format' => ['telefono', '123-4567'],
        ];
    }

    public function testPartialUpdateOnlyValidatesPresentFields(): void
    {
        self::assertSame([], $this->validator->validate(['telefono' => '8888-1234'], true));
    }

    public function testPartialUpdateRejectsInvalidName(): void
    {
        self::assertArrayHasKey('nombre_completo', $this->validator->validate(['nombre_completo' => 'X1'], true));
    }

    public function testPartialUpdateRequiresAtLeastOneEditableField(): void
    {
        self::assertArrayHasKey('body', $this->validator->validate([], true));
    }

    private function validTrainer(): array
    {
        return [
            'especialidad_id' => 2,
            'nombre_completo' => 'Carlos Andrés Mora',
            'certificacion' => 'CERT-123',
            'username' => 'entrena123',
            'password' => 'Clave123#',
            'telefono' => '8888-3333',
        ];
    }
}
