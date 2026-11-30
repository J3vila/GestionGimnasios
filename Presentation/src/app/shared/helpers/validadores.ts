import { RootFieldContext, SchemaPath, validate } from '@angular/forms/signals';

// Valida un campo de texto contra una expresión regular (mismo helper de frm-medico)
export function matchesPattern(
  field: SchemaPath<string>,
  pattern: RegExp,
  message: string,
  optional = false,
) {
  return validate(field, (context: RootFieldContext<string>): { kind: string; message: string } | null => {
    const value = context.value();
    return (optional && !value) || pattern.test(value)
      ? null
      : { kind: 'pattern', message };
  });
}

// Valida que el valor (texto de un select) represente un entero positivo
export function enteroPositivo(field: SchemaPath<string>, message: string) {
  return validate(field, (context: RootFieldContext<string>): { kind: string; message: string } | null => {
    const numericValue = Number(context.value());
    if (isNaN(numericValue) || !Number.isInteger(numericValue) || numericValue <= 0) {
      return { kind: 'invalid', message };
    }
    return null;
  });
}

// Expresiones compartidas con los validadores de la capa de Negocio
export const PATRONES = {
  nombre: /^[A-Za-zÑñÁÉÍÓÚáéíóú]{2,}(?: [A-Za-zÑñÁÉÍÓÚáéíóú]{2,}){1,3}$/,
  username: /^[a-z0-9]{8,16}$/,
  password: /^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[#$@*])[\s\S]{8,64}$/,
  telefono: /^[2-9][0-9]{3}-[0-9]{4}$/,
  cedula: /^(?:[1-9][0-9]{8}|5[0-9]{11})$/,
};

export const MENSAJE_PASSWORD = 'La contraseña debe incluir mayúscula, minúscula, número y símbolo (#$@*)';
