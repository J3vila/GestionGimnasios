<?php

declare(strict_types=1);

namespace App\Validators;

final class SesionValidator
{
    public const ESTADOS = ['Programada', 'Completada', 'Cancelada'];
    private const CAMPOS = ['cliente_id', 'entrenador_id', 'fecha_hora', 'objetivo'];
    private const MAX_OBJETIVO = 500;

    public function validateId(mixed $id, string $field = 'id'): array
    {
        $validatedId = filter_var($id, FILTER_VALIDATE_INT);
        if ($validatedId === false || $validatedId < 1) {
            return [$field => 'Debe ser un entero positivo.'];
        }

        return [];
    }

    // $ahora permite fijar la hora actual en las pruebas unitarias
    public function validateCreate(array $data, ?\DateTimeImmutable $ahora = null): array
    {
        $errors = [];

        foreach (array_diff(array_keys($data), self::CAMPOS) as $field) {
            $errors[$field] = 'Este campo no se puede enviar al crear una sesión.';
        }

        foreach (['cliente_id', 'entrenador_id'] as $field) {
            $validatedId = filter_var($data[$field] ?? null, FILTER_VALIDATE_INT);
            if ($validatedId === false || $validatedId < 1) {
                $errors[$field] = 'Debe ser un entero positivo.';
            }
        }

        $fechaError = $this->validateFechaFutura($data['fecha_hora'] ?? null, $ahora);
        if ($fechaError !== null) {
            $errors['fecha_hora'] = $fechaError;
        }

        $objetivoError = $this->validateObjetivo($data);
        if ($objetivoError !== null) {
            $errors['objetivo'] = $objetivoError;
        }

        return $errors;
    }

    public function validateUpdate(array $data, ?\DateTimeImmutable $ahora = null): array
    {
        $errors = [];

        foreach (array_diff(array_keys($data), self::CAMPOS) as $field) {
            $errors[$field] = 'Este campo no se puede actualizar en una sesión.';
        }

        if (array_intersect(array_keys($data), self::CAMPOS) === []) {
            $errors['body'] = 'Debe indicar al menos un campo válido para actualizar.';
        }

        foreach (['cliente_id', 'entrenador_id'] as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            $validatedId = filter_var($data[$field], FILTER_VALIDATE_INT);
            if ($validatedId === false || $validatedId < 1) {
                $errors[$field] = 'Debe ser un entero positivo.';
            }
        }

        if (array_key_exists('fecha_hora', $data)) {
            $fechaError = $this->validateFechaFutura($data['fecha_hora'], $ahora);
            if ($fechaError !== null) {
                $errors['fecha_hora'] = $fechaError;
            }
        }

        $objetivoError = $this->validateObjetivo($data);
        if ($objetivoError !== null) {
            $errors['objetivo'] = $objetivoError;
        }

        return $errors;
    }

    public function validateEstado(mixed $estado): array
    {
        if (!is_string($estado) || !in_array($estado, self::ESTADOS, true)) {
            return ['estado' => 'El estado debe ser Programada, Completada o Cancelada.'];
        }
        return [];
    }

    // RN-04: solo las sesiones Programadas se pueden modificar, cancelar o completar
    public function puedeCambiar(string $estadoActual): bool
    {
        return $estadoActual === 'Programada';
    }

    // RF-02: el cliente solo cancela con la anticipación mínima configurada en .env
    public function cumpleAnticipacion(string $fechaHora, int $horasMinimas, ?\DateTimeImmutable $ahora = null): bool
    {
        $ahora ??= new \DateTimeImmutable();
        $sesion = new \DateTimeImmutable($fechaHora);
        return ($sesion->getTimestamp() - $ahora->getTimestamp()) >= $horasMinimas * 3600;
    }

    // RN-05: no se marca como completada antes de su fecha y hora
    public function yaOcurrio(string $fechaHora, ?\DateTimeImmutable $ahora = null): bool
    {
        $ahora ??= new \DateTimeImmutable();
        return new \DateTimeImmutable($fechaHora) <= $ahora;
    }

    // RN-01 y RN-08: formato Y-m-d H:i:s y no en el pasado
    private function validateFechaFutura(mixed $value, ?\DateTimeImmutable $ahora): ?string
    {
        if (!$this->isValidDateTime($value)) {
            return 'Debe tener el formato Y-m-d H:i:s.';
        }
        $ahora ??= new \DateTimeImmutable();
        if (new \DateTimeImmutable(trim($value)) <= $ahora) {
            return 'No se puede reservar una sesión en el pasado.';
        }
        return null;
    }

    // RN-06: el objetivo es opcional y tiene máximo 500 caracteres
    private function validateObjetivo(array $data): ?string
    {
        if (!array_key_exists('objetivo', $data) || $data['objetivo'] === null) {
            return null;
        }
        if (!is_string($data['objetivo'])) {
            return 'El objetivo debe ser texto o null.';
        }
        if (mb_strlen($data['objetivo']) > self::MAX_OBJETIVO) {
            return 'El objetivo debe tener máximo 500 caracteres.';
        }
        return null;
    }

    private function isValidDateTime(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        $dateTime = trim($value);
        $parsedDateTime = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $dateTime);
        $dateErrors = \DateTimeImmutable::getLastErrors();

        return $parsedDateTime !== false
            && ($dateErrors === false || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0))
            && $parsedDateTime->format('Y-m-d H:i:s') === $dateTime;
    }
}
