import { inject, Injectable, signal } from '@angular/core';
import { HttpClient, httpResource } from '@angular/common/http';
import { MembresiaCreateInput, MembresiaModel, MembresiaUpdateInput } from '../models/membresia-model';
import { RespuestaLista, RespuestaPaginada } from '../models/interfaces';
import { environment } from '../../../environments/environment';

type ParametrosFiltro = Record<string, string | number | boolean>;
const _SERVIDOR = environment.servidor;

@Injectable({ providedIn: 'root' })
export class MembresiaService {
  private readonly parametros = signal<ParametrosFiltro | null>(null);
  private readonly pagina = signal({ offset: 0, limit: 5 });
  private readonly http = inject(HttpClient);

  readonly membresias = httpResource<RespuestaPaginada<MembresiaModel>>(() => {
    const parametros = this.parametros();
    const { offset, limit } = this.pagina();
    if (parametros === null) {
      return undefined;
    }
    return {
      url: `${_SERVIDOR}/membresias/filter/${offset}/${limit}`,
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
    this.membresias.reload();
  }

  // Cliente: membresías del usuario de la sesión
  misMembresias() {
    return this.http.get<RespuestaLista<MembresiaModel>>(`${_SERVIDOR}/membresias/mis-membresias`);
  }

  guardar(datos: MembresiaCreateInput | MembresiaUpdateInput, id?: number) {
    if (id !== undefined) {
      return this.http.put<any>(`${_SERVIDOR}/membresias/${id}`, datos);
    } else {
      return this.http.post<any>(`${_SERVIDOR}/membresias`, datos);
    }
  }

  cancelar(id: number) {
    return this.http.patch<any>(`${_SERVIDOR}/membresias/cancel/${id}`, {});
  }

  eliminar(id: number) {
    return this.http.delete<any>(`${_SERVIDOR}/membresias/${id}`);
  }
}
