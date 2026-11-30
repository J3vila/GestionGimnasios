<?php
declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\PlanValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PlanValidatorTest extends TestCase
{
    private PlanValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new PlanValidator();
    }

    public function testAcceptsAValidPlan(): void
    {
        self::assertSame([], $this->validator->validate($this->validPlan()));
    }

    public function testDescriptionIsOptional(): void
    {
        $plan = $this->validPlan();
        unset($plan['descripcion']);

        self::assertSame([], $this->validator->validate($plan));
    }

    public function testAcceptsADecimalPrice(): void
    {
        $plan = $this->validPlan();
        $plan['precio'] = 25000.50;

        self::assertSame([], $this->validator->validate($plan));
    }

    #[DataProvider('invalidFieldProvider')]
    public function testRejectsInvalidFields(string $field, mixed $value): void
    {
        $plan = $this->validPlan();
        $plan[$field] = $value;

        self::assertArrayHasKey($field, $this->validator->validate($plan));
    }

    public static function invalidFieldProvider(): array
    {
        return [
            'short name' => ['nombre', 'Me'],
            'zero days' => ['duracion_dias', 0],
            'days as text' => ['duracion_dias', 'treinta'],
            'negative price' => ['precio', -100],
            'price as text' => ['precio', 'gratis'],
            'long description' => ['descripcion', str_repeat('a', 256)],
            'non boolean active flag' => ['activo', 'si'],
        ];
    }

    public function testPartialUpdate(): void
    {
        self::assertSame([], $this->validator->validate(['precio' => 30000], true));
        self::assertArrayHasKey('body', $this->validator->validate([], true));
    }

    private function validPlan(): array
    {
        return [
            'nombre' => 'Mensual',
            'duracion_dias' => 30,
            'precio' => 25000,
            'descripcion' => 'Acceso ilimitado durante 30 días',
            'activo' => true,
        ];
    }
}
