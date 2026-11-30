<?php
declare (strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;

final class EntrenadorValidator {
    // Campos que se pueden modificar (username y password solo al crear)
    public const CAMPOS_EDITABLES = ['especialidad_id', 'nombre_completo', 'certificacion', 'telefono'];

    private function reglas(): array {
        return [
            'especialidad_id' => [
                'regla' => v::intType()->positive(),
                'mensaje' => 'Debe seleccionar una especialidad válida.',
            ],
            'nombre_completo' => [
                'regla' => v::stringType()
                    ->notBlank()
                    ->length(v::between(11, 150))
                    ->regex('/^[A-Za-zÑñÁÉÍÓÚáéíóú]{2,}(?: [A-Za-zÑñÁÉÍÓÚáéíóú]{2,}){1,3}$/u'),
                'mensaje' => 'El nombre completo es obligatorio y debe tener entre 11 y 150 caracteres, solo letras y espacios.',
            ],
            'certificacion' => [
                'regla' => v::stringType()->notBlank()->length(v::between(1, 50)),
                'mensaje' => 'La certificación es obligatoria y debe tener entre 1 y 50 caracteres.',
            ],
            'username' => [
                'regla' => v::stringType()
                ->notBlank()
                ->length(v::between(8, 16))
                ->regex('/^[a-z0-9]{8,16}$/'),
                'mensaje' => 'El username debe tener entre 8 y 16 caracteres y solo letras minúsculas y números, sin espacios.',
            ],
            'password' => [
                'regla' => v::stringType()
                    ->notBlank()
                    ->length(v::between(8, 64))
                    ->regex('/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[#$@*])[\s\S]{8,64}$/'),
                'mensaje' => 'La contraseña debe tener entre 8 y 64 caracteres, incluir mayúscula, minúscula, número y un símbolo especial (#$@*).',
            ],
            'telefono' => [
                'regla' => v::stringType()->regex('/^[2-9][0-9]{3}-[0-9]{4}$/')->length(v::equals(9)),
                'mensaje' => 'El teléfono debe tener el formato ####-#### incluyendo el guión.',
            ],
        ];
    }

    // $parcial = true: solo valida los campos editables presentes (actualización)
    public function validate(array $data, bool $parcial = false): array {
        $errores = [];

        foreach ($this->reglas() as $campo => $config) {
            if ($parcial && (!in_array($campo, self::CAMPOS_EDITABLES, true) || !array_key_exists($campo, $data))) {
                continue;
            }
            $valor = $data[$campo] ?? null;
            $regla = $config['regla'];
            $mensaje = $config['mensaje'];
            if ($campo === 'telefono' && ($valor === null || $valor === "")) {
                continue; // Permitir que el campo teléfono sea opcional
            }
            if ($regla->validate($valor)->hasFailed()) {
                $errores[$campo] = $mensaje;
            }
        }

        if ($parcial && array_intersect(array_keys($data), self::CAMPOS_EDITABLES) === []) {
            $errores['body'] = 'Debe indicar al menos un campo válido para actualizar.';
        }

        return $errores;
    }
}
