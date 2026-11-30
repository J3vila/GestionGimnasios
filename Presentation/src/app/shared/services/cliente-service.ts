import { inject, Injectable, signal } from '@angular/core';
import { HttpClient, httpResource } from '@angular/common/http';
import { ClienteCreateInput, ClienteModel } from '../models/cliente-model';
import { RespuestaLista, RespuestaPaginada, RespuestaUno } from '../models/interfaces';
import { environment } from '../../../environments/environment';

type ParametrosFiltro = Record<string, string | number | boolean>;
const _SERVIDOR = environment.servidor;

@Injectable({ providedIn: 'root' })
export class ClienteService {
  private readonly parametros = signal<ParametrosFiltro | null>(null);
  private readonly clienteId = signal<number | null>(null);
  private readonly pagina = signal({ offset: 0, limit: 5 });
  private readonly http = inject(HttpClient);

  readonly clientes = httpResource<RespuestaPaginada<ClienteModel>>(() => {
    const parametros = this.parametros();
    const { offset, limit } = this.pagina();
    if (parametros === null) {
      return undefined;
    }
    return {
      url: `${_SERVIDOR}/clientes/filter/${offset}/${limit}`,
      params: parametros,
    };
  });

  readonly clientePorId = httpResource<RespuestaUno<ClienteModel>>(() => {
    const id = this.clienteId();
    return id === null ? undefined : `${_SERVIDOR}/clientes/${id}`;
  });

  filtrar(parametros: ParametrosFiltro): void {
    this.pagina.update((p) => ({ ...p, offset: 0 }));
    this.parametros.set({ ...parametros });
  }

  paginar(offset: number, limit: number): void {
    this.pagina.set({ offset, limit });
  }

  recargar(): void {
    this.clientes.reload();
  }

  buscarPorId(id: number): void {
    this.clienteId.set(id);
  }

  listarTodos() {
    return this.http.get<RespuestaLista<ClienteModel>>(`${_SERVIDOR}/clientes`);
  }

  guardar(datos: ClienteCreateInput, id?: number) {
    if (id !== undefined) {
      return this.http.put<any>(`${_SERVIDOR}/clientes/${id}`, datos);
    } else {
      return this.http.post<any>(`${_SERVIDOR}/clientes`, datos);
    }
  }

  eliminar(id: number) {
    return this.http.delete<any>(`${_SERVIDOR}/clientes/${id}`);
  }
}
