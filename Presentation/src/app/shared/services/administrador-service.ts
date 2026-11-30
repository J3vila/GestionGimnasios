import { inject, Injectable, signal } from '@angular/core';
import { HttpClient, httpResource } from '@angular/common/http';
import { AdministradorCreateInput, AdministradorModel } from '../models/administrador-model';
import { RespuestaPaginada, RespuestaUno } from '../models/interfaces';
import { environment } from '../../../environments/environment';

type ParametrosFiltro = Record<string, string | number | boolean>;
const _SERVIDOR = environment.servidor;

@Injectable({ providedIn: 'root' })
export class AdministradorService {
  private readonly parametros = signal<ParametrosFiltro | null>(null);
  private readonly administradorId = signal<number | null>(null);
  private readonly pagina = signal({ offset: 0, limit: 5 });
  private readonly http = inject(HttpClient);

  readonly administradores = httpResource<RespuestaPaginada<AdministradorModel>>(() => {
    const parametros = this.parametros();
    const { offset, limit } = this.pagina();
    if (parametros === null) {
      return undefined;
    }
    return {
      url: `${_SERVIDOR}/administradores/filter/${offset}/${limit}`,
      params: parametros,
    };
  });

  readonly administradorPorId = httpResource<RespuestaUno<AdministradorModel>>(() => {
    const id = this.administradorId();
    return id === null ? undefined : `${_SERVIDOR}/administradores/${id}`;
  });

  filtrar(parametros: ParametrosFiltro): void {
    this.pagina.update((p) => ({ ...p, offset: 0 }));
    this.parametros.set({ ...parametros });
  }

  paginar(offset: number, limit: number): void {
    this.pagina.set({ offset, limit });
  }

  recargar(): void {
    this.administradores.reload();
  }

  buscarPorId(id: number): void {
    this.administradorId.set(id);
  }

  guardar(datos: AdministradorCreateInput, id?: number) {
    if (id !== undefined) { // al modificar solo cambia el nombre
      return this.http.put<any>(`${_SERVIDOR}/administradores/${id}`, { nombre_completo: datos.nombre_completo });
    } else {
      return this.http.post<any>(`${_SERVIDOR}/administradores`, datos);
    }
  }

  eliminar(id: number) {
    return this.http.delete<any>(`${_SERVIDOR}/administradores/${id}`);
  }
}
