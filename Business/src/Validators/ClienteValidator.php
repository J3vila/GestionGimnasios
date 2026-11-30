<?php
declare (strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;

final class ClienteValidator {
    // Campos que se pueden modificar (username y password solo al crear)
    public const CAMPOS_EDITABLES = ['cedula', 'nombre_completo', 'fecha_nacimiento', 'telefono'];

    private function reglas(): array {
        return [
            'cedula' => [
                'regla' => v::stringType()
                    ->notBlank()
                    ->regex('/^(?:[1-9][0-9]{8}|5[0-9]{11})$/'),
                'mensaje' => 'La cédula es obligatoria y debe tener 9 caracteres numéricos ó dimex de 12 dígitos iniciando con 5.',
            ],
            'nombre_completo' => [
                'regla' => v::stringType()
                    ->notBlank()
                    ->length(v::between(11, 150))
                    ->regex('/^[A-Za-zÑñÁÉÍÓÚáéíóú]{2,}(?: [A-Za-zÑñÁÉÍÓÚáéíóú]{2,}){1,3}$/u'),
                'mensaje' => 'El nombre completo es obligatorio y debe tener entre 11 y 150 caracteres, solo letras y espacios.',
            ],
            'fecha_nacimiento' => [
                'regla' => v::date()->notBlank(),
                'mensaje' => 'La fecha de nacimiento es obligatoria y debe tener un formato válido.',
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
                'regla' => v::stringType()
                    ->regex('/^[2-9][0-9]{3}-[0-9]{4}$/')
                    ->length(v::equals(9)),
                'mensaje' => 'El teléfono debe tener el formato 0000-0000 y 9 caracteres.',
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

        // La fecha de nacimiento no puede ser futura
        if (!isset($errores['fecha_nacimiento']) && is_string($data['fecha_nacimiento'] ?? null)
            && strtotime($data['fecha_nacimiento']) > time()) {
            $errores['fecha_nacimiento'] = 'La fecha de nacimiento no puede ser futura.';
        }

        if ($parcial && array_intersect(array_keys($data), self::CAMPOS_EDITABLES) === []) {
            $errores['body'] = 'Debe indicar al menos un campo válido para actualizar.';
        }

        return $errores;
    }
}
