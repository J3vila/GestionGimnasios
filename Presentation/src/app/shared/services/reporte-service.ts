import { inject, Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { RespuestaLista, RespuestaUno } from '../models/interfaces';
import {
  DashboardMetricas, IngresoMensual, MembresiasPorPlan, SesionesPorEntrenador, SesionesPorEstado,
} from '../models/reporte-model';
import { environment } from '../../../environments/environment';

const _SERVIDOR = environment.servidor;

@Injectable({ providedIn: 'root' })
export class ReporteService {
  private readonly http = inject(HttpClient);

  dashboard() {
    return this.http.get<RespuestaUno<DashboardMetricas>>(`${_SERVIDOR}/reportes/dashboard`);
  }

  ingresosMensuales(anio: number) {
    return this.http.get<RespuestaLista<IngresoMensual>>(`${_SERVIDOR}/reportes/ingresos/${anio}`);
  }

  membresiasPorPlan(desde: string, hasta: string) {
    return this.http.get<RespuestaLista<MembresiasPorPlan>>(`${_SERVIDOR}/reportes/membresias-plan`, { params: { desde, hasta } });
  }

  sesionesPorEntrenador(desde: string, hasta: string) {
    return this.http.get<RespuestaLista<SesionesPorEntrenador>>(`${_SERVIDOR}/reportes/sesiones-entrenador`, { params: { desde, hasta } });
  }

  sesionesPorEstado(desde: string, hasta: string) {
    return this.http.get<RespuestaLista<SesionesPorEstado>>(`${_SERVIDOR}/reportes/sesiones-estado`, { params: { desde, hasta } });
  }
}
