import { inject, Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Perfil, RespuestaUno } from '../models/interfaces';
import { environment } from '../../../environments/environment';

const _SERVIDOR = environment.servidor;

export interface CambioPassword {
  actual: string;
  nueva: string;
  confirmacion: string;
}

@Injectable({ providedIn: 'root' })
export class UsuarioService {
  private readonly http = inject(HttpClient);

  perfil() {
    return this.http.get<RespuestaUno<Perfil>>(`${_SERVIDOR}/usuarios/perfil`);
  }

  // El usuario se toma del token en el backend, no se envía su id
  cambiarPassword(datos: CambioPassword) {
    return this.http.patch<any>(`${_SERVIDOR}/usuarios/password`, datos);
  }

  // Solo Admin: contraseña temporal para otro usuario
  resetearPassword(usuarioId: number, nueva: string) {
    return this.http.patch<any>(`${_SERVIDOR}/usuarios/reset-password/${usuarioId}`, { nueva });
  }
}
