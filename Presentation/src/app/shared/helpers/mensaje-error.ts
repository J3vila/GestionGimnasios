import { HttpErrorResponse } from '@angular/common/http';

export function mensajeError(error: unknown, porDefecto: string): string {
  if (error instanceof HttpErrorResponse) {
    const cuerpo = error.error;
    if (cuerpo?.error) {
      return cuerpo.error;
    }
    if (cuerpo?.errors && typeof cuerpo.errors === 'object') {
      return Object.values(cuerpo.errors).join(' ');
    }
    if (error.status === 0) {
      return 'No se pudo conectar con el servidor.';
    }
  }
  return porDefecto;
}

export function fechaISO(fecha: Date): string {
  const mes = String(fecha.getMonth() + 1).padStart(2, '0');
  const dia = String(fecha.getDate()).padStart(2, '0');
  return `${fecha.getFullYear()}-${mes}-${dia}`;
}

export function colones(valor: number | string | null | undefined): string {
  return '₡' + Number(valor ?? 0).toLocaleString('es-CR', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
}
