import { inject, Injectable, signal } from '@angular/core';
import { HttpClient, httpResource } from '@angular/common/http';
import { EntrenadorCreateInput, EntrenadorModel } from '../models/entrenador-model';
import { Especialidad, RespuestaLista, RespuestaPaginada, RespuestaUno } from '../models/interfaces';
import { environment } from '../../../environments/environment';

type ParametrosFiltro = Record<string, string | number | boolean>;
const _SERVIDOR = environment.servidor;

@Injectable({ providedIn: 'root' })
export class EntrenadorService {
  private readonly parametros = signal<ParametrosFiltro | null>(null);
  private readonly entrenadorId = signal<number | null>(null);
  private readonly pagina = signal({ offset: 0, limit: 5 });
  private readonly http = inject(HttpClient);

  readonly entrenadores = httpResource<RespuestaPaginada<EntrenadorModel>>(() => {
    const parametros = this.parametros();
    const { offset, limit } = this.pagina();
    if (parametros === null) {
      return undefined;
    }
    return {
      url: `${_SERVIDOR}/entrenadores/filter/${offset}/${limit}`,
      params: parametros,
    };
  });

  readonly entrenadorPorId = httpResource<RespuestaUno<EntrenadorModel>>(() => {
    const id = this.entrenadorId();
    return id === null ? undefined : `${_SERVIDOR}/entrenadores/${id}`;
  });

  filtrar(parametros: ParametrosFiltro): void {
    // un filtro nuevo vuelve a la primera página (se conserva el tamaño de página)
    this.pagina.update((p) => ({ ...p, offset: 0 }));
    // ...parametros usando el operador spread para crear un nuevo objeto y evitar mutaciones
    this.parametros.set({ ...parametros });
  }

  paginar(offset: number, limit: number): void {
    this.pagina.set({ offset, limit });
  }

  recargar(): void {
    this.entrenadores.reload();
  }

  buscarPorId(id: number): void {
    this.entrenadorId.set(id);
  }

  listarTodos() {
    return this.http.get<RespuestaLista<EntrenadorModel>>(`${_SERVIDOR}/entrenadores`);
  }

  especialidades() {
    return this.http.get<RespuestaLista<Especialidad>>(`${_SERVIDOR}/especialidades`);
  }

  guardar(datos: EntrenadorCreateInput, id?: number) {
    if (id !== undefined) { //Modificando el entrenador
      return this.http.put<any>(`${_SERVIDOR}/entrenadores/${id}`, datos);
    } else { //Nuevo entrenador
      return this.http.post<any>(`${_SERVIDOR}/entrenadores`, datos);
    }
  }

  eliminar(id: number) {
    return this.http.delete<any>(`${_SERVIDOR}/entrenadores/${id}`);
  }
}
