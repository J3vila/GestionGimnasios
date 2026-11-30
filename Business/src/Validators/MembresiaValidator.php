<?php

declare(strict_types=1);

namespace App\Validators;

final class MembresiaValidator
{
    private const CAMPOS_CREAR = ['cliente_id', 'plan_id', 'fecha_inicio'];
    private const CAMPOS_EDITABLES = ['plan_id', 'fecha_inicio'];

    public function validateCreate(array $data): array
    {
        $errors = [];

        foreach (array_diff(array_keys($data), self::CAMPOS_CREAR) as $field) {
            $errors[$field] = 'Este campo no se puede enviar al registrar una membresía.';
        }

        foreach (['cliente_id', 'plan_id'] as $field) {
            $validatedId = filter_var($data[$field] ?? null, FILTER_VALIDATE_INT);
            if ($validatedId === false || $validatedId < 1) {
                $errors[$field] = 'Debe ser un entero positivo.';
            }
        }

        if (!$this->isValidDate($data['fecha_inicio'] ?? null)) {
            $errors['fecha_inicio'] = 'Debe tener el formato Y-m-d.';
        }

        return $errors;
    }

    public function validateUpdate(array $data): array
    {
        $errors = [];

        foreach (array_diff(array_keys($data), self::CAMPOS_EDITABLES) as $field) {
            $errors[$field] = 'Este campo no se puede actualizar en una membresía.';
        }
        if (array_intersect(array_keys($data), self::CAMPOS_EDITABLES) === []) {
            $errors['body'] = 'Debe indicar al menos un campo válido para actualizar.';
        }
        if (array_key_exists('plan_id', $data)) {
            $validatedId = filter_var($data['plan_id'], FILTER_VALIDATE_INT);
            if ($validatedId === false || $validatedId < 1) {
                $errors['plan_id'] = 'Debe ser un entero positivo.';
            }
        }
        if (array_key_exists('fecha_inicio', $data) && !$this->isValidDate($data['fecha_inicio'])) {
            $errors['fecha_inicio'] = 'Debe tener el formato Y-m-d.';
        }

        return $errors;
    }

    // Solo las membresías activas se modifican o cancelan; solo las canceladas se eliminan
    public function puedeModificar(string $estado): bool
    {
        return $estado === 'Activa';
    }

    public function puedeEliminar(string $estado): bool
    {
        return $estado === 'Cancelada';
    }

    private function isValidDate(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }
        $date = trim($value);
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
