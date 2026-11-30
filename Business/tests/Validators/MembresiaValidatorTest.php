<?php
declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\MembresiaValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MembresiaValidatorTest extends TestCase
{
    private MembresiaValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new MembresiaValidator();
    }

    public function testAcceptsAValidMembership(): void
    {
        self::assertSame([], $this->validator->validateCreate($this->validMembership()));
    }

    #[DataProvider('invalidCreateFieldProvider')]
    public function testRejectsInvalidMembershipFields(string $field, mixed $value): void
    {
        $membership = $this->validMembership();
        $membership[$field] = $value;

        self::assertArrayHasKey($field, $this->validator->validateCreate($membership));
    }

    public static function invalidCreateFieldProvider(): array
    {
        return [
            'non-positive client ID' => ['cliente_id', 0],
            'non-numeric plan ID' => ['plan_id', 'abc'],
            'impossible date' => ['fecha_inicio', '2026-02-30'],
            'date with time' => ['fecha_inicio', '2026-12-01 10:00:00'],
            'unsupported field' => ['monto', 1000],
        ];
    }

    public function testAcceptsAValidPartialUpdate(): void
    {
        self::assertSame([], $this->validator->validateUpdate(['plan_id' => 2]));
    }

    public function testRejectsAnUpdateWithoutAllowedFields(): void
    {
        self::assertArrayHasKey('body', $this->validator->validateUpdate([]));
    }

    public function testRejectsChangingTheClient(): void
    {
        self::assertArrayHasKey('cliente_id', $this->validator->validateUpdate(['cliente_id' => 3]));
    }

    public function testOnlyActiveMembershipsCanBeModified(): void
    {
        self::assertTrue($this->validator->puedeModificar('Activa'));
        self::assertFalse($this->validator->puedeModificar('Vencida'));
        self::assertFalse($this->validator->puedeModificar('Cancelada'));
    }

    public function testOnlyCancelledMembershipsCanBeDeleted(): void
    {
        self::assertTrue($this->validator->puedeEliminar('Cancelada'));
        self::assertFalse($this->validator->puedeEliminar('Activa'));
    }

    private function validMembership(): array
    {
        return [
            'cliente_id' => 1,
            'plan_id' => 2,
            'fecha_inicio' => '2026-12-01',
        ];
    }
}
