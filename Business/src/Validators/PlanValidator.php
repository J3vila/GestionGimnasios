<?php
declare (strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;

final class PlanValidator {
    public const CAMPOS_EDITABLES = ['nombre', 'duracion_dias', 'precio', 'descripcion', 'activo'];

    private function reglas(): array {
        return [
            'nombre' => [
                'regla' => v::stringType()->notBlank()->length(v::between(3, 100)),
                'mensaje' => 'El nombre es obligatorio y debe tener entre 3 y 100 caracteres.',
            ],
            'duracion_dias' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'La duración debe ser un número entero de días mayor a 0.',
            ],
            'descripcion' => [
                'regla' => v::stringType()->length(v::between(0, 255)),
                'mensaje' => 'La descripción debe tener máximo 255 caracteres.',
            ],
        ];
    }

    // $parcial = true: solo valida los campos presentes (actualización)
    public function validate(array $data, bool $parcial = false): array {
        $errores = [];

        foreach ($this->reglas() as $campo => $config) {
            if ($parcial && !array_key_exists($campo, $data)) {
                continue;
            }
            $valor = $data[$campo] ?? null;
            if ($campo === 'descripcion' && ($valor === null || $valor === '')) {
                continue; // La descripción es opcional
            }
            if ($config['regla']->validate($valor)->hasFailed()) {
                $errores[$campo] = $config['mensaje'];
            }
        }

        // El precio puede venir como entero o decimal
        if (!$parcial || array_key_exists('precio', $data)) {
            $precio = $data['precio'] ?? null;
            if ((!is_int($precio) && !is_float($precio)) || $precio <= 0) {
                $errores['precio'] = 'El precio debe ser un número mayor a 0.';
            }
        }
        if (array_key_exists('activo', $data) && !is_bool($data['activo'])) {
            $errores['activo'] = 'El campo activo debe ser verdadero o falso.';
        }

        if ($parcial && array_intersect(array_keys($data), self::CAMPOS_EDITABLES) === []) {
            $errores['body'] = 'Debe indicar al menos un campo válido para actualizar.';
        }

        return $errores;
    }
}
