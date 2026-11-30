import { inject, Injectable, signal } from '@angular/core';
import { HttpClient, httpResource } from '@angular/common/http';
import { EstadoSesion, SesionCreateInput, SesionModel } from '../models/sesion-model';
import { RespuestaLista, RespuestaPaginada } from '../models/interfaces';
import { environment } from '../../../environments/environment';

type ParametrosFiltro = Record<string, string | number | boolean>;
const _SERVIDOR = environment.servidor;

@Injectable({ providedIn: 'root' })
export class SesionService {
  private readonly parametros = signal<ParametrosFiltro | null>(null);
  private readonly pagina = signal({ offset: 0, limit: 5 });
  private readonly http = inject(HttpClient);

  // Admin: listado paginado con filtros
  readonly sesiones = httpResource<RespuestaPaginada<SesionModel>>(() => {
    const parametros = this.parametros();
    const { offset, limit } = this.pagina();
    if (parametros === null) {
      return undefined;
    }
    return {
      url: `${_SERVIDOR}/sesiones/filter/${offset}/${limit}`,
      params: parametros,
    };
  });

  filtrar(parametros: ParametrosFiltro): void {
    this.pagina.update((p) => ({ ...p, offset: 0 }));
    this.parametros.set({ ...parametros });
  }

  paginar(offset: number, limit: number): void {
    this.pagina.set({ offset, limit });
  }

  recargar(): void {
    this.sesiones.reload();
  }

  // Entrenador o Cliente: sesiones del usuario de la sesión
  misSesiones() {
    return this.http.get<RespuestaLista<SesionModel>>(`${_SERVIDOR}/sesiones/mis-sesiones`);
  }

  guardar(datos: SesionCreateInput, id?: number) {
    if (id !== undefined) {
      return this.http.put<any>(`${_SERVIDOR}/sesiones/${id}`, datos);
    } else {
      return this.http.post<any>(`${_SERVIDOR}/sesiones`, datos);
    }
  }

  cancelar(id: number) {
    return this.http.patch<any>(`${_SERVIDOR}/sesiones/cancel/${id}`, {});
  }

  cambiarEstado(id: number, estado: EstadoSesion) {
    return this.http.patch<any>(`${_SERVIDOR}/sesiones/estado/${id}`, { estado });
  }

  eliminar(id: number) {
    return this.http.delete<any>(`${_SERVIDOR}/sesiones/${id}`);
  }
}
