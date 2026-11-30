<?php
declare(strict_types=1);

namespace App\Tests\Validators;

use App\Validators\SesionValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SesionValidatorTest extends TestCase
{
    private SesionValidator $validator;
    private \DateTimeImmutable $ahora;

    protected function setUp(): void
    {
        $this->validator = new SesionValidator();
        // Hora fija para que las pruebas no dependan del reloj
        $this->ahora = new \DateTimeImmutable('2026-11-29 10:00:00');
    }

    public function testAcceptsAValidSession(): void
    {
        self::assertSame([], $this->validator->validateCreate($this->validSession(), $this->ahora));
    }

    public function testAcceptsASessionWithoutOptionalGoal(): void
    {
        $session = $this->validSession();
        unset($session['objetivo']);

        self::assertSame([], $this->validator->validateCreate($session, $this->ahora));
    }

    #[DataProvider('invalidCreateFieldProvider')]
    public function testRejectsInvalidSessionFields(string $field, mixed $value): void
    {
        $session = $this->validSession();
        $session[$field] = $value;

        self::assertArrayHasKey($field, $this->validator->validateCreate($session, $this->ahora));
    }

    public static function invalidCreateFieldProvider(): array
    {
        return [
            'non-positive client ID' => ['cliente_id', 0],
            'non-numeric trainer ID' => ['entrenador_id', 'abc'],
            'impossible date' => ['fecha_hora', '2026-02-30 10:00:00'],
            'date in the past (RN-01)' => ['fecha_hora', '2026-11-28 10:00:00'],
            'non-text goal' => ['objetivo', 123],
            'goal over 500 characters (RN-06)' => ['objetivo', str_repeat('a', 501)],
            'unsupported field' => ['estado', 'Completada'],
        ];
    }

    public function testAcceptsAValidPartialUpdate(): void
    {
        self::assertSame([], $this->validator->validateUpdate(['objetivo' => 'Cardio'], $this->ahora));
    }

    public function testRejectsAnUpdateWithoutAllowedFields(): void
    {
        self::assertArrayHasKey('body', $this->validator->validateUpdate([], $this->ahora));
    }

    public function testRejectsReschedulingToThePast(): void
    {
        self::assertArrayHasKey(
            'fecha_hora',
            $this->validator->validateUpdate(['fecha_hora' => '2026-11-01 08:00:00'], $this->ahora)
        );
    }

    public function testValidatesTheStatus(): void
    {
        self::assertSame([], $this->validator->validateEstado('Completada'));
        self::assertArrayHasKey('estado', $this->validator->validateEstado('Atendida'));
    }

    public function testOnlyScheduledSessionsCanChange(): void
    {
        self::assertTrue($this->validator->puedeCambiar('Programada'));
        self::assertFalse($this->validator->puedeCambiar('Cancelada'));
        self::assertFalse($this->validator->puedeCambiar('Completada'));
    }

    public function testCancellationRequiresTheMinimumNotice(): void
    {
        self::assertTrue($this->validator->cumpleAnticipacion('2026-11-30 10:00:00', 24, $this->ahora));
        self::assertFalse($this->validator->cumpleAnticipacion('2026-11-30 09:59:00', 24, $this->ahora));
    }

    public function testCannotCompleteBeforeTheSessionTime(): void
    {
        self::assertTrue($this->validator->yaOcurrio('2026-11-29 09:00:00', $this->ahora));
        self::assertFalse($this->validator->yaOcurrio('2026-11-29 11:00:00', $this->ahora));
    }

    public function testRejectsInvalidIds(): void
    {
        self::assertSame([], $this->validator->validateId('5'));
        self::assertArrayHasKey('id', $this->validator->validateId('-1'));
    }

    private function validSession(): array
    {
        return [
            'cliente_id' => 1,
            'entrenador_id' => 2,
            'fecha_hora' => '2026-12-01 18:00:00',
            'objetivo' => 'Rutina de fuerza',
        ];
    }
}
