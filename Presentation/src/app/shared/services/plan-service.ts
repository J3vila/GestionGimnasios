import { inject, Injectable, signal } from '@angular/core';
import { HttpClient, httpResource } from '@angular/common/http';
import { PlanCreateInput, PlanModel } from '../models/plan-model';
import { RespuestaLista, RespuestaPaginada } from '../models/interfaces';
import { environment } from '../../../environments/environment';

type ParametrosFiltro = Record<string, string | number | boolean>;
const _SERVIDOR = environment.servidor;

@Injectable({ providedIn: 'root' })
export class PlanService {
  private readonly parametros = signal<ParametrosFiltro | null>(null);
  private readonly pagina = signal({ offset: 0, limit: 5 });
  private readonly http = inject(HttpClient);

  readonly planes = httpResource<RespuestaPaginada<PlanModel>>(() => {
    const parametros = this.parametros();
    const { offset, limit } = this.pagina();
    if (parametros === null) {
      return undefined;
    }
    return {
      url: `${_SERVIDOR}/planes/filter/${offset}/${limit}`,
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
    this.planes.reload();
  }

  listarTodos() {
    return this.http.get<RespuestaLista<PlanModel>>(`${_SERVIDOR}/planes`);
  }

  guardar(datos: PlanCreateInput, id?: number) {
    if (id !== undefined) {
      return this.http.put<any>(`${_SERVIDOR}/planes/${id}`, datos);
    } else {
      return this.http.post<any>(`${_SERVIDOR}/planes`, datos);
    }
  }

  eliminar(id: number) {
    return this.http.delete<any>(`${_SERVIDOR}/planes/${id}`);
  }
}
