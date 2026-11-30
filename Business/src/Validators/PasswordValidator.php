<?php
declare (strict_types=1);

namespace App\Validators;

use Respect\Validation\ValidatorBuilder as v;

final class PasswordValidator {
    private const MENSAJE = 'La contraseña debe tener entre 8 y 64 caracteres, incluir mayúscula, minúscula, número y un símbolo especial (#$@*).';

    private function regla() {
        return v::stringType()
            ->notBlank()
            ->length(v::between(8, 64))
            ->regex('/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[#$@*])[\s\S]{8,64}$/');
    }

    // Cambio de la contraseña propia: actual + nueva + confirmación
    public function validateChange(array $data): array {
        $errores = [];
        $actual = $data['actual'] ?? null;
        $nueva = $data['nueva'] ?? null;
        $confirmacion = $data['confirmacion'] ?? null;

        if (!is_string($actual) || $actual === '') {
            $errores['actual'] = 'La contraseña actual es obligatoria.';
        }
        if ($this->regla()->validate($nueva)->hasFailed()) {
            $errores['nueva'] = self::MENSAJE;
        } elseif (is_string($actual) && $nueva === $actual) {
            $errores['nueva'] = 'La nueva contraseña debe ser distinta de la actual.';
        }
        if ($confirmacion !== $nueva) {
            $errores['confirmacion'] = 'La confirmación no coincide con la nueva contraseña.';
        }

        return $errores;
    }

    // Reseteo por parte del Admin: solo la contraseña temporal
    public function validateReset(array $data): array {
        if ($this->regla()->validate($data['nueva'] ?? null)->hasFailed()) {
            return ['nueva' => self::MENSAJE];
        }
        return [];
    }
}
